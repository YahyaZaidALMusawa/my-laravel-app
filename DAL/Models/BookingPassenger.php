<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPassenger extends Model
{
    protected $table = 'booking_passengers';
    protected $primaryKey = 'BookingPassengerID';

    protected $fillable = ['BookingID', 'PassengerID', 'PassengerType', 'SpecialRequests'];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(Passenger::class, 'PassengerID', 'PassengerID');
    }
}
