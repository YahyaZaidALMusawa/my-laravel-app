<?php

namespace DAL\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $table = 'role_permissions';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['RoleID', 'PermissionID', 'GrantedAt'];

    protected $casts = [
        'GrantedAt' => 'datetime',
    ];
}
