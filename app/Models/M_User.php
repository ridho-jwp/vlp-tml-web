<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class M_User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'is_active',
        'module_access',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'module_access' => 'array',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(M_Role::class, 'role_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(M_ActivityLog::class, 'user_id');
    }

    public function permissionActions(): HasMany
    {
        return $this->hasMany(M_UserPermissionAction::class, 'user_id');
    }

    public function hasRole(string $slug): bool
    {
        return $this->role?->slug === $slug;
    }

    public function hasRoleType(string $type): bool
    {
        return $this->role?->hasType($type) ?? false;
    }

    public function hasModuleAccess(string $moduleSlug): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        $role = $this->role;

        if ($role === null) {
            return false;
        }

        $roleGrantsAccess = $role->permissions()
            ->where('permissions.slug', $moduleSlug)
            ->exists();

        if (! $roleGrantsAccess) {
            return false;
        }

        if ($moduleSlug === 'dashboard') {
            return true;
        }

        $moduleAccess = $this->module_access;

        return $moduleAccess === null || in_array($moduleSlug, $moduleAccess, true);
    }

    public function canPerformModuleAction(string $moduleSlug, string $action): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        if (! $this->hasModuleAccess($moduleSlug)) {
            return false;
        }

        $column = match ($action) {
            'create' => 'can_create',
            'update' => 'can_update',
            'delete' => 'can_delete',
            default => null,
        };

        if ($column === null) {
            return false;
        }

        return (bool) $this->permissionActions()
            ->whereHas('permission', fn ($query) => $query->where('slug', $moduleSlug))
            ->value($column);
    }
}
