<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class M_SjHrcReceiptItem extends Model
{
    use SoftDeletes;

    protected $table = 'sj_hrc_receipt_items';

    protected $fillable = [
        'receipt_id',
        'line_number',
        'batch',
        'size_a',
        'size_b',
        'weight',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(M_SjHrcReceipt::class, 'receipt_id');
    }
}
