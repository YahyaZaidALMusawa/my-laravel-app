<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripManifest extends Model
{
    protected $table = 'trip_manifests';
    protected $primaryKey = 'ManifestID';

    protected $fillable = [
        'TripID', 'GeneratedByUserID', 'ManifestNo', 'BorderCrossingName',
        'GeneratedAt', 'TotalPassengers', 'TotalBaggageKg', 'ManifestStatus',
    ];

    protected $casts = [
        'GeneratedAt' => 'datetime',
        'TotalBaggageKg' => 'decimal:2',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'GeneratedByUserID', 'UserID');
    }
}
