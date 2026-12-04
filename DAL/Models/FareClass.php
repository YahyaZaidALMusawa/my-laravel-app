<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FareClass extends Model
{
    protected $table = 'fare_classes';
    protected $primaryKey = 'FareClassID';

    protected $fillable = [
        'CarrierID', 'TripID', 'CabinOrBusClass', 'FareCode', 'BasePrice',
        'TaxesAndFees', 'Currency', 'SeasonTag', 'BaggageAllowanceKg',
        'IsRefundable', 'IsModifiable', 'ChangeFee', 'CancelPenaltyPct', 'AllocatedSeats',
    ];

    protected $casts = [
        'BasePrice' => 'decimal:2',
        'TaxesAndFees' => 'decimal:2',
        'ChangeFee' => 'decimal:2',
        'CancelPenaltyPct' => 'decimal:2',
        'IsRefundable' => 'boolean',
        'IsModifiable' => 'boolean',
    ];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'CarrierID', 'CarrierID');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }
}
