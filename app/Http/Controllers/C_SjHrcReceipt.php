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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class C_SjHrcReceipt extends Controller
{
    public function index(IndexSjHrcReceiptRequest $request): View
    {
        $filters = $request->validated();
        $query = M_SjHrcReceipt::with(['supplier', 'creator', 'items', 'images']);
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->where(function ($receiptQuery) use ($search): void {
                $receiptQuery
                    ->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($supplierQuery) => $supplierQuery
                        ->where('company_name', 'like', "%{$search}%"));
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
        $items = [[
            'id' => null,
            'batch' => '',
            'size_a' => '',
            'size_b' => '',
            'weight' => '',
        ]];

        return view($this->viewName('V_form'), [
            'receipt' => null,
            'items' => $items,
            'suppliers' => $suppliers,
            'formAction' => route('sj-hrc.store'),
            'formMethod' => 'POST',
        ]);
    }

    public function store(StoreSjHrcReceiptRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $supplierId = (int) $data['supplier_id'];
        $storedPaths = [];

        try {
            $receipt = DB::transaction(function () use ($data, $request, $supplierId, &$storedPaths): M_SjHrcReceipt {
                $receipt = M_SjHrcReceipt::create([
                    'supplier_id' => $supplierId,
                    'created_by' => $request->user()->id,
                    'document_number' => $data['document_number'],
                    'arrival_date' => $data['arrival_date'],
                ]);

                $this->syncItems($receipt, $data['items']);
                $this->storeImages($receipt, $request->file('images', []), $storedPaths);

                return $receipt;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        M_ActivityLog::record(
            'create_sj_hrc_receipt',
            "Menambahkan surat jalan {$receipt->document_number}"
        );

        return redirect()->route('sj-hrc.show', $receipt)
            ->with('success', 'Penerimaan surat jalan berhasil disimpan.');
    }

    public function show(M_SjHrcReceipt $receipt): View
    {
        $receipt->load(['supplier', 'creator', 'items', 'images']);

        return view($this->viewName('V_show'), compact('receipt'));
    }

    public function edit(M_SjHrcReceipt $receipt): View
    {
        $receipt->load(['items', 'images']);
        $items = $receipt->items->map(fn ($item) => [
            'id' => $item->id,
            'batch' => $item->batch,
            'size_a' => $item->size_a,
            'size_b' => $item->size_b,
            'weight' => $item->weight,
        ])->all();

        return view($this->viewName('V_form'), [
            'receipt' => $receipt,
            'items' => $items,
            'suppliers' => $this->supplierOptions(),
            'formAction' => route('sj-hrc.update', $receipt),
            'formMethod' => 'PUT',
        ]);
    }

    public function update(UpdateSjHrcReceiptRequest $request, M_SjHrcReceipt $receipt): RedirectResponse
    {
        $data = $request->validated();
        $supplierId = (int) $data['supplier_id'];
        $storedPaths = [];

        try {
            DB::transaction(function () use ($data, $request, $receipt, $supplierId, &$storedPaths): void {
                $receipt->update([
                    'supplier_id' => $supplierId,
                    'document_number' => $data['document_number'],
                    'arrival_date' => $data['arrival_date'],
                ]);

                $this->syncItems($receipt, $data['items']);
                $this->storeImages($receipt, $request->file('images', []), $storedPaths);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        M_ActivityLog::record(
            'update_sj_hrc_receipt',
            "Memperbarui surat jalan {$receipt->document_number}"
        );

        return redirect()->route('sj-hrc.show', $receipt)
            ->with('success', 'Penerimaan surat jalan berhasil diperbarui.');
    }

    public function destroy(M_SjHrcReceipt $receipt): RedirectResponse
    {
        $receipt->delete();

        M_ActivityLog::record(
            'delete_sj_hrc_receipt',
            "Mengarsipkan surat jalan {$receipt->document_number}"
        );

        return redirect()->route('sj-hrc.index')
            ->with('success', 'Penerimaan surat jalan berhasil dihapus.');
    }

    public function image(M_SjHrcReceiptImage $image)
    {
        $receipt = $image->receipt;

        abort_if($receipt === null, 404);
        abort_unless(Storage::disk('local')->exists($image->path), 404);

        return Storage::disk('local')->response(
            $image->path,
            basename($image->path),
            [
                'Content-Type' => $image->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function supplierOptions()
    {
        return M_Supplier::orderBy('company_name')->get();
    }

    private function syncItems(M_SjHrcReceipt $receipt, array $items): void
    {
        $existingItems = $receipt->items()->get()->keyBy('id');
        $retainedIds = [];

        foreach (array_values($items) as $index => $item) {
            $payload = [
                'line_number' => $index + 1,
                'batch' => $item['batch'],
                'size_a' => $item['size_a'],
                'size_b' => $item['size_b'],
                'weight' => $item['weight'],
            ];
            $itemId = isset($item['id']) ? (int) $item['id'] : null;

            if ($itemId !== null && $existingItems->has($itemId)) {
                $existingItems->get($itemId)->update($payload);
                $retainedIds[] = $itemId;

                continue;
            }

            $receipt->items()->create($payload);
        }

        $existingItems
            ->reject(fn ($item) => in_array($item->id, $retainedIds, true))
            ->each(fn ($item) => $item->delete());
    }

    private function storeImages(M_SjHrcReceipt $receipt, array $images, array &$storedPaths): void
    {
        $nextPageNumber = (int) $receipt->images()->max('page_number');

        foreach ($images as $image) {
            $path = $image->store("sj-hrc/{$receipt->id}", 'local');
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
        $folder = auth()->user()->hasRoleType(M_Role::TYPE_MITRAKERJA) ? 'mitrakerja' : 'admin';

        return "{$folder}.sj-hrc.{$view}";
    }
}
