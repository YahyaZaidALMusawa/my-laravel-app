<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CargoLuggage extends Model
{
    protected $table = 'cargo_luggage';
    protected $primaryKey = 'CargoID';

    protected $fillable = [
        'WaybillNo', 'TripID', 'BookingID', 'SenderCustomerID', 'ReceiverName',
        'ReceiverPhone', 'OriginLocationID', 'DestLocationID', 'HandledByUserID',
        'WeightKg', 'PiecesCount', 'CargoFee', 'Currency', 'CargoStatus',
    ];

    protected $casts = [
        'WeightKg' => 'decimal:2',
        'CargoFee' => 'decimal:2',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'SenderCustomerID', 'CustomerID');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'OriginLocationID', 'LocationID');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'DestLocationID', 'LocationID');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'HandledByUserID', 'UserID');
    }
}
