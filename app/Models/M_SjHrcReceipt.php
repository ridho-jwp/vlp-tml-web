<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class M_SjHrcReceipt extends Model
{
    use SoftDeletes;

    protected $table = 'sj_hrc_receipts';

    protected $fillable = [
        'supplier_id',
        'created_by',
        'document_number',
        'arrival_date',
    ];

    protected function casts(): array
    {
        return ['arrival_date' => 'date'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(M_Supplier::class, 'supplier_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(M_User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(M_SjHrcReceiptItem::class, 'receipt_id')->orderBy('line_number');
    }

    public function images(): HasMany
    {
        return $this->hasMany(M_SjHrcReceiptImage::class, 'receipt_id')->orderBy('page_number');
    }
}
