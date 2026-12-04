<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\FareClass;
use DAL\Models\SeatInventory;
use DAL\Repositories\Contracts\PricingSeatRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentPricingSeatRepository implements PricingSeatRepositoryInterface
{
    public function getFareClassesByTrip(int $tripId): Collection
    {
        return FareClass::where('TripID', $tripId)->orderBy('BasePrice')->get();
    }

    public function findFareClassById(int $fareClassId): ?FareClass
    {
        return FareClass::find($fareClassId);
    }

    public function createFareClass(array $data): FareClass
    {
        return FareClass::create($data);
    }

    public function getSeatMapByTrip(int $tripId): Collection
    {
        $this->releaseExpiredLocks();

        return SeatInventory::where('TripID', $tripId)
            ->orderBy('SeatInvID')
            ->get();
    }

    public function findSeatById(int $seatInvId): ?SeatInventory
    {
        return SeatInventory::find($seatInvId);
    }

    public function generateSeatsForTrip(int $tripId, int $capacity, string $mode): int
    {
        $created = 0;
        $prefix = $mode === 'AIR' ? 'S' : 'A';
        $types = ['WINDOW', 'AISLE', 'FRONT', 'FAMILY'];

        for ($i = 1; $i <= $capacity; $i++) {
            $seatNo = $prefix . $i;
            SeatInventory::firstOrCreate(
                ['TripID' => $tripId, 'SeatNumber' => $seatNo],
                [
                    'SeatType' => $i <= 8 ? 'FRONT' : $types[$i % 2],
                    'SeatStatus' => 'AVAILABLE',
                ]
            );
            $created++;
        }

        return $created;
    }

    public function releaseExpiredLocks(): int
    {
        return SeatInventory::where('SeatStatus', 'HELD')
            ->whereNotNull('LockedUntil')
            ->where('LockedUntil', '<', now())
            ->update([
                'SeatStatus' => 'AVAILABLE',
                'LockedUntil' => null,
                'LockedByUserID' => null,
            ]);
    }

    public function lockSeatAtomically(int $seatInvId, int $userId, int $minutes = 15): bool
    {
        $this->releaseExpiredLocks();

        $affected = SeatInventory::where('SeatInvID', $seatInvId)
            ->where(function ($q) use ($userId) {
                $q->where('SeatStatus', 'AVAILABLE')
                    ->orWhere(function ($sub) use ($userId) {
                        $sub->where('SeatStatus', 'HELD')
                            ->where('LockedByUserID', $userId);
                    });
            })
            ->update([
                'SeatStatus' => 'HELD',
                'LockedUntil' => now()->addMinutes($minutes),
                'LockedByUserID' => $userId,
            ]);

        return $affected > 0;
    }

    public function markSeatStatus(int $seatInvId, string $status): void
    {
        SeatInventory::where('SeatInvID', $seatInvId)->update([
            'SeatStatus' => $status,
            'LockedUntil' => $status === 'HELD' ? now()->addMinutes(30) : null,
        ]);
    }
}
