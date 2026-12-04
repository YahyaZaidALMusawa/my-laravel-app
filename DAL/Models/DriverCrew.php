<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverCrew extends Model
{
    protected $table = 'drivers_crew';
    protected $primaryKey = 'CrewID';

    protected $fillable = [
        'CarrierID', 'FullName', 'LicenseNo', 'CrewRole', 'Phone', 'Status',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'CarrierID', 'CarrierID');
    }
}
