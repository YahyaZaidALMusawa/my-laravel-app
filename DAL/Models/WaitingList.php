<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitingList extends Model
{
    protected $table = 'waiting_list';
    protected $primaryKey = 'WaitlistID';
    public $timestamps = false;

    protected $fillable = [
        'TripID', 'CustomerID', 'AgencyID', 'RequestedSeats', 'PriorityRank', 'Status', 'CreatedAt',
    ];

    protected $casts = [
        'CreatedAt' => 'datetime',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }
}
