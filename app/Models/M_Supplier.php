<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class M_Supplier extends Model
{
    protected $table = 'suppliers';

    protected $fillable = [
        'company_name',
        'phone',
        'address',
    ];

    public function sjHrcReceipts(): HasMany
    {
        return $this->hasMany(M_SjHrcReceipt::class, 'supplier_id');
    }
}
