<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BranchAgency extends Model
{
    protected $table = 'branches_agencies';
    protected $primaryKey = 'AgencyID';

    protected $fillable = [
        'ParentCarrierID', 'Name', 'Type', 'Country', 'City',
        'CurrencyDefault', 'CommissionType', 'CommissionRate',
        'CreditLimit', 'CurrentBalance',
    ];

    protected $casts = [
        'CommissionRate' => 'decimal:2',
        'CreditLimit' => 'decimal:2',
        'CurrentBalance' => 'decimal:2',
    ];

    public function parentCarrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'ParentCarrierID', 'CarrierID');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'AgencyID', 'AgencyID');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'AgencyID', 'AgencyID');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(AgencySettlement::class, 'AgencyID', 'AgencyID');
    }
}
