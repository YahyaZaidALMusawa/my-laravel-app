<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingHistory extends Model
{
    protected $table = 'booking_history';
    protected $primaryKey = 'HistoryID';
    public $timestamps = false;

    protected $fillable = [
        'BookingID', 'ChangedByUserID', 'ChangeType', 'OldSnapshotJSON',
        'NewSnapshotJSON', 'FareDiff', 'ChangeFee', 'ChangedAt', 'Reason',
    ];

    protected $casts = [
        'OldSnapshotJSON' => 'array',
        'NewSnapshotJSON' => 'array',
        'FareDiff' => 'decimal:2',
        'ChangeFee' => 'decimal:2',
        'ChangedAt' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'ChangedByUserID', 'UserID');
    }
}
