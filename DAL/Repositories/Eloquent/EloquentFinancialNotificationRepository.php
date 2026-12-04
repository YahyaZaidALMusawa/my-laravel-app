<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\AgencySettlement;
use DAL\Models\Invoice;
use DAL\Models\Notification;
use DAL\Models\Payment;
use DAL\Models\Refund;
use DAL\Repositories\Contracts\FinancialNotificationRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentFinancialNotificationRepository implements FinancialNotificationRepositoryInterface
{
    public function getAllInvoices(?string $status = null): Collection
    {
        $query = Invoice::with(['reservation', 'cargo', 'customer', 'agency', 'payments']);
        if ($status) {
            $query->where('Status', $status);
        }

        return $query->orderByDesc('InvoiceID')->get();
    }

    public function findInvoiceById(int $invoiceId): ?Invoice
    {
        return Invoice::with(['reservation', 'cargo', 'customer', 'agency', 'payments'])->find($invoiceId);
    }

    public function createInvoice(array $data): Invoice
    {
        return Invoice::create($data);
    }

    public function updateInvoiceTotals(int $invoiceId, float $paidAmount, float $remainingAmount, string $status): Invoice
    {
        $invoice = Invoice::findOrFail($invoiceId);
        $invoice->PaidAmount = $paidAmount;
        $invoice->RemainingAmount = $remainingAmount;
        $invoice->Status = $status;
        $invoice->save();

        return $invoice;
    }

    public function getAllPayments(?string $verificationStatus = null): Collection
    {
        $query = Payment::with(['reservation.customer', 'invoice', 'receivedBy.employee', 'verifiedBy.employee']);
        if ($verificationStatus) {
            $query->where('VerificationStatus', $verificationStatus);
        }

        return $query->orderByDesc('PaymentID')->get();
    }

    public function findPaymentById(int $paymentId): ?Payment
    {
        return Payment::with(['invoice', 'reservation'])->find($paymentId);
    }

    public function createPayment(array $data): Payment
    {
        return Payment::create($data);
    }

    public function verifyPayment(int $paymentId, int $verifiedByUserId, string $status): Payment
    {
        $payment = Payment::findOrFail($paymentId);
        $payment->VerifiedByUserID = $verifiedByUserId;
        $payment->VerificationStatus = $status;
        $payment->save();

        return $payment;
    }

    public function getAllRefunds(): Collection
    {
        return Refund::with(['ticket.passenger', 'reservation.customer', 'approvedBy.employee', 'processedBy.employee'])
            ->orderByDesc('RefundID')
            ->get();
    }

    public function createRefund(array $data): Refund
    {
        return Refund::create($data);
    }

    public function getAllSettlements(): Collection
    {
        return AgencySettlement::with(['agency', 'carrier', 'approvedBy.employee'])
            ->orderByDesc('SettlementID')
            ->get();
    }

    public function createSettlement(array $data): AgencySettlement
    {
        return AgencySettlement::create($data);
    }

    public function updateSettlementStatus(int $settlementId, string $status, ?int $approvedByUserId = null): AgencySettlement
    {
        $settlement = AgencySettlement::findOrFail($settlementId);
        $settlement->SettlementStatus = $status;
        if ($approvedByUserId) {
            $settlement->ApprovedByUserID = $approvedByUserId;
        }
        if ($status === 'SETTLED') {
            $settlement->SettledAt = now();
        }
        $settlement->save();

        return $settlement;
    }

    public function calculateAgencySalesForPeriod(int $agencyId, int $carrierId, string $start, string $end): array
    {
        $ticketSales = DB::table('tickets')
            ->join('reservation_segments', 'tickets.SegmentID', '=', 'reservation_segments.SegmentID')
            ->join('scheduled_trips', 'reservation_segments.TripID', '=', 'scheduled_trips.TripID')
            ->where('tickets.IssuingAgencyID', $agencyId)
            ->where('scheduled_trips.CarrierID', $carrierId)
            ->whereBetween(DB::raw('DATE(tickets.IssuedAt)'), [$start, $end])
            ->whereNotIn('tickets.TicketStatus', ['VOID'])
            ->selectRaw('COALESCE(SUM(tickets.TotalPrice), 0) as gross_sales')
            ->value('gross_sales');

        $refunds = DB::table('refunds')
            ->join('tickets', 'refunds.TicketID', '=', 'tickets.TicketID')
            ->join('reservation_segments', 'tickets.SegmentID', '=', 'reservation_segments.SegmentID')
            ->join('scheduled_trips', 'reservation_segments.TripID', '=', 'scheduled_trips.TripID')
            ->where('tickets.IssuingAgencyID', $agencyId)
            ->where('scheduled_trips.CarrierID', $carrierId)
            ->whereBetween(DB::raw('DATE(refunds.RefundDate)'), [$start, $end])
            ->selectRaw('COALESCE(SUM(refunds.RefundedAmount), 0) as refunds_total')
            ->value('refunds_total');

        return [
            'gross_sales' => (float) ($ticketSales ?? 0),
            'refunds_deducted' => (float) ($refunds ?? 0),
        ];
    }

    public function getAllNotifications(int $limit = 100): Collection
    {
        return Notification::with(['customer', 'reservation', 'trip'])
            ->orderByDesc('NotificationID')
            ->limit($limit)
            ->get();
    }

    public function createNotification(array $data): Notification
    {
        return Notification::create($data);
    }

    public function getAgencySalesSummaryView(): Collection
    {
        return collect(DB::select('SELECT * FROM vw_agency_sales_summary'));
    }

    public function getTopRoutesReport(): Collection
    {
        return collect(DB::select("
            SELECT
                r.RouteID,
                orig.City AS OriginCity,
                dest.City AS DestCity,
                r.TransportMode,
                COUNT(DISTINCT rs.BookingID) AS TotalBookings,
                COUNT(DISTINCT t.TicketID) AS TotalTickets
            FROM routes r
            JOIN locations orig ON orig.LocationID = r.OriginLocationID
            JOIN locations dest ON dest.LocationID = r.DestLocationID
            LEFT JOIN scheduled_trips st ON st.RouteID = r.RouteID
            LEFT JOIN reservation_segments rs ON rs.TripID = st.TripID
            LEFT JOIN tickets t ON t.SegmentID = rs.SegmentID AND t.TicketStatus NOT IN ('VOID','CANCELLED')
            GROUP BY r.RouteID, orig.City, dest.City, r.TransportMode
            ORDER BY TotalTickets DESC, TotalBookings DESC
        "));
    }

    public function getEmployeePerformanceReport(): Collection
    {
        return collect(DB::select("
            SELECT
                ua.UserID,
                ua.Username,
                e.FullName,
                e.JobTitle,
                ba.Name AS AgencyName,
                COUNT(DISTINCT res.BookingID) AS BookingsCreated,
                COUNT(DISTINCT t.TicketID) AS TicketsIssued
            FROM user_accounts ua
            JOIN employees e ON e.EmployeeID = ua.EmployeeID
            JOIN branches_agencies ba ON ba.AgencyID = e.AgencyID
            LEFT JOIN reservations res ON res.CreatedByUserID = ua.UserID
            LEFT JOIN tickets t ON t.IssuedByUserID = ua.UserID
            GROUP BY ua.UserID, ua.Username, e.FullName, e.JobTitle, ba.Name
            ORDER BY BookingsCreated DESC, TicketsIssued DESC
        "));
    }

    public function getFinancialSummaryByCurrency(): Collection
    {
        return collect(DB::select("
            SELECT
                Currency,
                COUNT(*) AS InvoiceCount,
                COALESCE(SUM(NetTotal), 0) AS TotalBilled,
                COALESCE(SUM(PaidAmount), 0) AS TotalPaid,
                COALESCE(SUM(RemainingAmount), 0) AS TotalRemaining
            FROM invoices
            WHERE Status != 'CANCELLED'
            GROUP BY Currency
        "));
    }

    public function getBookingStatusCounts(): Collection
    {
        return collect(DB::select("
            SELECT BookingStatus, COUNT(*) AS Total
            FROM reservations
            GROUP BY BookingStatus
        "));
    }
}
