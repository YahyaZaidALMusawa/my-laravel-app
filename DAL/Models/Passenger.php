<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passenger extends Model
{
    protected $table = 'passengers';
    protected $primaryKey = 'PassengerID';

    protected $fillable = [
        'FullName', 'PassportNumberEncrypted', 'PassportExpiry',
        'DateOfBirth', 'Nationality', 'VisaOrResidencyNo', 'PassengerType',
    ];

    protected $casts = [
        'PassportNumberEncrypted' => 'encrypted',
        'PassportExpiry' => 'date',
        'DateOfBirth' => 'date',
    ];

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(
            Reservation::class,
            'booking_passengers',
            'PassengerID',
            'BookingID',
            'PassengerID',
            'BookingID'
        )->withPivot(['PassengerType', 'SpecialRequests']);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'PassengerID', 'PassengerID');
    }
}
