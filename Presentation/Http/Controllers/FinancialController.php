<?php

namespace Presentation\Http\Controllers;

use BLL\DTOs\PaymentDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Services\AuthAuditService;
use BLL\Services\FinancialSettlementService;
use BLL\Services\TicketingManifestCargoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialController extends Controller
{
    public function __construct(
        private readonly FinancialSettlementService $finService,
        private readonly TicketingManifestCargoService $tmcService,
        private readonly AuthAuditService $authService
    ) {
    }

    public function invoices(Request $request): View
    {
        $status = $request->input('status');
        $invoices = $this->finService->listInvoices($status);

        return view('financials.invoices', compact('invoices', 'status'));
    }

    public function payments(Request $request): View
    {
        $verification = $request->input('verification');
        $payments = $this->finService->listPayments($verification);
        $unpaidInvoices = $this->finService->listInvoices()->whereIn('Status', ['UNPAID', 'PARTIAL']);

        return view('financials.payments', compact('payments', 'unpaidInvoices', 'verification'));
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'in:YER,SAR,USD'],
            'payment_method' => ['required', 'in:CASH,EXCHANGE_TRANSFER,BANK_TRANSFER,MADA,CARD,AGENT_CREDIT'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $dto = new PaymentDTO(
                invoiceId: (int) $data['invoice_id'],
                bookingId: null,
                amount: (float) $data['amount'],
                currency: $data['currency'],
                paymentMethod: $data['payment_method'],
                payerName: $data['payer_name'] ?? null,
                referenceNo: $data['reference_no'] ?? null,
                receivedByUserId: (int) $request->session()->get('auth_user_id'),
                agencyId: (int) $request->session()->get('auth_agency_id', 1),
            );

            $this->finService->recordPayment($dto);

            return back()->with('success', 'تم تسجيل الدفعة وتحديث رصيد الفاتورة بنجاح.');
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function verifyPayment(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:VERIFIED,REJECTED'],
        ]);

        try {
            $this->finService->verifyPayment(
                $id,
                $data['decision'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', 'تم تحديث حالة التحقق المحاسبي للدفعة.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refunds(): View
    {
        $refunds = $this->finService->listRefunds();
        $refundableTickets = $this->tmcService->listTickets()->whereIn('TicketStatus', ['ISSUED', 'REISSUED']);

        return view('financials.refunds', compact('refunds', 'refundableTickets'));
    }

    public function storeRefund(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'refund_type' => ['required', 'in:VOID,REFUND'],
            'refund_method' => ['required', 'string', 'max:30'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $refund = $this->finService->processTicketRefund(
                (int) $data['ticket_id'],
                $data['refund_type'],
                $data['refund_method'],
                $data['reason'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', "تم تنفيذ الاسترداد وإصدار سند صرف رقم: {$refund->VoucherNo}");
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function settlements(): View
    {
        $settlements = $this->finService->listSettlements();
        $agencies = $this->authService->getAgencies();
        $carriers = $this->authService->getCarriers();

        return view('financials.settlements', compact('settlements', 'agencies', 'carriers'));
    }

    public function generateSettlement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'agency_id' => ['required', 'integer'],
            'carrier_id' => ['required', 'integer'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date'],
        ]);

        try {
            $this->finService->generateAgencySettlement(
                (int) $data['agency_id'],
                (int) $data['carrier_id'],
                $data['period_start'],
                $data['period_end'],
                (int) $request->session()->get('auth_user_id')
            );

            return back()->with('success', 'تم احتساب التسوية وفصل عمولة الوكيل عن مستحقات الناقل.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approveSettlement(Request $request, int $id): RedirectResponse
    {
        try {
            $this->finService->settleAgencyStatement(
                $id,
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', 'تم اعتماد وإغلاق التسوية المالية للوكيل.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
