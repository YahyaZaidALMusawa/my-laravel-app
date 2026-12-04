<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatInventory extends Model
{
    protected $table = 'seat_inventory';
    protected $primaryKey = 'SeatInvID';

    protected $fillable = [
        'TripID', 'SeatNumber', 'SeatType', 'SeatStatus', 'LockedUntil', 'LockedByUserID',
    ];

    protected $casts = [
        'LockedUntil' => 'datetime',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function lockedByUser(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'LockedByUserID', 'UserID');
    }
}
