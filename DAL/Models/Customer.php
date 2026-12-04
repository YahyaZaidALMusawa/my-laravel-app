<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';
    protected $primaryKey = 'CustomerID';

    protected $fillable = [
        'FullName', 'PhoneNumber', 'WhatsAppNumber', 'Email', 'PassportNumber', 'DateOfBirth',
    ];

    protected $casts = [
        'DateOfBirth' => 'date',
    ];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'CustomerID', 'CustomerID');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'CustomerID', 'CustomerID');
    }
}
