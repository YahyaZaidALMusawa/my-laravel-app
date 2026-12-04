<?php

namespace DAL\Repositories\Eloquent;

use DAL\Models\DriverCrew;
use DAL\Models\Location;
use DAL\Models\Route;
use DAL\Models\ScheduledTrip;
use DAL\Models\VehicleFleet;
use DAL\Repositories\Contracts\NetworkFleetRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentNetworkFleetRepository implements NetworkFleetRepositoryInterface
{
    public function getAllLocations(): Collection
    {
        return Location::orderBy('Country')->orderBy('City')->get();
    }

    public function findLocationById(int $locationId): ?Location
    {
        return Location::find($locationId);
    }

    public function getAllRoutes(): Collection
    {
        return Route::with(['origin', 'destination', 'stops.location'])
            ->orderBy('RouteID')
            ->get();
    }

    public function findRouteById(int $routeId): ?Route
    {
        return Route::with(['origin', 'destination', 'stops.location'])->find($routeId);
    }

    public function getAllVehicles(): Collection
    {
        return VehicleFleet::with('carrier')->orderBy('VehicleID')->get();
    }

    public function getAllCrew(): Collection
    {
        return DriverCrew::with('carrier')->orderBy('CrewID')->get();
    }

    public function searchTrips(?int $originId, ?int $destId, ?string $tripDate, ?string $mode): Collection
    {
        $query = ScheduledTrip::with([
            'carrier', 'route.origin', 'route.destination', 'route.stops.location',
            'vehicle', 'primaryCrew', 'fareClasses',
        ]);

        if ($originId) {
            $query->whereHas('route', fn ($q) => $q->where('OriginLocationID', $originId));
        }
        if ($destId) {
            $query->whereHas('route', fn ($q) => $q->where('DestLocationID', $destId));
        }
        if ($tripDate) {
            $query->whereDate('TripDate', $tripDate);
        }
        if ($mode) {
            $query->whereHas('carrier', fn ($q) => $q->where('TransportMode', $mode));
        }

        return $query->orderBy('DepartureDateTime')->get();
    }

    public function getAllTrips(): Collection
    {
        return ScheduledTrip::with([
            'carrier', 'route.origin', 'route.destination', 'route.stops.location',
            'vehicle', 'primaryCrew', 'fareClasses',
        ])->orderBy('DepartureDateTime')->get();
    }

    public function findTripById(int $tripId): ?ScheduledTrip
    {
        return ScheduledTrip::with([
            'carrier', 'route.origin', 'route.destination', 'route.stops.location',
            'vehicle', 'primaryCrew', 'fareClasses', 'seats',
        ])->find($tripId);
    }

    public function createTrip(array $data): ScheduledTrip
    {
        return ScheduledTrip::create($data);
    }

    public function updateTripStatus(int $tripId, string $status): ScheduledTrip
    {
        $trip = ScheduledTrip::findOrFail($tripId);
        $trip->TripStatus = $status;
        $trip->save();

        return $trip;
    }

    public function adjustAvailableSeats(int $tripId, int $delta): void
    {
        $trip = ScheduledTrip::findOrFail($tripId);
        $trip->AvailableSeats = max(0, $trip->AvailableSeats + $delta);
        $trip->save();
    }

    public function getOccupancySummary(): Collection
    {
        return collect(DB::select('SELECT * FROM vw_trip_occupancy_summary ORDER BY TripDate ASC'));
    }
}
