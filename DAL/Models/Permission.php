<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $table = 'permissions';
    protected $primaryKey = 'PermissionID';

    protected $fillable = ['PermCode', 'Module', 'Description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_permissions',
            'PermissionID',
            'RoleID',
            'PermissionID',
            'RoleID'
        )->withPivot('GrantedAt');
    }
}
