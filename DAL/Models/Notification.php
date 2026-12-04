<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'NotificationID';

    protected $fillable = [
        'BookingID', 'TripID', 'CustomerID', 'Channel', 'EventType',
        'MessageBody', 'SentAt', 'DeliveryStatus',
    ];

    protected $casts = [
        'SentAt' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(ScheduledTrip::class, 'TripID', 'TripID');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }
}
