<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $table = 'refunds';
    protected $primaryKey = 'RefundID';

    protected $fillable = [
        'TicketID', 'BookingID', 'PaymentID', 'ApprovedByUserID', 'ProcessedByUserID',
        'RefundType', 'OriginalAmount', 'PenaltyDeducted', 'RefundedAmount',
        'Currency', 'RefundMethod', 'RefundDate', 'VoucherNo', 'Reason',
    ];

    protected $casts = [
        'OriginalAmount' => 'decimal:2',
        'PenaltyDeducted' => 'decimal:2',
        'RefundedAmount' => 'decimal:2',
        'RefundDate' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'TicketID', 'TicketID');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'PaymentID', 'PaymentID');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'ApprovedByUserID', 'UserID');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'ProcessedByUserID', 'UserID');
    }
}
