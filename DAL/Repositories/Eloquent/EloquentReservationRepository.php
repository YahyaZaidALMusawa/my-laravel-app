<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\BookingHistory;
use DAL\Models\BookingPassenger;
use DAL\Models\Reservation;
use DAL\Models\ReservationSegment;
use DAL\Models\WaitingList;
use DAL\Repositories\Contracts\ReservationRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentReservationRepository implements ReservationRepositoryInterface
{
    public function getAllReservations(?string $status = null, ?string $mode = null, ?string $search = null): Collection
    {
        $query = Reservation::with([
            'customer', 'agency', 'createdBy.employee',
            'segments.trip.carrier', 'segments.trip.route.origin', 'segments.trip.route.destination',
            'segments.fareClass', 'passengers', 'tickets',
        ]);

        if ($status) {
            $query->where('BookingStatus', $status);
        }
        if ($mode) {
            $query->where('BookingMode', $mode);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('BookingRef_PNR', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('FullName', 'like', "%{$search}%")
                            ->orWhere('PhoneNumber', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderByDesc('BookingID')->get();
    }

    public function findById(int $bookingId): ?Reservation
    {
        return Reservation::with([
            'customer', 'agency', 'createdBy.employee',
            'segments.trip.carrier', 'segments.trip.route.origin', 'segments.trip.route.destination',
            'segments.fareClass', 'segments.boardingLocation', 'segments.dropoffLocation',
            'passengers', 'tickets.passenger', 'tickets.seat', 'tickets.segment.trip',
            'invoices.payments', 'payments', 'history.changedBy.employee',
        ])->find($bookingId);
    }

    public function findByBookingRef(string $ref): ?Reservation
    {
        return Reservation::with([
            'customer', 'agency', 'segments.trip', 'passengers', 'tickets', 'invoices',
        ])->where('BookingRef_PNR', $ref)->first();
    }

    public function createReservation(array $data): Reservation
    {
        return Reservation::create($data);
    }

    public function updateReservation(int $bookingId, array $data): Reservation
    {
        $reservation = Reservation::findOrFail($bookingId);
        $reservation->update($data);

        return $reservation->fresh();
    }

    public function addSegment(array $data): ReservationSegment
    {
        return ReservationSegment::create($data);
    }

    public function attachPassenger(int $bookingId, int $passengerId, string $type, ?string $requests = null): void
    {
        BookingPassenger::create([
            'BookingID' => $bookingId,
            'PassengerID' => $passengerId,
            'PassengerType' => $type,
            'SpecialRequests' => $requests,
        ]);
    }

    public function addHistory(array $data): BookingHistory
    {
        return BookingHistory::create($data);
    }

    public function getExpiredOnHoldBookings(): Collection
    {
        return Reservation::with('tickets')
            ->where('BookingStatus', 'ON_HOLD')
            ->whereNotNull('TicketingTimeLimit')
            ->where('TicketingTimeLimit', '<', now())
            ->get();
    }

    public function getWaitingListByTrip(?int $tripId = null): Collection
    {
        $query = WaitingList::with(['trip.route.origin', 'trip.route.destination', 'customer', 'agency']);
        if ($tripId) {
            $query->where('TripID', $tripId);
        }

        return $query->orderBy('PriorityRank')->orderBy('CreatedAt')->get();
    }

    public function addToWaitingList(array $data): WaitingList
    {
        return WaitingList::create($data);
    }

    public function updateWaitlistStatus(int $waitlistId, string $status): WaitingList
    {
        $entry = WaitingList::findOrFail($waitlistId);
        $entry->Status = $status;
        $entry->save();

        return $entry;
    }
}
