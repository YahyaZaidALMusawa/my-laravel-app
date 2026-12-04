<?php

namespace BLL\Services;

use BLL\DTOs\PaymentDTO;
use BLL\Exceptions\BusinessRuleException;
use DAL\DataAccessSettings;
use DAL\Models\AgencySettlement;
use DAL\Models\Payment;
use DAL\Models\Refund;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use DAL\Repositories\Contracts\OrganizationRbacRepositoryInterface;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use DAL\Repositories\Contracts\TicketingManifestCargoRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FinancialSettlementService
{
    public function __construct(
        private readonly FinancialNotificationRepositoryInterface $finRepo,
        private readonly TicketingManifestCargoRepositoryInterface $tmcRepo,
        private readonly ReservationRepositoryInterface $resRepo,
        private readonly PricingSeatRepositoryInterface $seatRepo,
        private readonly NetworkFleetRepositoryInterface $netRepo,
        private readonly OrganizationRbacRepositoryInterface $orgRepo,
        private readonly AuthAuditService $authAudit
    ) {
    }

    public function listInvoices(?string $status = null): Collection
    {
        return $this->finRepo->getAllInvoices($status);
    }

    public function listPayments(?string $verificationStatus = null): Collection
    {
        return $this->finRepo->getAllPayments($verificationStatus);
    }

    public function listRefunds(): Collection
    {
        return $this->finRepo->getAllRefunds();
    }

    public function listSettlements(): Collection
    {
        return $this->finRepo->getAllSettlements();
    }

    public function recordPayment(PaymentDTO $dto): Payment
    {
        $this->authAudit->ensurePermission($dto->receivedByUserId, 'payments.collect');

        $invoice = $this->finRepo->findInvoiceById($dto->invoiceId);
        if (! $invoice) {
            throw new BusinessRuleException('الفاتورة غير موجودة.');
        }

        if ($dto->amount <= 0) {
            throw new BusinessRuleException('مبلغ الدفعة يجب أن يكون أكبر من الصفر.');
        }

        if ($dto->amount > (float) $invoice->RemainingAmount + 0.01) {
            throw new BusinessRuleException("المبلغ المدخل ({$dto->amount}) يتجاوز المتبقي على الفاتورة ({$invoice->RemainingAmount}).");
        }

        return DataAccessSettings::transaction(function () use ($dto, $invoice) {
            $verified = $dto->autoVerify || $dto->paymentMethod === 'CASH';

            $payment = $this->finRepo->createPayment([
                'BookingID' => $dto->bookingId ?: $invoice->BookingID,
                'InvoiceID' => $invoice->InvoiceID,
                'PayerName' => $dto->payerName ?: $invoice->customer?->FullName,
                'ReceivedByUserID' => $dto->receivedByUserId,
                'VerifiedByUserID' => $verified ? $dto->receivedByUserId : null,
                'PaymentDate' => now(),
                'Amount' => $dto->amount,
                'Currency' => $dto->currency,
                'PaymentMethod' => $dto->paymentMethod,
                'ReferenceNo' => $dto->referenceNo,
                'VerificationStatus' => $verified ? 'VERIFIED' : 'PENDING',
            ]);

            $newPaid = (float) $invoice->PaidAmount + $dto->amount;
            $newRemaining = max(0, (float) $invoice->NetTotal - $newPaid);
            $newStatus = $newRemaining <= 0.01 ? 'PAID' : 'PARTIAL';

            $this->finRepo->updateInvoiceTotals($invoice->InvoiceID, $newPaid, $newRemaining, $newStatus);

            if ($invoice->BookingID && $invoice->reservation?->BookingStatus === 'ON_HOLD') {
                $this->resRepo->updateReservation($invoice->BookingID, ['BookingStatus' => 'CONFIRMED']);
            }

            if ($dto->paymentMethod === 'AGENT_CREDIT') {
                $this->orgRepo->updateAgencyBalance($dto->agencyId, $dto->amount);
            }

            $this->authAudit->logAction(
                $dto->receivedByUserId,
                $dto->agencyId,
                'Payments',
                $payment->PaymentID,
                'CREATE',
                null,
                ['Amount' => $dto->amount, 'Method' => $dto->paymentMethod, 'InvoiceNo' => $invoice->InvoiceNo]
            );

            return $payment;
        });
    }

    public function verifyPayment(int $paymentId, string $decision, int $actorUserId, int $agencyId): Payment
    {
        $this->authAudit->ensurePermission($actorUserId, 'payments.verify');

        if (! in_array($decision, ['VERIFIED', 'REJECTED'], true)) {
            throw new BusinessRuleException('قرار التحقق غير صالح.');
        }

        $payment = $this->finRepo->findPaymentById($paymentId);
        if (! $payment) {
            throw new BusinessRuleException('الدفعة غير موجودة.');
        }

        return DataAccessSettings::transaction(function () use ($payment, $decision, $actorUserId, $agencyId) {
            $updated = $this->finRepo->verifyPayment($payment->PaymentID, $actorUserId, $decision);

            if ($decision === 'REJECTED' && $payment->invoice) {
                $invoice = $payment->invoice;
                $newPaid = max(0, (float) $invoice->PaidAmount - (float) $payment->Amount);
                $newRem = max(0, (float) $invoice->NetTotal - $newPaid);
                $status = $newPaid <= 0 ? 'UNPAID' : 'PARTIAL';
                $this->finRepo->updateInvoiceTotals($invoice->InvoiceID, $newPaid, $newRem, $status);
            }

            $this->authAudit->logAction(
                $actorUserId,
                $agencyId,
                'Payments',
                $payment->PaymentID,
                'VERIFY',
                ['VerificationStatus' => $payment->VerificationStatus],
                ['VerificationStatus' => $decision]
            );

            return $updated;
        });
    }

    public function processTicketRefund(int $ticketId, string $refundType, string $refundMethod, string $reason, int $actorUserId, int $agencyId): Refund
    {
        $this->authAudit->ensurePermission($actorUserId, 'refunds.approve');

        $ticket = $this->tmcRepo->findTicketById($ticketId);
        if (! $ticket) {
            throw new BusinessRuleException('التذكرة غير موجودة.');
        }

        if (in_array($ticket->TicketStatus, ['VOID', 'REFUNDED', 'USED'], true)) {
            throw new BusinessRuleException("لا يمكن استرداد هذه التذكرة لأن حالتها الحالية: {$ticket->TicketStatus}.");
        }

        $fare = $ticket->fareClass;
        if ($refundType === 'REFUND' && $fare && ! $fare->IsRefundable) {
            throw new BusinessRuleException('فئة السعر لهذه التذكرة غير قابلة للاسترداد.');
        }

        return DataAccessSettings::transaction(function () use ($ticket, $fare, $refundType, $refundMethod, $reason, $actorUserId, $agencyId) {
            $original = (float) $ticket->TotalPrice;
            $penalty = 0.0;

            if ($refundType === 'REFUND' && $fare) {
                $penalty = round($original * ((float) $fare->CancelPenaltyPct / 100.0), 2);
            }
            $refunded = max(0, $original - $penalty);

            $refund = $this->finRepo->createRefund([
                'TicketID' => $ticket->TicketID,
                'BookingID' => $ticket->BookingID,
                'PaymentID' => $ticket->reservation?->payments?->first()?->PaymentID,
                'ApprovedByUserID' => $actorUserId,
                'ProcessedByUserID' => $actorUserId,
                'RefundType' => $refundType,
                'OriginalAmount' => $original,
                'PenaltyDeducted' => $penalty,
                'RefundedAmount' => $refunded,
                'Currency' => $ticket->Currency,
                'RefundMethod' => $refundMethod,
                'RefundDate' => now(),
                'VoucherNo' => 'VCH-' . date('Y') . '-' . strtoupper(Str::random(5)),
                'Reason' => $reason,
            ]);

            $this->tmcRepo->updateTicketStatus($ticket->TicketID, $refundType === 'VOID' ? 'VOID' : 'REFUNDED');

            if ($ticket->SeatInvID) {
                $this->seatRepo->markSeatStatus($ticket->SeatInvID, 'AVAILABLE');
            }
            if ($ticket->segment) {
                $this->netRepo->adjustAvailableSeats($ticket->segment->TripID, 1);
            }

            $this->resRepo->addHistory([
                'BookingID' => $ticket->BookingID,
                'ChangedByUserID' => $actorUserId,
                'ChangeType' => 'CANCEL',
                'OldSnapshotJSON' => ['TicketNumber' => $ticket->TicketNumber, 'Status' => $ticket->TicketStatus],
                'NewSnapshotJSON' => ['RefundVoucher' => $refund->VoucherNo, 'RefundedAmount' => $refunded],
                'ChangeFee' => $penalty,
                'ChangedAt' => now(),
                'Reason' => $reason,
            ]);

            $this->authAudit->logAction(
                $actorUserId,
                $agencyId,
                'Refunds',
                $refund->RefundID,
                'CREATE',
                null,
                ['VoucherNo' => $refund->VoucherNo, 'RefundedAmount' => $refunded]
            );

            return $refund;
        });
    }

    public function generateAgencySettlement(int $agencyId, int $carrierId, string $periodStart, string $periodEnd, int $actorUserId): AgencySettlement
    {
        $this->authAudit->ensurePermission($actorUserId, 'payments.verify');

        $agency = $this->orgRepo->findAgencyById($agencyId);
        $carrier = $this->orgRepo->findCarrierById($carrierId);
        if (! $agency || ! $carrier) {
            throw new BusinessRuleException('الوكالة أو الناقل غير موجود.');
        }

        $calc = $this->finRepo->calculateAgencySalesForPeriod($agencyId, $carrierId, $periodStart, $periodEnd);
        $gross = $calc['gross_sales'];
        $refunds = $calc['refunds_deducted'];

        $commission = $agency->CommissionType === 'PERCENT'
            ? round($gross * ((float) $agency->CommissionRate / 100.0), 2)
            : (float) $agency->CommissionRate;

        $carrierPayable = max(0, $gross - $commission);
        $netSettlement = max(0, $carrierPayable - $refunds);

        return DataAccessSettings::transaction(function () use (
            $agency, $carrier, $periodStart, $periodEnd, $gross, $carrierPayable, $commission, $refunds, $netSettlement, $actorUserId
        ) {
            $settlement = $this->finRepo->createSettlement([
                'AgencyID' => $agency->AgencyID,
                'CarrierID' => $carrier->CarrierID,
                'ApprovedByUserID' => $actorUserId,
                'PeriodStart' => $periodStart,
                'PeriodEnd' => $periodEnd,
                'GrossSales' => $gross,
                'CarrierPayable' => $carrierPayable,
                'AgencyCommission' => $commission,
                'RefundsDeducted' => $refunds,
                'NetSettlementAmount' => $netSettlement,
                'Currency' => $agency->CurrencyDefault,
                'SettlementStatus' => 'OPEN',
            ]);

            $this->authAudit->logAction(
                $actorUserId,
                $agency->AgencyID,
                'Agency_Settlements',
                $settlement->SettlementID,
                'CREATE',
                null,
                ['GrossSales' => $gross, 'Commission' => $commission, 'NetSettlement' => $netSettlement]
            );

            return $settlement;
        });
    }

    public function settleAgencyStatement(int $settlementId, int $actorUserId, int $agencyId): AgencySettlement
    {
        $this->authAudit->ensurePermission($actorUserId, 'payments.verify');

        $settled = $this->finRepo->updateSettlementStatus($settlementId, 'SETTLED', $actorUserId);

        $this->authAudit->logAction(
            $actorUserId,
            $agencyId,
            'Agency_Settlements',
            $settlementId,
            'VERIFY',
            ['SettlementStatus' => 'OPEN'],
            ['SettlementStatus' => 'SETTLED']
        );

        return $settled;
    }
}
