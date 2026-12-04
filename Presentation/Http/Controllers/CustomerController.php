<?php

namespace Presentation\Http\Controllers;

use BLL\Services\CustomerPassengerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerPassengerService $customerService
    ) {
    }

    public function index(Request $request): View
    {
        $query = $request->input('q');
        $customers = $this->customerService->searchCustomers($query);

        return view('customers.index', compact('customers', 'query'));
    }

    public function show(int $id): View
    {
        $customer = $this->customerService->getCustomerDetails($id);
        abort_if(! $customer, 404);

        return view('customers.show', compact('customer'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'FullName' => ['required', 'string', 'max:150'],
            'PhoneNumber' => ['required', 'string', 'max:25'],
            'WhatsAppNumber' => ['nullable', 'string', 'max:25'],
            'Email' => ['nullable', 'email', 'max:150'],
            'PassportNumber' => ['nullable', 'string', 'max:40'],
            'DateOfBirth' => ['nullable', 'date'],
        ]);

        $customer = $this->customerService->saveCustomer(
            $data,
            (int) $request->session()->get('auth_user_id'),
            (int) $request->session()->get('auth_agency_id', 1)
        );

        return redirect()->route('customers.show', $customer->CustomerID)
            ->with('success', 'تم حفظ ملف العميل بنجاح.');
    }

    public function lookupByPhone(Request $request): JsonResponse
    {
        $phone = trim((string) $request->input('phone'));
        if ($phone === '') {
            return response()->json(['found' => false]);
        }

        $customer = $this->customerService->lookupByPhone($phone);
        if (! $customer) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'customer' => [
                'CustomerID' => $customer->CustomerID,
                'FullName' => $customer->FullName,
                'PhoneNumber' => $customer->PhoneNumber,
                'WhatsAppNumber' => $customer->WhatsAppNumber,
                'Email' => $customer->Email,
                'PassportNumber' => $customer->PassportNumber,
                'ReservationsCount' => $customer->reservations->count(),
            ],
        ]);
    }
}
