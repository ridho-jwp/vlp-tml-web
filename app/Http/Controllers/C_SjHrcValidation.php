<?php

namespace App\Http\Controllers;

use App\Exports\SjHrcReceiptXlsx;
use App\Http\Requests\IndexSjHrcReportRequest;
use App\Http\Requests\UpdateSjHrcValidationRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_Supplier;
use App\Models\M_User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class C_SjHrcValidation extends Controller
{
    public function index(IndexSjHrcReportRequest $request): View
    {
        $filters = $this->filtersWithValidationStatus($request);
        $suppliers = M_Supplier::orderBy('company_name')->get();
        $receipts = $this->filteredReceiptQuery($filters)
            ->with(['supplier', 'creator', 'validator', 'images'])
            ->latest('arrival_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view($this->viewName('V_validation'), compact('filters', 'receipts', 'suppliers'));
    }

    public function update(UpdateSjHrcValidationRequest $request, M_SjHrcReceipt $receipt): RedirectResponse
    {
        $this->authorizeVendorReceipt($receipt);
        $data = $request->validated();
        $validateNow = $request->boolean('validate_now');

        $attributes = [
            'document_number' => $data['document_number'] ?? null,
        ];

        if ($validateNow) {
            $attributes['is_validated'] = true;
            $attributes['validated_at'] = now();
            $attributes['validated_by'] = auth()->id();
        }

        $receipt->update($attributes);

        $hasAnnotation = false;
        if ($request->filled('annotated_image')) {
            $hasAnnotation = $this->saveAnnotatedImage($receipt, (string) $request->input('annotated_image'));
        }

        M_ActivityLog::record(
            $validateNow ? 'validate_sj_hrc_receipt' : 'update_sj_hrc_validation_number',
            ($validateNow ? 'Menyimpan & memvalidasi' : 'Memperbarui')
                .' nomor surat jalan menjadi '
                .($receipt->document_number ?: '(tanpa nomor)')
                .($hasAnnotation ? ' (termasuk anotasi foto)' : '')
        );

        return back()->with(
            'success',
            $validateNow ? 'Nomor surat jalan berhasil disimpan dan divalidasi.' : 'Nomor surat jalan berhasil diperbarui.'
        );
    }

    private function saveAnnotatedImage(M_SjHrcReceipt $receipt, string $dataUrl): bool
    {
        if (! preg_match('/^data:image\/(jpeg|png);base64,(.+)$/s', $dataUrl, $matches)) {
            return false;
        }

        $ext = $matches[1] === 'png' ? 'png' : 'jpg';
        $mimeType = $ext === 'png' ? 'image/png' : 'image/jpeg';
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) > 15 * 1024 * 1024) {
            return false;
        }

        $filename = sprintf(
            'sj_%d_%s_%s.%s',
            $receipt->id,
            now(config('app.business_timezone'))->format('Ymd_His'),
            Str::lower(Str::random(6)),
            $ext
        );
        $newPath = "sj-hrc/{$filename}";

        $existingImage = $receipt->images()->first();
        $storageRoot = $existingImage?->storage_root;

        if (! $this->writeFileInRoot($storageRoot, $newPath, $binary)) {
            return false;
        }

        if ($existingImage !== null) {
            if (empty($existingImage->original_path)) {
                $backupPath = 'sj-hrc/backup/'.basename($existingImage->path);
                if ($this->moveFileInRoot($storageRoot, $existingImage->path, $backupPath)) {
                    $originalPath = $backupPath;
                } else {
                    $originalPath = $existingImage->path;
                }
            } else {
                $existingImage->deleteStoredFile();
                $originalPath = $existingImage->original_path;
            }

            $existingImage->update([
                'path' => $newPath,
                'original_path' => $originalPath,
                'storage_root' => $storageRoot,
                'mime_type' => $mimeType,
                'file_size' => strlen($binary),
            ]);
        } else {
            $receipt->images()->create([
                'page_number' => 1,
                'path' => $newPath,
                'mime_type' => $mimeType,
                'file_size' => strlen($binary),
            ]);
        }

        return true;
    }

    private function resolvePathInRoot(?string $storageRoot, string $relativePath): string
    {
        if (empty($storageRoot)) {
            return Storage::disk('local')->path($relativePath);
        }

        $relative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);

        return rtrim($storageRoot, '/\\').DIRECTORY_SEPARATOR.$relative;
    }

    private function writeFileInRoot(?string $storageRoot, string $relativePath, string $binary): bool
    {
        if (empty($storageRoot)) {
            return Storage::disk('local')->put($relativePath, $binary);
        }

        $fullPath = $this->resolvePathInRoot($storageRoot, $relativePath);
        $dir = dirname($fullPath);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return false;
        }

        return file_put_contents($fullPath, $binary) !== false;
    }

    private function moveFileInRoot(?string $storageRoot, string $fromRel, string $toRel): bool
    {
        if (empty($storageRoot)) {
            return Storage::disk('local')->exists($fromRel)
                && Storage::disk('local')->move($fromRel, $toRel);
        }

        $fromFull = $this->resolvePathInRoot($storageRoot, $fromRel);
        if (! is_file($fromFull)) {
            return false;
        }

        $toFull = $this->resolvePathInRoot($storageRoot, $toRel);
        $dir = dirname($toFull);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return false;
        }

        return @rename($fromFull, $toFull);
    }

    public function toggleValidation(Request $request, M_SjHrcReceipt $receipt): RedirectResponse
    {
        $this->authorizeVendorReceipt($receipt);

        $newState = ! $receipt->is_validated;
        $receipt->update([
            'is_validated' => $newState,
            'validated_at' => $newState ? now() : null,
            'validated_by' => $newState ? auth()->id() : null,
        ]);

        $hasAnnotation = false;
        $restoredOriginal = false;
        if ($newState && $request->filled('annotated_image')) {
            $hasAnnotation = $this->saveAnnotatedImage($receipt, (string) $request->input('annotated_image'));
        } elseif (! $newState) {
            $existingImage = $receipt->images()->first();
            if ($existingImage !== null && ! empty($existingImage->original_path)) {
                $restoredPath = 'sj-hrc/'.basename($existingImage->original_path);
                $moved = $this->moveFileInRoot($existingImage->storage_root, $existingImage->original_path, $restoredPath);

                if (! $moved && ! empty($existingImage->storage_root) && Storage::disk('local')->exists($existingImage->original_path)) {
                    $localBackup = Storage::disk('local')->get($existingImage->original_path);
                    if ($localBackup !== null && $this->writeFileInRoot($existingImage->storage_root, $restoredPath, $localBackup)) {
                        Storage::disk('local')->delete($existingImage->original_path);
                        $moved = true;
                    }
                }

                if ($moved) {
                    $existingImage->deleteStoredFile();
                    $existingImage->update([
                        'path' => $restoredPath,
                        'original_path' => null,
                    ]);
                    $restoredOriginal = true;
                }
            }
        }

        M_ActivityLog::record(
            $newState ? 'validate_sj_hrc_receipt' : 'unvalidate_sj_hrc_receipt',
            ($newState ? 'Memvalidasi' : 'Membatalkan validasi')
                .' surat jalan '
                .($receipt->document_number ?: "#{$receipt->id}")
                .($hasAnnotation ? ' (termasuk anotasi foto)' : '')
                .($restoredOriginal ? ' (foto dikembalikan ke asli)' : '')
        );

        $message = $newState
            ? 'Surat jalan berhasil divalidasi.'
            : ($restoredOriginal ? 'Validasi surat jalan dibatalkan dan foto dikembalikan ke semula.' : 'Validasi surat jalan dibatalkan.');

        return back()->with('success', $message);
    }

    public function pdf(M_SjHrcReceipt $receipt)
    {
        $this->authorizeVendorReceipt($receipt);
        $receipt->load(['supplier', 'images']);
        abort_if($receipt->images->isEmpty(), 404, 'Surat jalan ini belum memiliki scan.');

        $pdf = $this->renderReceiptPdf($receipt);
        abort_if($pdf === null, 404);

        $fileNumber = $this->sanitizePdfFilename($receipt);

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            "SJ-HRC_{$fileNumber}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function image(M_SjHrcReceipt $receipt)
    {
        $this->authorizeVendorReceipt($receipt);
        $image = $receipt->images()->first();
        abort_if($image === null || ! $image->fileExists(), 404);

        return response()->file($image->resolveFullPath(), [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function photo(M_SjHrcReceipt $receipt)
    {
        $this->authorizeVendorReceipt($receipt);
        $image = $receipt->images()->first();
        abort_if($image === null || ! $image->fileExists(), 404, 'Surat jalan ini belum memiliki foto scan.');

        $ext = strtolower(pathinfo($image->path, PATHINFO_EXTENSION) ?: 'jpg');
        $fileNumber = $this->sanitizePdfFilename($receipt);

        return response()->download($image->resolveFullPath(), "SJ-HRC_{$fileNumber}.{$ext}", [
            'Content-Type' => $image->mime_type,
        ]);
    }

    public function exportPhotos(IndexSjHrcReportRequest $request)
    {
        $filters = $this->filtersWithValidationStatus($request);
        $receipts = $this->filteredReceiptQuery($filters)
            ->with(['images'])
            ->get();

        $tmpZip = tempnam(sys_get_temp_dir(), 'sj_photo_');
        abort_if($tmpZip === false, 500, 'Gagal membuat file sementara.');

        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            abort(500, 'Gagal membuat arsip ZIP.');
        }

        $usedNames = [];
        $addedCount = 0;

        foreach ($receipts as $receipt) {
            $image = $receipt->images->first();
            if ($image === null || ! $image->fileExists()) {
                continue;
            }
            $contents = $image->getFileContents();
            if ($contents === null) {
                continue;
            }

            $ext = strtolower(pathinfo($image->path, PATHINFO_EXTENSION) ?: 'jpg');
            $baseName = $this->sanitizePdfFilename($receipt);
            $fileName = "{$baseName}.{$ext}";
            if (isset($usedNames[$fileName])) {
                $usedNames[$fileName]++;
                $fileName = "{$baseName}_{$usedNames[$fileName]}.{$ext}";
            } else {
                $usedNames[$fileName] = 1;
            }

            $zip->addFromString($fileName, $contents);
            $addedCount++;
        }

        $zip->close();

        if ($addedCount === 0) {
            @unlink($tmpZip);

            return back()->withErrors(['export' => 'Tidak ada surat jalan dengan foto scan pada filter yang dipilih.']);
        }

        $zipName = 'SJ-HRC_FOTO_' . now()->format('Ymd_His') . '.zip';

        return response()->download($tmpZip, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function exportPdf(IndexSjHrcReportRequest $request)
    {
        $filters = $this->filtersWithValidationStatus($request);
        $receipts = $this->filteredReceiptQuery($filters)
            ->with(['supplier', 'images'])
            ->get();

        $tmpZip = tempnam(sys_get_temp_dir(), 'sj_pdf_');
        abort_if($tmpZip === false, 500, 'Gagal membuat file sementara.');

        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            abort(500, 'Gagal membuat arsip ZIP.');
        }

        $usedNames = [];
        $addedCount = 0;

        foreach ($receipts as $receipt) {
            $pdf = $this->renderReceiptPdf($receipt);
            if ($pdf === null) {
                continue;
            }

            $baseName = $this->sanitizePdfFilename($receipt);
            $fileName = "{$baseName}.pdf";
            if (isset($usedNames[$fileName])) {
                $usedNames[$fileName]++;
                $fileName = "{$baseName}_{$usedNames[$fileName]}.pdf";
            } else {
                $usedNames[$fileName] = 1;
            }

            $zip->addFromString($fileName, $pdf);
            $addedCount++;
        }

        $zip->close();

        if ($addedCount === 0) {
            @unlink($tmpZip);

            return back()->withErrors(['export' => 'Tidak ada surat jalan dengan foto scan pada filter yang dipilih.']);
        }

        $zipName = 'SJ-HRC_PDF_' . now()->format('Ymd_His') . '.zip';

        return response()->download($tmpZip, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function export(IndexSjHrcReportRequest $request, SjHrcReceiptXlsx $export)
    {
        $filters = $this->filtersWithValidationStatus($request);
        $receipts = $this->filteredReceiptQuery($filters);

        $spreadsheet = $export->create($receipts, $filters);

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
            },
            'Laporan-SJ-HRC_'.now()->format('Ymd_His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function sanitizePdfFilename(M_SjHrcReceipt $receipt): string
    {
        $docNumber = trim((string) ($receipt->document_number ?? ''));
        if ($docNumber !== '') {
            $sanitized = preg_replace('/[^A-Za-z0-9._-]+/', '-', $docNumber);
            $trimmed = trim((string) $sanitized, '-_.');
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        $timestamp = $receipt->created_at?->timezone(config('app.business_timezone'))
            ?? now(config('app.business_timezone'));

        return $timestamp->format('d-n-y_H-i');
    }

    private function renderReceiptPdf(M_SjHrcReceipt $receipt): ?string
    {
        if ($receipt->images->isEmpty()) {
            return null;
        }

        $pages = [];
        foreach ($receipt->images as $image) {
            if (! $image->fileExists()) {
                return null;
            }
            $contents = $image->getFileContents();
            if ($contents === null) {
                return null;
            }
            $mimeType = $image->mime_type;

            if ($mimeType === 'image/webp') {
                $contents = $this->convertWebpToJpeg($contents);
                $mimeType = 'image/jpeg';
            }

            $pages[] = 'data:'.$mimeType.';base64,'.base64_encode($contents);
        }

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('dpi', 200);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('exports.V_sj_hrc_receipt_pdf', compact('receipt', 'pages'))->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function convertWebpToJpeg(string $contents): string
    {
        $image = imagecreatefromstring($contents);
        if ($image === false) {
            throw new RuntimeException('Scan WebP tidak dapat dikonversi untuk PDF.');
        }

        ob_start();
        $converted = imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        if (! $converted || ! \is_string($jpeg)) {
            throw new RuntimeException('Gagal mengonversi scan WebP untuk PDF.');
        }

        return $jpeg;
    }

    private function filtersWithValidationStatus(IndexSjHrcReportRequest $request): array
    {
        $filters = $request->validated();
        $validationStatus = $request->query('validation_status', '');
        if (in_array($validationStatus, ['validated', 'unvalidated'], true)) {
            $filters['validation_status'] = $validationStatus;
        }

        return $filters;
    }

    private function filteredReceiptQuery(array $filters): Builder
    {
        $query = M_SjHrcReceipt::query();
        $this->applyHeaderFilters($query, $filters);

        if (($filters['validation_status'] ?? '') === 'validated') {
            $query->where('is_validated', true);
        } elseif (($filters['validation_status'] ?? '') === 'unvalidated') {
            $query->where('is_validated', false);
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('document_number', 'like', "%{$search}%")
                    ->orWhere('arrival_date', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn (Builder $supplierQuery) => $supplierQuery
                        ->where('company_name', 'like', "%{$search}%"))
                    ->orWhereHas('creator', fn (Builder $creatorQuery) => $creatorQuery
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    private function applyHeaderFilters(Builder $query, array $filters): void
    {
        $user = auth()->user();
        if ($user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR)) {
            $query->where('created_by', $user->getKey());
        }

        if (isset($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (isset($filters['arrival_from'])) {
            $query->whereDate('arrival_date', '>=', $filters['arrival_from']);
        }

        if (isset($filters['arrival_to'])) {
            $query->whereDate('arrival_date', '<=', $filters['arrival_to']);
        }
    }

    private function viewName(string $view): string
    {
        $user = auth()->user();
        $folder = $user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR)
            ? 'vendor'
            : 'admin';

        return "{$folder}.sj-hrc.{$view}";
    }

    private function authorizeVendorReceipt(M_SjHrcReceipt $receipt): void
    {
        $user = auth()->user();
        abort_unless(
            ! ($user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR))
                || (int) $receipt->created_by === (int) $user->getKey(),
            404
        );
    }
}
