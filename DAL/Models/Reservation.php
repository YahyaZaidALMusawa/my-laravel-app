<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $table = 'reservations';
    protected $primaryKey = 'BookingID';

    protected $fillable = [
        'BookingRef_PNR', 'CustomerID', 'AgencyID', 'CreatedByUserID',
        'BookingMode', 'TripType', 'BookingDate', 'TicketingTimeLimit',
        'BookingStatus', 'TotalAmount', 'Currency',
    ];

    protected $casts = [
        'BookingDate' => 'datetime',
        'TicketingTimeLimit' => 'datetime',
        'TotalAmount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'CreatedByUserID', 'UserID');
    }

    public function segments(): HasMany
    {
        return $this->hasMany(ReservationSegment::class, 'BookingID', 'BookingID')->orderBy('SegmentOrder');
    }

    public function passengers(): BelongsToMany
    {
        return $this->belongsToMany(
            Passenger::class,
            'booking_passengers',
            'BookingID',
            'PassengerID',
            'BookingID',
            'PassengerID'
        )->withPivot(['BookingPassengerID', 'PassengerType', 'SpecialRequests']);
    }

    public function bookingPassengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class, 'BookingID', 'BookingID');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'BookingID', 'BookingID');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'BookingID', 'BookingID');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'BookingID', 'BookingID');
    }

    public function history(): HasMany
    {
        return $this->hasMany(BookingHistory::class, 'BookingID', 'BookingID')->orderByDesc('ChangedAt');
    }
}
