<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class M_StorageSetting extends Model
{
    protected $table = 'storage_settings';

    protected $fillable = [
        'target_path',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(M_User::class, 'updated_by');
    }
}
