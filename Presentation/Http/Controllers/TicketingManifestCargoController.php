<?php

namespace Presentation\Http\Controllers;

use BLL\DTOs\CargoCreateDTO;
use BLL\Exceptions\BusinessRuleException;
use BLL\Services\NetworkTripService;
use BLL\Services\TicketingManifestCargoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketingManifestCargoController extends Controller
{
    public function __construct(
        private readonly TicketingManifestCargoService $tmcService,
        private readonly NetworkTripService $tripService
    ) {
    }

    public function ticketsIndex(Request $request): View
    {
        $status = $request->input('status');
        $search = $request->input('search');
        $tickets = $this->tmcService->listTickets($status, $search);
        $trips = $this->tripService->getAllTrips();

        return view('tickets.index', compact('tickets', 'trips', 'status', 'search'));
    }

    public function showTicket(int $id): View
    {
        $ticket = $this->tmcService->getTicket($id);
        $trips = $this->tripService->getAllTrips()->whereNotIn('TripStatus', ['CANCELLED', 'DEPARTED', 'COMPLETED']);

        return view('tickets.show', compact('ticket', 'trips'));
    }

    public function reissueTicket(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'new_trip_id' => ['required', 'integer'],
            'new_fare_class_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $newTicket = $this->tmcService->reissueTicket(
                $id,
                (int) $data['new_trip_id'],
                (int) $data['new_fare_class_id'],
                $data['reason'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return redirect()->route('tickets.show', $newTicket->TicketID)
                ->with('success', "تم إعادة إصدار التذكرة بنجاح برقم جديد: {$newTicket->TicketNumber}");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function manifestsIndex(): View
    {
        $manifests = $this->tmcService->listManifests();
        $trips = $this->tripService->getAllTrips();

        return view('manifests.index', compact('manifests', 'trips'));
    }

    public function generateManifest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trip_id' => ['required', 'integer'],
            'border_crossing_name' => ['required', 'string', 'max:120'],
        ]);

        try {
            $manifest = $this->tmcService->generateTripManifest(
                (int) $data['trip_id'],
                $data['border_crossing_name'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return redirect()->route('manifests.show', $manifest->ManifestID)
                ->with('success', "تم إصدار كشف الركاب للمنفذ البري: {$manifest->ManifestNo}");
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function showManifest(int $id): View
    {
        $data = $this->tmcService->getManifestWithPassengers($id);

        return view('manifests.show', [
            'manifest' => $data['manifest'],
            'passengers' => $data['passengers'],
        ]);
    }

    public function cargoIndex(Request $request): View
    {
        $status = $request->input('status');
        $cargoItems = $this->tmcService->listCargo($status);
        $trips = $this->tripService->getAllTrips();
        $locations = $this->tripService->getLocations();

        return view('cargo.index', compact('cargoItems', 'trips', 'locations', 'status'));
    }

    public function storeCargo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'trip_id' => ['required', 'integer'],
            'booking_id' => ['nullable', 'integer'],
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['required', 'string', 'max:25'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'receiver_phone' => ['required', 'string', 'max:25'],
            'origin_location_id' => ['required', 'integer'],
            'dest_location_id' => ['required', 'integer'],
            'weight_kg' => ['required', 'numeric', 'min:0.5'],
            'pieces_count' => ['required', 'integer', 'min:1'],
            'cargo_fee' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'in:YER,SAR,USD'],
        ]);

        try {
            $dto = new CargoCreateDTO(
                tripId: (int) $data['trip_id'],
                bookingId: ! empty($data['booking_id']) ? (int) $data['booking_id'] : null,
                senderName: $data['sender_name'],
                senderPhone: $data['sender_phone'],
                receiverName: $data['receiver_name'],
                receiverPhone: $data['receiver_phone'],
                originLocationId: (int) $data['origin_location_id'],
                destLocationId: (int) $data['dest_location_id'],
                weightKg: (float) $data['weight_kg'],
                piecesCount: (int) $data['pieces_count'],
                cargoFee: (float) $data['cargo_fee'],
                currency: $data['currency'],
                handledByUserId: (int) $request->session()->get('auth_user_id'),
                agencyId: (int) $request->session()->get('auth_agency_id', 1),
            );

            $cargo = $this->tmcService->createCargoWaybill($dto);

            return back()->with('success', "تم إصدار بوليصة الشحن ({$cargo->WaybillNo}) والفاتورة بنجاح.");
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateCargoStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'cargo_status' => ['required', 'in:RECEIVED,LOADED,IN_TRANSIT,DELIVERED'],
        ]);

        try {
            $this->tmcService->updateCargoStatus(
                $id,
                $data['cargo_status'],
                (int) $request->session()->get('auth_user_id'),
                (int) $request->session()->get('auth_agency_id', 1)
            );

            return back()->with('success', 'تم تحديث حالة الشحنة بنجاح.');
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
