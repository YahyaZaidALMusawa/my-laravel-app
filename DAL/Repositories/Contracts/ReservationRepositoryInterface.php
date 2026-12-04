<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\BookingHistory;
use DAL\Models\Reservation;
use DAL\Models\WaitingList;
use Illuminate\Support\Collection;

interface ReservationRepositoryInterface
{
    public function getAllReservations(?string $status = null, ?string $mode = null, ?string $search = null): Collection;
    public function findById(int $bookingId): ?Reservation;
    public function findByBookingRef(string $ref): ?Reservation;
    public function createReservation(array $data): Reservation;
    public function updateReservation(int $bookingId, array $data): Reservation;
    public function addSegment(array $data): \DAL\Models\ReservationSegment;
    public function attachPassenger(int $bookingId, int $passengerId, string $type, ?string $requests = null): void;
    public function addHistory(array $data): BookingHistory;
    public function getExpiredOnHoldBookings(): Collection;
    public function getWaitingListByTrip(?int $tripId = null): Collection;
    public function addToWaitingList(array $data): WaitingList;
    public function updateWaitlistStatus(int $waitlistId, string $status): WaitingList;
}
