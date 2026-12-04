<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'PaymentID';

    protected $fillable = [
        'BookingID', 'InvoiceID', 'PayerName', 'ReceivedByUserID', 'VerifiedByUserID',
        'PaymentDate', 'Amount', 'Currency', 'PaymentMethod', 'ReferenceNo', 'VerificationStatus',
    ];

    protected $casts = [
        'PaymentDate' => 'datetime',
        'Amount' => 'decimal:2',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'InvoiceID', 'InvoiceID');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'ReceivedByUserID', 'UserID');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'VerifiedByUserID', 'UserID');
    }
}
