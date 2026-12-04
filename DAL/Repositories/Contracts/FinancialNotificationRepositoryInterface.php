<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\AgencySettlement;
use DAL\Models\Invoice;
use DAL\Models\Notification;
use DAL\Models\Payment;
use DAL\Models\Refund;
use Illuminate\Support\Collection;

interface FinancialNotificationRepositoryInterface
{
    public function getAllInvoices(?string $status = null): Collection;
    public function findInvoiceById(int $invoiceId): ?Invoice;
    public function createInvoice(array $data): Invoice;
    public function updateInvoiceTotals(int $invoiceId, float $paidAmount, float $remainingAmount, string $status): Invoice;
    public function getAllPayments(?string $verificationStatus = null): Collection;
    public function findPaymentById(int $paymentId): ?Payment;
    public function createPayment(array $data): Payment;
    public function verifyPayment(int $paymentId, int $verifiedByUserId, string $status): Payment;
    public function getAllRefunds(): Collection;
    public function createRefund(array $data): Refund;
    public function getAllSettlements(): Collection;
    public function createSettlement(array $data): AgencySettlement;
    public function updateSettlementStatus(int $settlementId, string $status, ?int $approvedByUserId = null): AgencySettlement;
    public function calculateAgencySalesForPeriod(int $agencyId, int $carrierId, string $start, string $end): array;
    public function getAllNotifications(int $limit = 100): Collection;
    public function createNotification(array $data): Notification;
    public function getAgencySalesSummaryView(): Collection;
    public function getTopRoutesReport(): Collection;
    public function getEmployeePerformanceReport(): Collection;
    public function getFinancialSummaryByCurrency(): Collection;
    public function getBookingStatusCounts(): Collection;
}
