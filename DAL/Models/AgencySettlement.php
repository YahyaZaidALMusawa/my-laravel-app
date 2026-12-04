<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencySettlement extends Model
{
    protected $table = 'agency_settlements';
    protected $primaryKey = 'SettlementID';

    protected $fillable = [
        'AgencyID', 'CarrierID', 'ApprovedByUserID', 'PeriodStart', 'PeriodEnd',
        'GrossSales', 'CarrierPayable', 'AgencyCommission', 'RefundsDeducted',
        'NetSettlementAmount', 'Currency', 'SettlementStatus', 'SettledAt',
    ];

    protected $casts = [
        'PeriodStart' => 'date',
        'PeriodEnd' => 'date',
        'GrossSales' => 'decimal:2',
        'CarrierPayable' => 'decimal:2',
        'AgencyCommission' => 'decimal:2',
        'RefundsDeducted' => 'decimal:2',
        'NetSettlementAmount' => 'decimal:2',
        'SettledAt' => 'datetime',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'CarrierID', 'CarrierID');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'ApprovedByUserID', 'UserID');
    }
}
