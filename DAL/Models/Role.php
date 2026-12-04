<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'RoleID';

    protected $fillable = ['RoleName', 'Scope', 'Description'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions',
            'RoleID',
            'PermissionID',
            'RoleID',
            'PermissionID'
        )->withPivot('GrantedAt');
    }

    public function userAccounts(): HasMany
    {
        return $this->hasMany(UserAccount::class, 'RoleID', 'RoleID');
    }
}
