<?php

namespace BLL\Services;

use BLL\DTOs\CreateReservationDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Validators\BookingRulesValidator;
use DAL\DataAccessSettings;
use DAL\Models\Reservation;
use DAL\Models\WaitingList;
use DAL\Repositories\Contracts\CustomerPassengerRepositoryInterface;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\OrganizationRbacRepositoryInterface;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use DAL\Repositories\Contracts\TicketingManifestCargoRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReservationWorkflowService
{
    public function __construct(
        private readonly ReservationRepositoryInterface $resRepo,
        private readonly CustomerPassengerRepositoryInterface $custRepo,
        private readonly NetworkFleetRepositoryInterface $netRepo,
        private readonly PricingSeatRepositoryInterface $seatRepo,
        private readonly TicketingManifestCargoRepositoryInterface $tickRepo,
        private readonly FinancialNotificationRepositoryInterface $finRepo,
        private readonly OrganizationRbacRepositoryInterface $orgRepo,
        private readonly BookingRulesValidator $validator,
        private readonly AuthAuditService $authAudit
    ) {
    }

    public function listReservations(?string $status = null, ?string $mode = null, ?string $search = null): Collection
    {
        return $this->resRepo->getAllReservations($status, $mode, $search);
    }

    public function getReservation(int $bookingId): Reservation
    {
        $reservation = $this->resRepo->findById($bookingId);
        if (! $reservation) {
            throw new BusinessRuleException('الحجز المطلوب غير موجود.');
        }

        return $reservation;
    }

    /**
     * Full 10-step Unified Reservation Flow (Land + Air + Multimodal).
     */
    public function createUnifiedReservation(CreateReservationDTO $dto): Reservation
    {
        $this->authAudit->ensurePermission($dto->createdByUserId, 'reservations.create');

        if (count($dto->passengers) === 0) {
            throw new BusinessRuleException('يجب إضافة مسافر واحد على الأقل لإتمام الحجز.');
        }

        $trip = $this->netRepo->findTripById($dto->tripId);
        if (! $trip) {
            throw new BusinessRuleException('الرحلة المحددة غير موجودة.');
        }

        $fareClass = $this->seatRepo->findFareClassById($dto->fareClassId);
        if (! $fareClass) {
            throw new BusinessRuleException('فئة السعر غير موجودة.');
        }

        $paxCount = count($dto->passengers);
        $this->validator->validateTripBookable($trip, $paxCount);
        $this->validator->validateFareClass($fareClass, $trip->TripID);

        $returnTrip = null;
        $returnFare = null;
        if ($dto->returnTripId && $dto->returnFareClassId) {
            $returnTrip = $this->netRepo->findTripById($dto->returnTripId);
            $returnFare = $this->seatRepo->findFareClassById($dto->returnFareClassId);
            if (! $returnTrip || ! $returnFare) {
                throw new BusinessRuleException('بيانات رحلة العودة غير مكتملة.');
            }
            $this->validator->validateTripBookable($returnTrip, $paxCount);
            $this->validator->validateFareClass($returnFare, $returnTrip->TripID);
        }

        $agency = $this->orgRepo->findAgencyById($dto->agencyId);
        if (! $agency) {
            throw new BusinessRuleException('الفرع أو الوكالة غير موجودة.');
        }

        $unitOutbound = (float) $fareClass->BasePrice + (float) $fareClass->TaxesAndFees;
        $unitReturn = $returnFare ? ((float) $returnFare->BasePrice + (float) $returnFare->TaxesAndFees) : 0.0;
        $totalAmount = ($unitOutbound + $unitReturn) * $paxCount;

        if ($dto->paymentMethod === 'AGENT_CREDIT') {
            $this->validator->validateAgencyCredit($agency, $totalAmount);
        }

        return DataAccessSettings::transaction(function () use (
            $dto, $trip, $fareClass, $returnTrip, $returnFare, $paxCount, $totalAmount, $unitOutbound
        ) {
            // 1. Customer lookup or creation
            $customer = $this->custRepo->createOrUpdateCustomer([
                'FullName' => $dto->customerName,
                'PhoneNumber' => $dto->customerPhone,
                'WhatsAppNumber' => $dto->customerWhatsapp ?: $dto->customerPhone,
                'Email' => $dto->customerEmail,
            ]);

            $mode = $trip->carrier->TransportMode;
            $prefix = $mode === 'AIR' ? '' : 'BRK-';
            $ref = $prefix . strtoupper(Str::random(6));

            $initialStatus = 'ON_HOLD';
            if ($dto->issueImmediately) {
                $initialStatus = 'TICKETED';
            } elseif (($dto->initialPaymentAmount ?? 0) > 0) {
                $initialStatus = 'CONFIRMED';
            }

            // 2. Create Master Reservation
            $reservation = $this->resRepo->createReservation([
                'BookingRef_PNR' => $ref,
                'CustomerID' => $customer->CustomerID,
                'AgencyID' => $dto->agencyId,
                'CreatedByUserID' => $dto->createdByUserId,
                'BookingMode' => $mode,
                'TripType' => $dto->tripType,
                'BookingDate' => now(),
                'TicketingTimeLimit' => now()->addHours($dto->ttlHours),
                'BookingStatus' => $initialStatus,
                'TotalAmount' => $totalAmount,
                'Currency' => $fareClass->Currency,
            ]);

            // 3. Create Outbound (& Optional Return) Segment
            $outboundSegment = $this->resRepo->addSegment([
                'BookingID' => $reservation->BookingID,
                'TripID' => $trip->TripID,
                'FareClassID' => $fareClass->FareClassID,
                'BoardingLocationID' => $dto->boardingLocationId,
                'DropoffLocationID' => $dto->dropoffLocationId,
                'SegmentOrder' => 1,
                'Direction' => 'OUTBOUND',
            ]);

            if ($returnTrip && $returnFare) {
                $this->resRepo->addSegment([
                    'BookingID' => $reservation->BookingID,
                    'TripID' => $returnTrip->TripID,
                    'FareClassID' => $returnFare->FareClassID,
                    'BoardingLocationID' => $dto->dropoffLocationId,
                    'DropoffLocationID' => $dto->boardingLocationId,
                    'SegmentOrder' => 2,
                    'Direction' => 'RETURN',
                ]);
                $this->netRepo->adjustAvailableSeats($returnTrip->TripID, -$paxCount);
            }

            // 4. Create Passengers, Lock/Book Seats, Issue Tickets if requested
            foreach ($dto->passengers as $pData) {
                $passenger = $this->custRepo->createPassenger([
                    'FullName' => $pData['full_name'],
                    'PassportNumberEncrypted' => $pData['passport_no'],
                    'PassportExpiry' => $pData['passport_expiry'] ?? null,
                    'DateOfBirth' => $pData['date_of_birth'] ?? null,
                    'Nationality' => $pData['nationality'] ?? 'اليمن',
                    'VisaOrResidencyNo' => $pData['visa_no'] ?? null,
                    'PassengerType' => $pData['passenger_type'] ?? 'ADT',
                ]);

                $this->resRepo->attachPassenger(
                    $reservation->BookingID,
                    $passenger->PassengerID,
                    $passenger->PassengerType,
                    $pData['special_requests'] ?? null
                );

                $seatId = ! empty($pData['seat_inv_id']) ? (int) $pData['seat_inv_id'] : null;
                if ($seatId) {
                    $locked = $this->seatRepo->lockSeatAtomically($seatId, $dto->createdByUserId, 30);
                    if (! $locked) {
                        throw new BusinessRuleException('المقعد المختار محجوز أو مقفل حالياً لموظف آخر. يرجى اختيار مقعد آخر.');
                    }
                    $this->seatRepo->markSeatStatus($seatId, $dto->issueImmediately ? 'BOOKED' : 'HELD');
                }

                if ($dto->issueImmediately) {
                    $this->validator->validatePassengerDocumentsForTicketing($passenger, (bool) $trip->route->IsInternational);
                    $ticketNo = $mode === 'AIR'
                        ? '099-' . random_int(1000000000, 9999999999)
                        : 'TK-' . random_int(100000, 999999);

                    $this->tickRepo->createTicket([
                        'TicketNumber' => $ticketNo,
                        'BookingID' => $reservation->BookingID,
                        'PassengerID' => $passenger->PassengerID,
                        'SegmentID' => $outboundSegment->SegmentID,
                        'SeatInvID' => $seatId,
                        'FareClassID' => $fareClass->FareClassID,
                        'IssuedByUserID' => $dto->createdByUserId,
                        'IssuingAgencyID' => $dto->agencyId,
                        'BaseFare' => $fareClass->BasePrice,
                        'TaxesAndFees' => $fareClass->TaxesAndFees,
                        'TotalPrice' => $unitOutbound,
                        'Currency' => $fareClass->Currency,
                        'BaggageAllowanceKg' => $fareClass->BaggageAllowanceKg,
                        'TicketStatus' => 'ISSUED',
                        'IssuedAt' => now(),
                    ]);
                }
            }

            // 5. Decrement Trip Available Seats
            $this->netRepo->adjustAvailableSeats($trip->TripID, -$paxCount);

            // 6. Create Invoice (+ Optional Initial Payment)
            $paid = min($totalAmount, max(0, (float) ($dto->initialPaymentAmount ?? 0)));
            $remaining = max(0, $totalAmount - $paid);
            $invStatus = $paid <= 0 ? 'UNPAID' : ($remaining <= 0 ? 'PAID' : 'PARTIAL');

            $invoice = $this->finRepo->createInvoice([
                'InvoiceNo' => 'INV-' . date('Y') . '-' . strtoupper(Str::random(5)),
                'BookingID' => $reservation->BookingID,
                'CustomerID' => $customer->CustomerID,
                'AgencyID' => $dto->agencyId,
                'IssuedByUserID' => $dto->createdByUserId,
                'IssueDate' => now(),
                'SubTotal' => ($fareClass->BasePrice + ($returnFare->BasePrice ?? 0)) * $paxCount,
                'TaxesTotal' => ($fareClass->TaxesAndFees + ($returnFare->TaxesAndFees ?? 0)) * $paxCount,
                'DiscountAmount' => 0,
                'NetTotal' => $totalAmount,
                'PaidAmount' => $paid,
                'RemainingAmount' => $remaining,
                'Currency' => $fareClass->Currency,
                'InvoiceType' => $mode === 'AIR' ? 'TAX_INVOICE' : 'RECEIPT',
                'Status' => $invStatus,
            ]);

            if ($paid > 0) {
                $method = $dto->paymentMethod ?: 'CASH';
                $this->finRepo->createPayment([
                    'BookingID' => $reservation->BookingID,
                    'InvoiceID' => $invoice->InvoiceID,
                    'PayerName' => $dto->payerName ?: $customer->FullName,
                    'ReceivedByUserID' => $dto->createdByUserId,
                    'VerifiedByUserID' => $method === 'CASH' ? $dto->createdByUserId : null,
                    'PaymentDate' => now(),
                    'Amount' => $paid,
                    'Currency' => $fareClass->Currency,
                    'PaymentMethod' => $method,
                    'ReferenceNo' => $dto->paymentReference,
                    'VerificationStatus' => $method === 'CASH' ? 'VERIFIED' : 'PENDING',
                ]);

                if ($method === 'AGENT_CREDIT') {
                    $this->orgRepo->updateAgencyBalance($dto->agencyId, $paid);
                }
            }

            // 7. Booking History + Notification + Audit Log
            $this->resRepo->addHistory([
                'BookingID' => $reservation->BookingID,
                'ChangedByUserID' => $dto->createdByUserId,
                'ChangeType' => 'CREATE',
                'NewSnapshotJSON' => [
                    'BookingRef_PNR' => $ref,
                    'Status' => $initialStatus,
                    'TotalAmount' => $totalAmount,
                    'Passengers' => $paxCount,
                ],
                'ChangedAt' => now(),
                'Reason' => 'إنشاء حجز جديد عبر النظام الموحد',
            ]);

            $this->finRepo->createNotification([
                'BookingID' => $reservation->BookingID,
                'TripID' => $trip->TripID,
                'CustomerID' => $customer->CustomerID,
                'Channel' => 'WHATSAPP',
                'EventType' => $dto->issueImmediately ? 'E_TICKET' : 'BOOKING_CONFIRMED',
                'MessageBody' => "تم تسجيل حجزكم رقم ({$ref}) على الرحلة {$trip->TripOrFlightNo} بتاريخ {$trip->TripDate->format('Y-m-d')}. الحالة: {$initialStatus}.",
                'SentAt' => now(),
                'DeliveryStatus' => 'SENT',
            ]);

            $this->authAudit->logAction(
                $dto->createdByUserId,
                $dto->agencyId,
                'Reservations',
                $reservation->BookingID,
                'CREATE',
                null,
                ['BookingRef_PNR' => $ref, 'BookingMode' => $mode]
            );

            return $this->resRepo->findById($reservation->BookingID);
        });
    }

    public function updateBookingStatus(int $bookingId, string $newStatus, string $reason, int $actorUserId, int $agencyId): Reservation
    {
        $reservation = $this->getReservation($bookingId);
        $oldStatus = $reservation->BookingStatus;

        if ($oldStatus === 'CANCELLED') {
            throw new BusinessRuleException('لا يمكن تعديل حجز ملغى.');
        }

        return DataAccessSettings::transaction(function () use ($reservation, $oldStatus, $newStatus, $reason, $actorUserId, $agencyId) {
            $updated = $this->resRepo->updateReservation($reservation->BookingID, [
                'BookingStatus' => $newStatus,
            ]);

            if ($newStatus === 'CANCELLED') {
                $paxCount = max(1, $reservation->passengers->count());
                foreach ($reservation->segments as $seg) {
                    $this->netRepo->adjustAvailableSeats($seg->TripID, $paxCount);
                }
                foreach ($reservation->tickets as $ticket) {
                    if ($ticket->SeatInvID) {
                        $this->seatRepo->markSeatStatus($ticket->SeatInvID, 'AVAILABLE');
                    }
                    if (! in_array($ticket->TicketStatus, ['VOID', 'REFUNDED'], true)) {
                        $this->tickRepo->updateTicketStatus($ticket->TicketID, 'CANCELLED');
                    }
                }
            }

            $this->resRepo->addHistory([
                'BookingID' => $reservation->BookingID,
                'ChangedByUserID' => $actorUserId,
                'ChangeType' => $newStatus === 'CANCELLED' ? 'CANCEL' : 'MODIFY',
                'OldSnapshotJSON' => ['BookingStatus' => $oldStatus],
                'NewSnapshotJSON' => ['BookingStatus' => $newStatus],
                'ChangedAt' => now(),
                'Reason' => $reason,
            ]);

            $this->authAudit->logAction(
                $actorUserId,
                $agencyId,
                'Reservations',
                $reservation->BookingID,
                $newStatus === 'CANCELLED' ? 'CANCEL' : 'UPDATE',
                ['BookingStatus' => $oldStatus],
                ['BookingStatus' => $newStatus, 'Reason' => $reason]
            );

            return $updated;
        });
    }

    public function addToWaitingList(int $tripId, string $customerName, string $customerPhone, int $requestedSeats, int $agencyId): WaitingList
    {
        $customer = $this->custRepo->createOrUpdateCustomer([
            'FullName' => $customerName,
            'PhoneNumber' => $customerPhone,
            'WhatsAppNumber' => $customerPhone,
        ]);

        $currentCount = $this->resRepo->getWaitingListByTrip($tripId)->count();

        return $this->resRepo->addToWaitingList([
            'TripID' => $tripId,
            'CustomerID' => $customer->CustomerID,
            'AgencyID' => $agencyId,
            'RequestedSeats' => $requestedSeats,
            'PriorityRank' => $currentCount + 1,
            'Status' => 'WAITING',
            'CreatedAt' => now(),
        ]);
    }

    public function getWaitingList(?int $tripId = null): Collection
    {
        return $this->resRepo->getWaitingListByTrip($tripId);
    }

    public function releaseExpiredHolds(int $actorUserId, int $agencyId): int
    {
        $expired = $this->resRepo->getExpiredOnHoldBookings();
        $count = 0;

        foreach ($expired as $booking) {
            $this->updateBookingStatus(
                $booking->BookingID,
                'CANCELLED',
                'إلغاء تلقائي لانتهاء مهلة السداد (TTL Expired)',
                $actorUserId,
                $agencyId
            );
            $count++;
        }

        $this->seatRepo->releaseExpiredLocks();

        return $count;
    }
}
