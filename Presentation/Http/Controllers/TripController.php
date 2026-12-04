<?php

namespace Presentation\Http\Controllers;

use BLL\DTOs\TripCreateDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Services\AuthAuditService;
use BLL\Services\NetworkTripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function __construct(
        private readonly NetworkTripService $tripService,
        private readonly AuthAuditService $authService
    ) {
    }

    public function index(Request $request): View
    {
        $originId = $request->filled('origin_id') ? (int) $request->input('origin_id') : null;
        $destId = $request->filled('dest_id') ? (int) $request->input('dest_id') : null;
        $tripDate = $request->input('trip_date');
        $mode = $request->input('mode');

        $trips = ($originId || $destId || $tripDate || $mode)
            ? $this->tripService->searchTrips($originId, $destId, $tripDate, $mode)
            : $this->tripService->getAllTrips();

        $locations = $this->tripService->getLocations();

        return view('trips.index', compact('trips', 'locations', 'originId', 'destId', 'tripDate', 'mode'));
    }

    public function show(int $id): View
    {
        $trip = $this->tripService->getTripDetails($id);
        $seats = $this->tripService->getSeatMap($id);

        return view('trips.show', compact('trip', 'seats'));
    }

    public function create(): View
    {
        $carriers = $this->authService->getCarriers();
        $routes = $this->tripService->getRoutes();
        $vehicles = $this->tripService->getVehicles();
        $crew = $this->tripService->getCrew();

        return view('trips.create', compact('carriers', 'routes', 'vehicles', 'crew'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'carrier_id' => ['required', 'integer'],
            'route_id' => ['required', 'integer'],
            'vehicle_id' => ['required', 'integer'],
            'primary_crew_id' => ['nullable', 'integer'],
            'trip_or_flight_no' => ['required', 'string', 'max:25'],
            'trip_date' => ['required', 'date'],
            'attendance_time' => ['nullable', 'string'],
            'wait_duration_mins' => ['nullable', 'integer', 'min:0'],
            'departure_datetime' => ['required', 'date'],
            'arrival_datetime' => ['required', 'date'],
            'cabin_or_bus_class' => ['required', 'string'],
            'fare_code' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'taxes_and_fees' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'in:YER,SAR,USD'],
            'season_tag' => ['required', 'in:REGULAR,UMRAH,HAJJ,EID'],
            'baggage_allowance_kg' => ['required', 'integer', 'min:0'],
            'change_fee' => ['nullable', 'numeric', 'min:0'],
            'cancel_penalty_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $dto = new TripCreateDTO(
                carrierId: (int) $data['carrier_id'],
                routeId: (int) $data['route_id'],
                vehicleId: (int) $data['vehicle_id'],
                primaryCrewId: ! empty($data['primary_crew_id']) ? (int) $data['primary_crew_id'] : null,
                tripOrFlightNo: $data['trip_or_flight_no'],
                tripDate: $data['trip_date'],
                attendanceTime: $data['attendance_time'] ?? null,
                waitDurationMins: (int) ($data['wait_duration_mins'] ?? 0),
                departureDateTime: $data['departure_datetime'],
                arrivalDateTime: $data['arrival_datetime'],
                cabinOrBusClass: $data['cabin_or_bus_class'],
                fareCode: $data['fare_code'],
                basePrice: (float) $data['base_price'],
                taxesAndFees: (float) ($data['taxes_and_fees'] ?? 0),
                currency: $data['currency'],
                seasonTag: $data['season_tag'],
                baggageAllowanceKg: (int) $data['baggage_allowance_kg'],
                changeFee: (float) ($data['change_fee'] ?? 0),
                cancelPenaltyPct: (float) ($data['cancel_penalty_pct'] ?? 0),
                actorUserId: (int) $request->session()->get('auth_user_id'),
                actorAgencyId: (int) $request->session()->get('auth_agency_id', 1),
            );

            $trip = $this->tripService->createScheduledTrip($dto);

            return redirect()->route('trips.show', $trip->TripID)
                ->with('success', "تم جدولة الرحلة ({$trip->TripOrFlightNo}) وتوليد خريطة المقاعد وفئة السعر بنجاح.");
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'trip_status' => ['required', 'in:SCHEDULED,DELAYED,BOARDING,DEPARTED,COMPLETED,CANCELLED'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->tripService->updateTripStatusWithNotification(
                $id,
                $data['trip_status'],
                $data['reason'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', 'تم تحديث حالة الرحلة وإرسال إشعارات تلقائية للمسافرين عند اللزوم.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
