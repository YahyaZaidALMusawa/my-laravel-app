<?php

namespace Presentation\Http\Controllers;

use BLL\DTOs\CreateReservationDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Services\AuthAuditService;
use BLL\Services\NetworkTripService;
use BLL\Services\ReservationWorkflowService;
use BLL\Services\TicketingManifestCargoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationWorkflowService $resService,
        private readonly NetworkTripService $tripService,
        private readonly TicketingManifestCargoService $tmcService,
        private readonly AuthAuditService $authService
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->input('status');
        $mode = $request->input('mode');
        $search = $request->input('search');

        $reservations = $this->resService->listReservations($status, $mode, $search);
        $waitingList = $this->resService->getWaitingList();

        return view('reservations.index', compact('reservations', 'waitingList', 'status', 'mode', 'search'));
    }

    public function create(Request $request): View
    {
        $trips = $this->tripService->getAllTrips()->whereNotIn('TripStatus', ['CANCELLED', 'DEPARTED', 'COMPLETED']);
        $locations = $this->tripService->getLocations();
        $agencies = $this->authService->getAgencies();
        $selectedTripId = $request->filled('trip_id') ? (int) $request->input('trip_id') : ($trips->first()?->TripID);
        $selectedTrip = $selectedTripId ? $this->tripService->getTripDetails($selectedTripId) : null;
        $seats = $selectedTrip ? $this->tripService->getSeatMap($selectedTrip->TripID) : collect();

        return view('reservations.create', compact('trips', 'locations', 'agencies', 'selectedTrip', 'seats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'customer_whatsapp' => ['nullable', 'string', 'max:25'],
            'customer_email' => ['nullable', 'email'],
            'trip_id' => ['required', 'integer'],
            'fare_class_id' => ['required', 'integer'],
            'return_trip_id' => ['nullable', 'integer'],
            'return_fare_class_id' => ['nullable', 'integer'],
            'boarding_location_id' => ['required', 'integer'],
            'dropoff_location_id' => ['required', 'integer'],
            'trip_type' => ['required', 'in:ONE_WAY,ROUND_TRIP,MULTI_CITY,OPEN_RETURN'],
            'agency_id' => ['required', 'integer'],
            'issue_immediately' => ['nullable', 'boolean'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'passengers' => ['required', 'array', 'min:1'],
            'passengers.*.full_name' => ['required', 'string', 'max:150'],
            'passengers.*.passport_no' => ['required', 'string', 'max:50'],
            'passengers.*.passport_expiry' => ['nullable', 'date'],
            'passengers.*.nationality' => ['nullable', 'string', 'max:60'],
            'passengers.*.visa_no' => ['nullable', 'string', 'max:60'],
            'passengers.*.passenger_type' => ['required', 'in:ADT,CHD,INF'],
            'passengers.*.seat_inv_id' => ['nullable', 'integer'],
            'passengers.*.special_requests' => ['nullable', 'string'],
        ]);

        try {
            $dto = new CreateReservationDTO(
                customerName: $validated['customer_name'],
                customerPhone: $validated['customer_phone'],
                customerWhatsapp: $validated['customer_whatsapp'] ?? null,
                customerEmail: $validated['customer_email'] ?? null,
                tripId: (int) $validated['trip_id'],
                fareClassId: (int) $validated['fare_class_id'],
                returnTripId: ! empty($validated['return_trip_id']) ? (int) $validated['return_trip_id'] : null,
                returnFareClassId: ! empty($validated['return_fare_class_id']) ? (int) $validated['return_fare_class_id'] : null,
                boardingLocationId: (int) $validated['boarding_location_id'],
                dropoffLocationId: (int) $validated['dropoff_location_id'],
                tripType: $validated['trip_type'],
                agencyId: (int) $validated['agency_id'],
                createdByUserId: (int) $request->session()->get('auth_user_id'),
                passengers: $validated['passengers'],
                issueImmediately: (bool) ($validated['issue_immediately'] ?? false),
                initialPaymentAmount: isset($validated['initial_payment_amount']) ? (float) $validated['initial_payment_amount'] : null,
                paymentMethod: $validated['payment_method'] ?? null,
                payerName: $validated['payer_name'] ?? null,
                paymentReference: $validated['payment_reference'] ?? null,
            );

            $reservation = $this->resService->createUnifiedReservation($dto);

            return redirect()->route('reservations.show', $reservation->BookingID)
                ->with('success', "تم إنشاء الحجز بنجاح برقم مرجعي: {$reservation->BookingRef_PNR}");
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id): View
    {
        $reservation = $this->resService->getReservation($id);

        return view('reservations.show', compact('reservation'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'booking_status' => ['required', 'in:CONFIRMED,CHECKED_IN,BOARDED,NO_SHOW,CANCELLED'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->resService->updateBookingStatus(
                $id,
                $data['booking_status'],
                $data['reason'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', 'تم تحديث حالة الحجز وتسجيل التغيير في السجل التاريخي.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function issueTickets(Request $request, int $id): RedirectResponse
    {
        try {
            $tickets = $this->tmcService->issueTicketsForReservation(
                $id,
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', "تم إصدار {$tickets->count()} تذكرة رسمية مستقلة بنجاح.");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function addToWaitlist(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trip_id' => ['required', 'integer'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'requested_seats' => ['required', 'integer', 'min:1'],
        ]);

        $this->resService->addToWaitingList(
            (int) $data['trip_id'],
            $data['customer_name'],
            $data['customer_phone'],
            (int) $data['requested_seats'],
            (int) $request->session()->get('auth_agency_id', 1)
        );

        return back()->with('success', 'تم إدراج الطلب في قائمة الانتظار بنجاح.');
    }

    public function releaseExpired(Request $request): RedirectResponse
    {
        $count = $this->resService->releaseExpiredHolds(
            (int) $request->session()->get('auth_user_id'),
            (int) $request->session()->get('auth_agency_id', 1)
        );

        return back()->with('success', "تم تحرير {$count} حجوزات منتهية المهلة (TTL) وإعادة المقاعد للمخزون.");
    }
}
