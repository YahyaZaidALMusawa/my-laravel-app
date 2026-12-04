<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserAccount extends Model
{
    protected $table = 'user_accounts';
    protected $primaryKey = 'UserID';

    protected $fillable = [
        'EmployeeID', 'RoleID', 'Username', 'PasswordHash', 'LastLogin', 'Status',
    ];

    protected $hidden = ['PasswordHash'];

    protected $casts = [
        'LastLogin' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'EmployeeID');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'RoleID', 'RoleID');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'UserID', 'UserID');
    }
}
