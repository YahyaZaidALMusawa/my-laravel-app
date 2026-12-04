<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationSegment extends Model
{
    protected $table = 'reservation_segments';
    protected $primaryKey = 'SegmentID';

    protected $fillable = [
        'BookingID', 'TripID', 'FareClassID',
        'BoardingLocationID', 'DropoffLocationID', 'SegmentOrder', 'Direction',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function fareClass(): BelongsTo
    {
        return $this->belongsTo(FareClass::class, 'FareClassID', 'FareClassID');
    }

    public function boardingLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'BoardingLocationID', 'LocationID');
    }

    public function dropoffLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'DropoffLocationID', 'LocationID');
    }
}
