<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSjHrcReceiptRequest;
use App\Http\Requests\StoreSjHrcReceiptRequest;
use App\Http\Requests\UpdateSjHrcReceiptRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class C_SjHrcReceipt extends Controller
{
    public function index(IndexSjHrcReceiptRequest $request): View
    {
        $filters = $request->validated();
        $query = M_SjHrcReceipt::with(['supplier', 'creator', 'images']);
        $this->scopeToVendorReceipts($query);
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->where(function ($receiptQuery) use ($search): void {
                $receiptQuery
                    ->where('document_number', 'like', "%{$search}%")
                    ->orWhere('arrival_date', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($supplierQuery) => $supplierQuery
                        ->where('company_name', 'like', "%{$search}%"))
                    ->orWhereHas('creator', fn ($creatorQuery) => $creatorQuery
                        ->where('name', 'like', "%{$search}%"));
            });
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

        $receipts = $query->latest()->paginate(20)->withQueryString();
        $suppliers = $this->supplierOptions();

        return view($this->viewName('V_index'), compact('receipts', 'suppliers', 'filters'));
    }

    public function create(): View
    {
        $suppliers = $this->supplierOptions();
        return view($this->viewName('V_form'), [
            'receipt' => null,
            'suppliers' => $suppliers,
            'formAction' => route('sj-hrc.store'),
            'formMethod' => 'POST',
        ]);
    }

    public function store(StoreSjHrcReceiptRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $supplierId = (int) $data['supplier_id'];
        $documentNumber = $data['document_number'] ?? null;
        $storedPaths = [];

        try {
            $receipt = DB::transaction(function () use ($data, $request, $supplierId, $documentNumber, &$storedPaths): M_SjHrcReceipt {
                $receipt = M_SjHrcReceipt::create([
                    'supplier_id' => $supplierId,
                    'created_by' => $request->user()->id,
                    'document_number' => $documentNumber,
                    'arrival_date' => now(config('app.business_timezone'))->toDateString(),
                ]);

                $newImages = $request->file('images', []);
                if (! empty($newImages)) {
                    foreach ($receipt->images as $existingImage) {
                        $existingImage->deleteStoredFile();
                        $existingImage->delete();
                    }
                    $this->storeImages($receipt, $newImages, $storedPaths);
                }

                return $receipt;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        M_ActivityLog::record(
            'create_sj_hrc_receipt',
            'Menambahkan surat jalan '.($receipt->document_number ?: '(tanpa nomor)')
        );

        return redirect()->route('sj-hrc.index')
            ->with('success', 'Penerimaan surat jalan berhasil disimpan.');
    }

    public function show(M_SjHrcReceipt $receipt): View
    {
        $this->authorizeVendorReceipt($receipt);
        $receipt->load(['supplier', 'creator', 'images']);

        return view($this->viewName('V_show'), compact('receipt'));
    }

    public function edit(M_SjHrcReceipt $receipt): View
    {
        $this->authorizeVendorReceipt($receipt);
        $receipt->load('images');

        return view($this->viewName('V_form'), [
            'receipt' => $receipt,
            'suppliers' => $this->supplierOptions(),
            'formAction' => route('sj-hrc.update', $receipt),
            'formMethod' => 'PUT',
        ]);
    }

    public function update(UpdateSjHrcReceiptRequest $request, M_SjHrcReceipt $receipt): RedirectResponse
    {
        $data = $request->validated();
        $this->authorizeVendorReceipt($receipt);
        $supplierId = (int) $data['supplier_id'];
        $storedPaths = [];

        try {
            DB::transaction(function () use ($data, $request, $receipt, $supplierId, &$storedPaths): void {
                $receipt->update([
                    'supplier_id' => $supplierId,
                    'document_number' => $data['document_number'] ?? null,
                ]);

                $newImages = $request->file('images', []);
                if (! empty($newImages)) {
                    foreach ($receipt->images as $existingImage) {
                        $existingImage->deleteStoredFile();
                        $existingImage->delete();
                    }
                    $this->storeImages($receipt, $newImages, $storedPaths);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        M_ActivityLog::record(
            'update_sj_hrc_receipt',
            'Memperbarui surat jalan '.($receipt->document_number ?: '(tanpa nomor)')
        );

        return redirect()->route('sj-hrc.index')
            ->with('success', 'Penerimaan surat jalan berhasil diperbarui.');
    }

    public function destroy(M_SjHrcReceipt $receipt): RedirectResponse
    {
        $this->authorizeVendorReceipt($receipt);
        $documentNumber = $receipt->document_number ?: '(tanpa nomor)';
        $receipt->delete();

        M_ActivityLog::record(
            'delete_sj_hrc_receipt',
            "Mengarsipkan surat jalan {$documentNumber}"
        );

        return redirect()->route('sj-hrc.index')
            ->with('success', 'Penerimaan surat jalan berhasil dihapus.');
    }

    public function image(M_SjHrcReceiptImage $image)
    {
        $receipt = $image->receipt;

        abort_if($receipt === null, 404);
        $this->authorizeVendorReceipt($receipt);
        abort_unless($image->fileExists(), 404);

        return response()->file($image->resolveFullPath(), [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function supplierOptions()
    {
        return M_Supplier::orderBy('company_name')->get();
    }

    private function scopeToVendorReceipts(Builder $query): void
    {
        $user = auth()->user();
        if ($user->hasRoleType(M_Role::TYPE_VENDOR)) {
            $query->where('created_by', $user->getKey());
        }
    }

    private function authorizeVendorReceipt(M_SjHrcReceipt $receipt): void
    {
        $user = auth()->user();
        abort_unless(
            ! $user->hasRoleType(M_Role::TYPE_VENDOR) || (int) $receipt->created_by === (int) $user->getKey(),
            404
        );
    }

    private function storeImages(M_SjHrcReceipt $receipt, array $images, array &$storedPaths): void
    {
        $nextPageNumber = (int) $receipt->images()->max('page_number');

        foreach ($images as $image) {
            $ext = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'jpg');
            $filename = sprintf(
                'sj_%d_%s_%s.%s',
                $receipt->id,
                now(config('app.business_timezone'))->format('Ymd_His'),
                Str::lower(Str::random(6)),
                $ext
            );
            $path = $image->storeAs('sj-hrc', $filename, 'local');
            if (! is_string($path)) {
                throw new RuntimeException('Gagal menyimpan hasil scan surat jalan.');
            }

            $storedPaths[] = $path;
            $nextPageNumber++;

            $receipt->images()->create([
                'page_number' => $nextPageNumber,
                'path' => $path,
                'mime_type' => $image->getMimeType() ?: 'application/octet-stream',
                'file_size' => $image->getSize() ?? 0,
            ]);
        }
    }

    private function viewName(string $view): string
    {
        $folder = auth()->user()->hasRoleType(M_Role::TYPE_VENDOR) ? 'vendor' : 'admin';

        return "{$folder}.sj-hrc.{$view}";
    }
}
