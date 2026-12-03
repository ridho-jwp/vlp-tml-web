<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class M_SjHrcReceiptImage extends Model
{
    protected $table = 'sj_hrc_receipt_images';

    protected $fillable = [
        'receipt_id',
        'page_number',
        'path',
        'mime_type',
        'file_size',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(M_SjHrcReceipt::class, 'receipt_id');
    }
}
