<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $table = 'employees';
    protected $primaryKey = 'EmployeeID';

    protected $fillable = [
        'AgencyID', 'FullName', 'JobTitle', 'Phone', 'Email', 'HireDate', 'IsActive',
    ];

    protected $casts = [
        'HireDate' => 'date',
        'IsActive' => 'boolean',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(BranchAgency::class, 'AgencyID', 'AgencyID');
    }

    public function userAccount(): HasOne
    {
        return $this->hasOne(UserAccount::class, 'EmployeeID', 'EmployeeID');
    }
}
