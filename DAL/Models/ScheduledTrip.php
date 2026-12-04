<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduledTrip extends Model
{
    protected $table = 'scheduled_trips';
    protected $primaryKey = 'TripID';

    protected $fillable = [
        'CarrierID', 'RouteID', 'VehicleID', 'PrimaryCrewID', 'TripOrFlightNo',
        'TripDate', 'AttendanceTime', 'WaitDurationMins', 'DepartureDateTime',
        'ArrivalDateTime', 'DurationMins', 'AvailableSeats', 'TripStatus',
    ];

    protected $casts = [
        'TripDate' => 'date',
        'DepartureDateTime' => 'datetime',
        'ArrivalDateTime' => 'datetime',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'CarrierID', 'CarrierID');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'RouteID', 'RouteID');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(VehicleFleet::class, 'VehicleID', 'VehicleID');
    }

    public function primaryCrew(): BelongsTo
    {
        return $this->belongsTo(DriverCrew::class, 'PrimaryCrewID', 'CrewID');
    }

    public function fareClasses(): HasMany
    {
        return $this->hasMany(FareClass::class, 'TripID', 'TripID');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(SeatInventory::class, 'TripID', 'TripID');
    }

    public function manifests(): HasMany
    {
        return $this->hasMany(TripManifest::class, 'TripID', 'TripID');
    }

    public function cargoItems(): HasMany
    {
        return $this->hasMany(CargoLuggage::class, 'TripID', 'TripID');
    }
}
