<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    protected $table = 'carriers';
    protected $primaryKey = 'CarrierID';

    protected $fillable = [
        'CarrierCode', 'Name', 'TransportMode', 'LicenseNo', 'ApiIntegrationType',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(BranchAgency::class, 'ParentCarrierID', 'CarrierID');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(VehicleFleet::class, 'CarrierID', 'CarrierID');
    }

    public function crew(): HasMany
    {
        return $this->hasMany(DriverCrew::class, 'CarrierID', 'CarrierID');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(ScheduledTrip::class, 'CarrierID', 'CarrierID');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(AgencySettlement::class, 'CarrierID', 'CarrierID');
    }
}
