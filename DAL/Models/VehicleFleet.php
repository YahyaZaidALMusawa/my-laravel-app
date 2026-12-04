<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleFleet extends Model
{
    protected $table = 'vehicles_fleet';
    protected $primaryKey = 'VehicleID';

    protected $fillable = [
        'CarrierID', 'VehicleMode', 'FleetNumber', 'PlateOrTailNo',
        'ModelOrClass', 'TotalCapacity', 'AmenitiesJSON', 'Status',
    ];

    protected $casts = [
        'AmenitiesJSON' => 'array',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'CarrierID', 'CarrierID');
    }
}
