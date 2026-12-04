<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $primaryKey = 'InvoiceID';

    protected $fillable = [
        'InvoiceNo', 'BookingID', 'CargoID', 'CustomerID', 'AgencyID', 'IssuedByUserID',
        'IssueDate', 'SubTotal', 'TaxesTotal', 'DiscountAmount', 'NetTotal',
        'PaidAmount', 'RemainingAmount', 'Currency', 'InvoiceType', 'Status',
    ];

    protected $casts = [
        'IssueDate' => 'datetime',
        'SubTotal' => 'decimal:2',
        'TaxesTotal' => 'decimal:2',
        'DiscountAmount' => 'decimal:2',
        'NetTotal' => 'decimal:2',
        'PaidAmount' => 'decimal:2',
        'RemainingAmount' => 'decimal:2',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'BookingID', 'BookingID');
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(CargoLuggage::class, 'CargoID', 'CargoID');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'InvoiceID', 'InvoiceID');
    }
}
