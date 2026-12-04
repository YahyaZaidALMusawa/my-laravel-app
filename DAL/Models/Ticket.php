<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $table = 'tickets';
    protected $primaryKey = 'TicketID';

    protected $fillable = [
        'TicketNumber', 'BookingID', 'PassengerID', 'SegmentID', 'SeatInvID',
        'FareClassID', 'IssuedByUserID', 'IssuingAgencyID', 'ParentTicketID',
        'BaseFare', 'TaxesAndFees', 'TotalPrice', 'Currency',
        'BaggageAllowanceKg', 'TicketStatus', 'IssuedAt',
    ];

    protected $casts = [
        'BaseFare' => 'decimal:2',
        'TaxesAndFees' => 'decimal:2',
        'TotalPrice' => 'decimal:2',
        'IssuedAt' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(Passenger::class, 'PassengerID', 'PassengerID');
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(ReservationSegment::class, 'SegmentID', 'SegmentID');
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(SeatInventory::class, 'SeatInvID', 'SeatInvID');
    }

    public function fareClass(): BelongsTo
    {
        return $this->belongsTo(FareClass::class, 'FareClassID', 'FareClassID');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'IssuedByUserID', 'UserID');
    }

    public function issuingAgency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'IssuingAgencyID', 'AgencyID');
    }

    public function parentTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ParentTicketID', 'TicketID');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'TicketID', 'TicketID');
    }
}
