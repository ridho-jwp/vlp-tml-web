<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class M_UserPermissionAction extends Model
{
    protected $table = 'user_permission_actions';

    protected $fillable = [
        'user_id',
        'permission_id',
        'can_create',
        'can_update',
        'can_delete',
    ];

    protected function casts(): array
    {
        return [
            'can_create' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(M_User::class, 'user_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(M_Permission::class, 'permission_id');
    }
}
