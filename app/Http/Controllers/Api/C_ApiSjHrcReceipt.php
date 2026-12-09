<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\M_ActivityLog;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class C_ApiSjHrcReceipt extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = M_SjHrcReceipt::with(['supplier:id,company_name', 'creator:id,name'])
            ->withCount(['items', 'images'])
            ->latest('arrival_date')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('arrival_date', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('arrival_date', '<=', $dateTo);
        }

        $receipts = $query->paginate(20)->through(static fn (M_SjHrcReceipt $r): array => [
            'id' => $r->id,
            'document_number' => $r->document_number,
            'arrival_date' => $r->arrival_date?->format('Y-m-d'),
            'supplier_id' => $r->supplier_id,
            'supplier_name' => $r->supplier?->company_name,
            'creator_name' => $r->creator?->name,
            'items_count' => $r->items_count,
            'images_count' => $r->images_count,
        ]);

        $user = $request->user();
        $payload = $receipts->toArray();
        $payload['actions'] = [
            'create' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'create'),
            'update' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'),
            'delete' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'delete'),
        ];

        return response()->json($payload);
    }

    public function suppliers(): JsonResponse
    {
        $suppliers = M_Supplier::query()
            ->orderBy('company_name')
            ->get(['id', 'company_name as name']);

        return response()->json(['suppliers' => $suppliers]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'create'), 403, 'Anda tidak memiliki izin menambah data.');

        $data = $request->validate([
            'document_number' => ['required', 'string', 'max:100'],
            'arrival_date' => ['required', 'date'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch' => ['required', 'string', 'max:100'],
            'items.*.size_a' => ['required', 'string', 'max:50'],
            'items.*.size_b' => ['required', 'string', 'max:50'],
            'items.*.weight' => ['required', 'string', 'max:50'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);

        $storedPaths = [];

        try {
            $receipt = DB::transaction(function () use ($data, $request, &$storedPaths): M_SjHrcReceipt {
                $receipt = M_SjHrcReceipt::create([
                    'document_number' => $data['document_number'],
                    'arrival_date' => $data['arrival_date'],
                    'supplier_id' => $data['supplier_id'],
                    'created_by' => $request->user()->id,
                ]);

                $lineNumber = 1;
                foreach ($data['items'] as $item) {
                    $receipt->items()->create([
                        'line_number' => $lineNumber++,
                        'batch' => $item['batch'],
                        'size_a' => $item['size_a'],
                        'size_b' => $item['size_b'],
                        'weight' => $item['weight'],
                    ]);
                }

                $nextPage = 1;
                foreach ($request->file('images', []) as $image) {
                    $path = $image->store("sj-hrc/{$receipt->id}", 'local');
                    $storedPaths[] = $path;

                    $receipt->images()->create([
                        'page_number' => $nextPage++,
                        'path' => $path,
                        'mime_type' => $image->getMimeType() ?: 'image/jpeg',
                        'file_size' => $image->getSize() ?? 0,
                    ]);
                }

                return $receipt;
            });
        } catch (\Throwable $e) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }
            throw $e;
        }

        M_ActivityLog::record(
            'api_create_sj_hrc_receipt',
            "Membuat surat jalan {$receipt->document_number} via mobile",
            $request->user()->id
        );

        return response()->json([
            'message' => 'Surat jalan berhasil disimpan.',
            'id' => $receipt->id,
        ], 201);
    }

    public function show(M_SjHrcReceipt $receipt): JsonResponse
    {
        $receipt->load(['supplier:id,company_name', 'creator:id,name', 'items', 'images']);

        return response()->json([
            'receipt' => [
                'id' => $receipt->id,
                'document_number' => $receipt->document_number,
                'arrival_date' => $receipt->arrival_date?->format('Y-m-d'),
                'supplier_id' => $receipt->supplier_id,
                'supplier_name' => $receipt->supplier?->company_name,
                'creator_name' => $receipt->creator?->name,
                'items' => $receipt->items,
                'images' => $receipt->images->map(static fn (M_SjHrcReceiptImage $img): array => [
                    'id' => $img->id,
                    'page_number' => $img->page_number,
                    'mime_type' => $img->mime_type,
                    'file_size' => $img->file_size,
                    'url' => url("/api/v1/sj-hrc/images/{$img->id}"),
                ]),
            ],
        ]);
    }

    public function update(Request $request, M_SjHrcReceipt $receipt): JsonResponse
    {
        abort_unless($request->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'), 403, 'Anda tidak memiliki izin mengubah data.');

        $data = $request->validate([
            'document_number' => ['required', 'string', 'max:100'],
            'arrival_date' => ['required', 'date'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch' => ['required', 'string', 'max:100'],
            'items.*.size_a' => ['required', 'string', 'max:50'],
            'items.*.size_b' => ['required', 'string', 'max:50'],
            'items.*.weight' => ['required', 'numeric', 'min:0'],
            'delete_image_ids' => ['nullable', 'array'],
            'delete_image_ids.*' => ['integer'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'image', 'max:5120'],
        ]);

        DB::transaction(function () use ($receipt, $data, $request): void {
            $receipt->update([
                'document_number' => $data['document_number'],
                'arrival_date' => $data['arrival_date'],
                'supplier_id' => $data['supplier_id'],
            ]);

            $receipt->items()->delete();
            foreach ($data['items'] as $idx => $item) {
                $receipt->items()->create([
                    'line_number' => $idx + 1,
                    'batch' => $item['batch'],
                    'size_a' => $item['size_a'],
                    'size_b' => $item['size_b'],
                    'weight' => $item['weight'],
                ]);
            }

            if (! empty($data['delete_image_ids'])) {
                $toDelete = $receipt->images()->whereIn('id', $data['delete_image_ids'])->get();
                foreach ($toDelete as $img) {
                    $img->deleteStoredFile();
                    $img->delete();
                }
            }

            if ($request->hasFile('images')) {
                $nextOrder = ((int) $receipt->images()->max('sort_order')) + 1;
                foreach ($request->file('images') as $file) {
                    $stored = M_SjHrcReceiptImage::storeUploadedFile($file, $receipt);
                    $receipt->images()->create([
                        'path' => $stored['path'],
                        'mime_type' => $stored['mime_type'],
                        'size_bytes' => $stored['size_bytes'],
                        'sort_order' => $nextOrder++,
                    ]);
                }
            }
        });

        M_ActivityLog::record('sj_hrc_updated', "Update SJ-HRC {$receipt->document_number} (mobile)", $request->user()->id);

        return response()->json([
            'message' => 'Surat jalan berhasil diperbarui.',
            'id' => $receipt->id,
        ]);
    }

    public function destroy(Request $request, M_SjHrcReceipt $receipt): JsonResponse
    {
        abort_unless($request->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'delete'), 403, 'Anda tidak memiliki izin menghapus data.');
        $docNum = $receipt->document_number;
        $receipt->delete();

        M_ActivityLog::record(
            'api_delete_sj_hrc_receipt',
            "Menghapus surat jalan {$docNum} via mobile",
            $request->user()->id
        );

        return response()->json(['message' => 'Surat jalan berhasil dihapus.']);
    }

    public function imageChunk(Request $request, M_SjHrcReceiptImage $image): JsonResponse
    {
        abort_if($image->receipt === null, 404);
        $contents = $image->getFileContents();
        abort_if($contents === null, 404);

        $totalSize = strlen($contents);
        $offset = max(0, (int) $request->query('offset', 0));
        $length = min(40960, max(1024, (int) $request->query('length', 40960)));
        $slice = substr($contents, $offset, $length);

        return response()->json([
            'total_size' => $totalSize,
            'offset' => $offset,
            'length' => strlen($slice),
            'data_base64' => base64_encode($slice),
        ]);
    }

    public function image(M_SjHrcReceiptImage $image)
    {
        abort_if($image->receipt === null, 404);
        $contents = $image->getFileContents();
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => $image->mime_type,
            'Content-Length' => (string) strlen($contents),
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
