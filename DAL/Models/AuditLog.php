<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'LogID';
    public $timestamps = false;

    protected $fillable = [
        'UserID', 'AgencyID', 'EntityName', 'RecordID', 'Action', 'OldJSON', 'NewJSON', 'Timestamp',
    ];

    protected $casts = [
        'OldJSON' => 'array',
        'NewJSON' => 'array',
        'Timestamp' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'UserID', 'UserID');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }
}
