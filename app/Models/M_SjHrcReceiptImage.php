<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class M_SjHrcReceiptImage extends Model
{
    protected $table = 'sj_hrc_receipt_images';

    protected $fillable = [
        'receipt_id',
        'page_number',
        'path',
        'original_path',
        'storage_root',
        'mime_type',
        'file_size',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(M_SjHrcReceipt::class, 'receipt_id');
    }

    public function resolveFullPath(): string
    {
        $relative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->path), DIRECTORY_SEPARATOR);

        if (empty($this->storage_root)) {
            return Storage::disk('local')->path($this->path);
        }

        return rtrim($this->storage_root, '/\\').DIRECTORY_SEPARATOR.$relative;
    }

    public function fileExists(): bool
    {
        if (empty($this->storage_root)) {
            return Storage::disk('local')->exists($this->path);
        }

        return is_file($this->resolveFullPath());
    }

    public function getFileContents(): ?string
    {
        if (empty($this->storage_root)) {
            return Storage::disk('local')->exists($this->path)
                ? Storage::disk('local')->get($this->path)
                : null;
        }

        $fullPath = $this->resolveFullPath();

        return is_file($fullPath) ? (file_get_contents($fullPath) ?: null) : null;
    }

    public function deleteStoredFile(): void
    {
        if (empty($this->storage_root)) {
            Storage::disk('local')->delete($this->path);

            return;
        }

        $fullPath = $this->resolveFullPath();
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
