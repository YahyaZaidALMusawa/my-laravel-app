<?php

namespace DAL\Repositories\Contracts;

use DAL\Models\Location;
use DAL\Models\Route;
use DAL\Models\ScheduledTrip;
use Illuminate\Support\Collection;

interface NetworkFleetRepositoryInterface
{
    public function getAllLocations(): Collection;
    public function findLocationById(int $locationId): ?Location;
    public function getAllRoutes(): Collection;
    public function findRouteById(int $routeId): ?Route;
    public function getAllVehicles(): Collection;
    public function getAllCrew(): Collection;
    public function searchTrips(?int $originId, ?int $destId, ?string $tripDate, ?string $mode): Collection;
    public function getAllTrips(): Collection;
    public function findTripById(int $tripId): ?ScheduledTrip;
    public function createTrip(array $data): ScheduledTrip;
    public function updateTripStatus(int $tripId, string $status): ScheduledTrip;
    public function adjustAvailableSeats(int $tripId, int $delta): void;
    public function getOccupancySummary(): Collection;
}
