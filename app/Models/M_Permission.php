<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class M_Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = ['name', 'slug'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(M_Role::class, 'role_permissions', 'permission_id', 'role_id');
    }

    public function userActions(): HasMany
    {
        return $this->hasMany(M_UserPermissionAction::class, 'permission_id');
    }
}
