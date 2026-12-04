<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\FareClass;
use DAL\Models\SeatInventory;
use Illuminate\Support\Collection;

interface PricingSeatRepositoryInterface
{
    public function getFareClassesByTrip(int $tripId): Collection;
    public function findFareClassById(int $fareClassId): ?FareClass;
    public function createFareClass(array $data): FareClass;
    public function getSeatMapByTrip(int $tripId): Collection;
    public function findSeatById(int $seatInvId): ?SeatInventory;
    public function generateSeatsForTrip(int $tripId, int $capacity, string $mode): int;
    public function releaseExpiredLocks(): int;
    public function lockSeatAtomically(int $seatInvId, int $userId, int $minutes = 15): bool;
    public function markSeatStatus(int $seatInvId, string $status): void;
}
