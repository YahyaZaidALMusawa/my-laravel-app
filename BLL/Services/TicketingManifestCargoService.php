<?php

namespace BLL\Services;

use BLL\DTOs\CargoCreateDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Validators\BookingRulesValidator;
use DAL\DataAccessSettings;
use DAL\Models\CargoLuggage;
use DAL\Models\Ticket;
use DAL\Models\TripManifest;
use DAL\Repositories\Contracts\CustomerPassengerRepositoryInterface;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use DAL\Repositories\Contracts\TicketingManifestCargoRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TicketingManifestCargoService
{
    public function __construct(
        private readonly TicketingManifestCargoRepositoryInterface $tmcRepo,
        private readonly ReservationRepositoryInterface $resRepo,
        private readonly PricingSeatRepositoryInterface $seatRepo,
        private readonly NetworkFleetRepositoryInterface $netRepo,
        private readonly CustomerPassengerRepositoryInterface $custRepo,
        private readonly FinancialNotificationRepositoryInterface $finRepo,
        private readonly BookingRulesValidator $validator,
        private readonly AuthAuditService $authAudit
    ) {
    }

    public function listTickets(?string $status = null, ?string $search = null): Collection
    {
        return $this->tmcRepo->getAllTickets($status, $search);
    }

    public function getTicket(int $ticketId): Ticket
    {
        $ticket = $this->tmcRepo->findTicketById($ticketId);
        if (! $ticket) {
            throw new BusinessRuleException('التذكرة غير موجودة.');
        }

        return $ticket;
    }

    public function issueTicketsForReservation(int $bookingId, int $actorUserId, int $agencyId): Collection
    {
        $this->authAudit->ensurePermission($actorUserId, 'tickets.issue');

        $reservation = $this->resRepo->findById($bookingId);
        if (! $reservation) {
            throw new BusinessRuleException('الحجز غير موجود.');
        }
        if ($reservation->BookingStatus === 'CANCELLED') {
            throw new BusinessRuleException('لا يمكن إصدار تذاكر لحجز ملغى.');
        }
        if ($reservation->tickets->whereIn('TicketStatus', ['ISSUED', 'REISSUED'])->count() > 0) {
            throw new BusinessRuleException('تم إصدار تذاكر لهذا الحجز مسبقاً.');
        }

        $segment = $reservation->segments->first();
        if (! $segment) {
            throw new BusinessRuleException('لا توجد مقاطع سفر مرتبطة بالحجز.');
        }

        $fareClass = $segment->fareClass;
        $isIntl = (bool) ($segment->trip->route->IsInternational ?? true);
        $mode = $reservation->BookingMode;

        return DataAccessSettings::transaction(function () use (
            $reservation, $segment, $fareClass, $isIntl, $mode, $actorUserId, $agencyId
        ) {
            $issued = collect();
            $availableSeats = $this->seatRepo->getSeatMapByTrip($segment->TripID)
                ->where('SeatStatus', 'AVAILABLE')
                ->values();
            $seatCursor = 0;

            foreach ($reservation->passengers as $passenger) {
                $this->validator->validatePassengerDocumentsForTicketing($passenger, $isIntl);

                $seatId = null;
                if (isset($availableSeats[$seatCursor])) {
                    $seatId = $availableSeats[$seatCursor]->SeatInvID;
                    $this->seatRepo->markSeatStatus($seatId, 'BOOKED');
                    $seatCursor++;
                }

                $ticketNo = $mode === 'AIR'
                    ? '099-' . random_int(1000000000, 9999999999)
                    : 'TK-' . random_int(100000, 999999);

                $ticket = $this->tmcRepo->createTicket([
                    'TicketNumber' => $ticketNo,
                    'BookingID' => $reservation->BookingID,
                    'PassengerID' => $passenger->PassengerID,
                    'SegmentID' => $segment->SegmentID,
                    'SeatInvID' => $seatId,
                    'FareClassID' => $fareClass->FareClassID,
                    'IssuedByUserID' => $actorUserId,
                    'IssuingAgencyID' => $agencyId,
                    'BaseFare' => $fareClass->BasePrice,
                    'TaxesAndFees' => $fareClass->TaxesAndFees,
                    'TotalPrice' => (float) $fareClass->BasePrice + (float) $fareClass->TaxesAndFees,
                    'Currency' => $fareClass->Currency,
                    'BaggageAllowanceKg' => $fareClass->BaggageAllowanceKg,
                    'TicketStatus' => 'ISSUED',
                    'IssuedAt' => now(),
                ]);

                $issued->push($ticket);
            }

            $this->resRepo->updateReservation($reservation->BookingID, ['BookingStatus' => 'TICKETED']);

            $this->resRepo->addHistory([
                'BookingID' => $reservation->BookingID,
                'ChangedByUserID' => $actorUserId,
                'ChangeType' => 'ISSUE',
                'NewSnapshotJSON' => ['Tickets' => $issued->pluck('TicketNumber')->all()],
                'ChangedAt' => now(),
                'Reason' => 'إصدار التذاكر الرسمية للركاب',
            ]);

            $this->authAudit->logAction(
                $actorUserId,
                $agencyId,
                'Tickets',
                $reservation->BookingID,
                'ISSUE',
                null,
                ['BookingRef_PNR' => $reservation->BookingRef_PNR, 'TicketCount' => $issued->count()]
            );

            return $issued;
        });
    }

    public function reissueTicket(int $ticketId, int $newTripId, int $newFareClassId, string $reason, int $actorUserId, int $agencyId): Ticket
    {
        $this->authAudit->ensurePermission($actorUserId, 'tickets.issue');

        $oldTicket = $this->getTicket($ticketId);
        if (! in_array($oldTicket->TicketStatus, ['ISSUED', 'REISSUED'], true)) {
            throw new BusinessRuleException('لا يمكن إعادة إصدار تذكرة بهذه الحالة.');
        }

        $newTrip = $this->netRepo->findTripById($newTripId);
        $newFare = $this->seatRepo->findFareClassById($newFareClassId);
        if (! $newTrip || ! $newFare) {
            throw new BusinessRuleException('بيانات الرحلة الجديدة أو الفئة غير صالحة.');
        }
        $this->validator->validateTripBookable($newTrip, 1);

        return DataAccessSettings::transaction(function () use ($oldTicket, $newTrip, $newFare, $reason, $actorUserId, $agencyId) {
            $this->tmcRepo->updateTicketStatus($oldTicket->TicketID, 'REISSUED');
            if ($oldTicket->SeatInvID) {
                $this->seatRepo->markSeatStatus($oldTicket->SeatInvID, 'AVAILABLE');
            }
            $this->netRepo->adjustAvailableSeats($oldTicket->segment->TripID, 1);

            $newSegment = $this->resRepo->addSegment([
                'BookingID' => $oldTicket->BookingID,
                'TripID' => $newTrip->TripID,
                'FareClassID' => $newFare->FareClassID,
                'BoardingLocationID' => $oldTicket->segment->BoardingLocationID,
                'DropoffLocationID' => $oldTicket->segment->DropoffLocationID,
                'SegmentOrder' => ($oldTicket->reservation->segments->max('SegmentOrder') ?? 1) + 1,
                'Direction' => 'OUTBOUND',
            ]);

            $mode = $newTrip->carrier->TransportMode;
            $newTicketNo = $mode === 'AIR'
                ? '099-' . random_int(1000000000, 9999999999)
                : 'TK-' . random_int(100000, 999999);

            $newTotal = (float) $newFare->BasePrice + (float) $newFare->TaxesAndFees;
            $fareDiff = $newTotal - (float) $oldTicket->TotalPrice;
            $changeFee = (float) $newFare->ChangeFee;

            $newTicket = $this->tmcRepo->createTicket([
                'TicketNumber' => $newTicketNo,
                'BookingID' => $oldTicket->BookingID,
                'PassengerID' => $oldTicket->PassengerID,
                'SegmentID' => $newSegment->SegmentID,
                'SeatInvID' => null,
                'FareClassID' => $newFare->FareClassID,
                'IssuedByUserID' => $actorUserId,
                'IssuingAgencyID' => $agencyId,
                'ParentTicketID' => $oldTicket->TicketID,
                'BaseFare' => $newFare->BasePrice,
                'TaxesAndFees' => $newFare->TaxesAndFees,
                'TotalPrice' => $newTotal,
                'Currency' => $newFare->Currency,
                'BaggageAllowanceKg' => $newFare->BaggageAllowanceKg,
                'TicketStatus' => 'ISSUED',
                'IssuedAt' => now(),
            ]);

            $this->netRepo->adjustAvailableSeats($newTrip->TripID, -1);

            $this->resRepo->addHistory([
                'BookingID' => $oldTicket->BookingID,
                'ChangedByUserID' => $actorUserId,
                'ChangeType' => 'REISSUE',
                'OldSnapshotJSON' => ['TicketNumber' => $oldTicket->TicketNumber],
                'NewSnapshotJSON' => ['TicketNumber' => $newTicket->TicketNumber, 'NewTrip' => $newTrip->TripOrFlightNo],
                'FareDiff' => $fareDiff,
                'ChangeFee' => $changeFee,
                'ChangedAt' => now(),
                'Reason' => $reason,
            ]);

            return $newTicket;
        });
    }

    public function listManifests(): Collection
    {
        return $this->tmcRepo->getAllManifests();
    }

    public function getManifestWithPassengers(int $manifestId): array
    {
        $manifest = $this->tmcRepo->findManifestById($manifestId);
        if (! $manifest) {
            throw new BusinessRuleException('كشف الركاب غير موجود.');
        }

        $passengers = $this->tmcRepo->getConfirmedPassengersForTrip($manifest->TripID);

        return ['manifest' => $manifest, 'passengers' => $passengers];
    }

    public function generateTripManifest(int $tripId, string $borderCrossingName, int $actorUserId, int $agencyId): TripManifest
    {
        $this->authAudit->ensurePermission($actorUserId, 'manifests.manage');

        $trip = $this->netRepo->findTripById($tripId);
        if (! $trip) {
            throw new BusinessRuleException('الرحلة غير موجودة.');
        }

        $tickets = $this->tmcRepo->getConfirmedPassengersForTrip($tripId);
        $totalBaggage = $tickets->sum('BaggageAllowanceKg');

        return DataAccessSettings::transaction(function () use ($trip, $borderCrossingName, $tickets, $totalBaggage, $actorUserId, $agencyId) {
            $manifest = $this->tmcRepo->createManifest([
                'TripID' => $trip->TripID,
                'GeneratedByUserID' => $actorUserId,
                'ManifestNo' => 'MNF-' . $trip->TripOrFlightNo . '-' . strtoupper(Str::random(4)),
                'BorderCrossingName' => $borderCrossingName,
                'GeneratedAt' => now(),
                'TotalPassengers' => $tickets->count(),
                'TotalBaggageKg' => $totalBaggage,
                'ManifestStatus' => 'FINALIZED',
            ]);

            $this->authAudit->logAction(
                $actorUserId,
                $agencyId,
                'Trip_Manifests',
                $manifest->ManifestID,
                'CREATE',
                null,
                ['ManifestNo' => $manifest->ManifestNo, 'TotalPassengers' => $manifest->TotalPassengers]
            );

            return $manifest;
        });
    }

    public function listCargo(?string $status = null): Collection
    {
        return $this->tmcRepo->getAllCargo($status);
    }

    public function createCargoWaybill(CargoCreateDTO $dto): CargoLuggage
    {
        $this->authAudit->ensurePermission($dto->handledByUserId, 'cargo.manage');

        return DataAccessSettings::transaction(function () use ($dto) {
            $sender = $this->custRepo->createOrUpdateCustomer([
                'FullName' => $dto->senderName,
                'PhoneNumber' => $dto->senderPhone,
                'WhatsAppNumber' => $dto->senderPhone,
            ]);

            $cargo = $this->tmcRepo->createCargo([
                'WaybillNo' => 'WB-' . date('Y') . '-' . random_int(10000, 99999),
                'TripID' => $dto->tripId,
                'BookingID' => $dto->bookingId,
                'SenderCustomerID' => $sender->CustomerID,
                'ReceiverName' => $dto->receiverName,
                'ReceiverPhone' => $dto->receiverPhone,
                'OriginLocationID' => $dto->originLocationId,
                'DestLocationID' => $dto->destLocationId,
                'HandledByUserID' => $dto->handledByUserId,
                'WeightKg' => $dto->weightKg,
                'PiecesCount' => $dto->piecesCount,
                'CargoFee' => $dto->cargoFee,
                'Currency' => $dto->currency,
                'CargoStatus' => 'RECEIVED',
            ]);

            $this->finRepo->createInvoice([
                'InvoiceNo' => 'INV-CRG-' . strtoupper(Str::random(6)),
                'CargoID' => $cargo->CargoID,
                'CustomerID' => $sender->CustomerID,
                'AgencyID' => $dto->agencyId,
                'IssuedByUserID' => $dto->handledByUserId,
                'IssueDate' => now(),
                'SubTotal' => $dto->cargoFee,
                'TaxesTotal' => 0,
                'DiscountAmount' => 0,
                'NetTotal' => $dto->cargoFee,
                'PaidAmount' => $dto->cargoFee,
                'RemainingAmount' => 0,
                'Currency' => $dto->currency,
                'InvoiceType' => 'CARGO_BILL',
                'Status' => 'PAID',
            ]);

            $this->authAudit->logAction(
                $dto->handledByUserId,
                $dto->agencyId,
                'Cargo_Luggage',
                $cargo->CargoID,
                'CREATE',
                null,
                ['WaybillNo' => $cargo->WaybillNo, 'WeightKg' => $cargo->WeightKg]
            );

            return $cargo;
        });
    }

    public function updateCargoStatus(int $cargoId, string $status, int $actorUserId, int $agencyId): CargoLuggage
    {
        $this->authAudit->ensurePermission($actorUserId, 'cargo.manage');

        $updated = $this->tmcRepo->updateCargoStatus($cargoId, $status);

        $this->authAudit->logAction(
            $actorUserId,
            $agencyId,
            'Cargo_Luggage',
            $cargoId,
            'UPDATE',
            null,
            ['CargoStatus' => $status]
        );

        return $updated;
    }
}
