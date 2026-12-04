<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\CargoLuggage;
use DAL\Models\Ticket;
use DAL\Models\TripManifest;
use DAL\Repositories\Contracts\TicketingManifestCargoRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentTicketingManifestCargoRepository implements TicketingManifestCargoRepositoryInterface
{
    public function getAllTickets(?string $status = null, ?string $search = null): Collection
    {
        $query = Ticket::with([
            'reservation.customer', 'passenger', 'segment.trip.carrier',
            'segment.trip.route.origin', 'segment.trip.route.destination',
            'seat', 'fareClass', 'issuingAgency',
        ]);

        if ($status) {
            $query->where('TicketStatus', $status);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('TicketNumber', 'like', "%{$search}%")
                    ->orWhereHas('reservation', fn ($rq) => $rq->where('BookingRef_PNR', 'like', "%{$search}%"))
                    ->orWhereHas('passenger', fn ($pq) => $pq->where('FullName', 'like', "%{$search}%"));
            });
        }

        return $query->orderByDesc('TicketID')->get();
    }

    public function findTicketById(int $ticketId): ?Ticket
    {
        return Ticket::with([
            'reservation.customer', 'passenger', 'segment.trip.carrier',
            'segment.trip.route.origin', 'segment.trip.route.destination',
            'seat', 'fareClass', 'issuingAgency', 'issuedBy.employee', 'parentTicket', 'refund',
        ])->find($ticketId);
    }

    public function findTicketByNumber(string $ticketNumber): ?Ticket
    {
        return Ticket::with(['reservation', 'passenger', 'seat', 'fareClass'])
            ->where('TicketNumber', $ticketNumber)
            ->first();
    }

    public function createTicket(array $data): Ticket
    {
        return Ticket::create($data);
    }

    public function updateTicketStatus(int $ticketId, string $status): Ticket
    {
        $ticket = Ticket::findOrFail($ticketId);
        $ticket->TicketStatus = $status;
        $ticket->save();

        return $ticket;
    }

    public function getAllManifests(): Collection
    {
        return TripManifest::with(['trip.carrier', 'trip.route.origin', 'trip.route.destination', 'generatedBy.employee'])
            ->orderByDesc('ManifestID')
            ->get();
    }

    public function findManifestById(int $manifestId): ?TripManifest
    {
        return TripManifest::with([
            'trip.carrier', 'trip.route.origin', 'trip.route.destination',
            'trip.vehicle', 'trip.primaryCrew', 'generatedBy.employee',
        ])->find($manifestId);
    }

    public function createManifest(array $data): TripManifest
    {
        return TripManifest::create($data);
    }

    public function updateManifestStatus(int $manifestId, string $status): TripManifest
    {
        $manifest = TripManifest::findOrFail($manifestId);
        $manifest->ManifestStatus = $status;
        $manifest->save();

        return $manifest;
    }

    public function getConfirmedPassengersForTrip(int $tripId): Collection
    {
        return Ticket::with(['passenger', 'seat', 'reservation.customer', 'segment.boardingLocation', 'segment.dropoffLocation'])
            ->whereHas('segment', fn ($q) => $q->where('TripID', $tripId))
            ->whereIn('TicketStatus', ['ISSUED', 'REISSUED', 'CHECKED_IN', 'USED'])
            ->orderBy('TicketID')
            ->get();
    }

    public function getAllCargo(?string $status = null): Collection
    {
        $query = CargoLuggage::with([
            'trip.route.origin', 'trip.route.destination', 'reservation',
            'sender', 'origin', 'destination', 'handledBy.employee',
        ]);
        if ($status) {
            $query->where('CargoStatus', $status);
        }

        return $query->orderByDesc('CargoID')->get();
    }

    public function findCargoById(int $cargoId): ?CargoLuggage
    {
        return CargoLuggage::with(['trip', 'reservation', 'sender', 'origin', 'destination'])->find($cargoId);
    }

    public function createCargo(array $data): CargoLuggage
    {
        return CargoLuggage::create($data);
    }

    public function updateCargoStatus(int $cargoId, string $status): CargoLuggage
    {
        $cargo = CargoLuggage::findOrFail($cargoId);
        $cargo->CargoStatus = $status;
        $cargo->save();

        return $cargo;
    }
}
