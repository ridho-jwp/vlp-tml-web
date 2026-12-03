<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class M_Role extends Model
{
    public const TYPE_ADMIN = 'admin';

    public const TYPE_MITRAKERJA = 'mitrakerja';

    public const TYPE_SUPERADMIN = 'superadmin';

    protected $table = 'roles';

    protected $fillable = ['name', 'slug', 'role_type'];

    public function hasType(string $type): bool
    {
        return $this->role_type === $type;
    }

    public function users(): HasMany
    {
        return $this->hasMany(M_User::class, 'role_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(M_Permission::class, 'role_permissions', 'role_id', 'permission_id');
    }
}
