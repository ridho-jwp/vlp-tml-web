<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use App\Models\M_User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class C_ApiSjHrcReceipt extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = M_SjHrcReceipt::with(['supplier:id,company_name', 'creator:id,name'])
            ->withCount('images')
            ->latest('arrival_date')
            ->latest('id');
        $this->scopeToVendorReceipts($query, $request->user());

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
            'images_count' => $r->images_count,
            'created_at' => $r->created_at?->toIso8601String(),
        ]);

        $user = $request->user();
        $payload = $receipts->toArray();
        $payload['actions'] = $this->receiptActions($user);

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

        $documentNumber = trim((string) $request->input('document_number', ''));
        $request->merge(['document_number' => $documentNumber === '' ? null : $documentNumber]);
        $data = $request->validate([
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $request->input('supplier_id'))),
            ],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'images' => ['required', 'array', 'min:1', 'max:1'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ]);

        $storedPaths = [];

        try {
            $receipt = DB::transaction(function () use ($data, $request, &$storedPaths): M_SjHrcReceipt {
                $receipt = M_SjHrcReceipt::create([
                    'document_number' => $data['document_number'],
                    'arrival_date' => now(config('app.business_timezone'))->toDateString(),
                    'supplier_id' => $data['supplier_id'],
                    'created_by' => $request->user()->id,
                ]);

                $nextPage = 1;
                foreach ($request->file('images', []) as $image) {
                    $ext = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'jpg');
                    $filename = sprintf(
                        'sj_%d_%s_%s.%s',
                        $receipt->id,
                        now(config('app.business_timezone'))->format('Ymd_His'),
                        Str::lower(Str::random(6)),
                        $ext
                    );
                    $path = $image->storeAs('sj-hrc', $filename, 'local');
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
            'Membuat surat jalan '.($receipt->document_number ?: '(tanpa nomor)').' via mobile',
            $request->user()->id
        );

        return response()->json([
            'message' => 'Surat jalan berhasil disimpan.',
            'id' => $receipt->id,
            'document_number' => $receipt->document_number,
            'arrival_date' => $receipt->arrival_date?->format('Y-m-d'),
            'created_at' => $receipt->created_at?->toIso8601String(),
        ], 201);
    }

    public function show(Request $request, M_SjHrcReceipt $receipt): JsonResponse
    {
        $this->authorizeVendorReceipt($request->user(), $receipt);
        $receipt->load(['supplier:id,company_name', 'creator:id,name', 'images']);

        return response()->json([
            'receipt' => [
                'id' => $receipt->id,
                'document_number' => $receipt->document_number,
                'arrival_date' => $receipt->arrival_date?->format('Y-m-d'),
                'supplier_id' => $receipt->supplier_id,
                'supplier_name' => $receipt->supplier?->company_name,
                'creator_name' => $receipt->creator?->name,
                'created_at' => $receipt->created_at?->toIso8601String(),
                'images' => $receipt->images->map(static fn (M_SjHrcReceiptImage $img): array => [
                    'id' => $img->id,
                    'page_number' => $img->page_number,
                    'mime_type' => $img->mime_type,
                    'file_size' => $img->file_size,
                    'url' => url("/api/v1/sj-hrc/images/{$img->id}"),
                ]),
            ],
            'actions' => $this->receiptActions($request->user()),
        ]);
    }

    public function update(Request $request, M_SjHrcReceipt $receipt): JsonResponse
    {
        abort_unless($request->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'), 403, 'Anda tidak memiliki izin mengubah data.');
        $this->authorizeVendorReceipt($request->user(), $receipt);

        $documentNumber = trim((string) $request->input('document_number', ''));
        $request->merge(['document_number' => $documentNumber === '' ? null : $documentNumber]);
        $data = $request->validate([
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('sj_hrc_receipts', 'document_number')
                    ->where(fn ($query) => $query->where('supplier_id', $request->input('supplier_id')))
                    ->ignore($receipt->id),
            ],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'delete_image_ids' => ['nullable', 'array'],
            'delete_image_ids.*' => ['integer'],
            'images' => ['nullable', 'array', 'max:1'],
            'images.*' => ['file', 'image', 'max:5120'],
        ]);

        DB::transaction(function () use ($receipt, $data, $request): void {
            $receipt->update([
                'document_number' => $data['document_number'],
                'supplier_id' => $data['supplier_id'],
            ]);

            if (! empty($data['delete_image_ids'])) {
                $toDelete = $receipt->images()->whereIn('id', $data['delete_image_ids'])->get();
                foreach ($toDelete as $img) {
                    $img->deleteStoredFile();
                    $img->delete();
                }
            }

            if ($request->hasFile('images')) {
                foreach ($receipt->images as $existingImg) {
                    $existingImg->deleteStoredFile();
                    $existingImg->delete();
                }

                $nextPage = 1;
                foreach ($request->file('images') as $image) {
                    $ext = strtolower($image->getClientOriginalExtension() ?: $image->extension() ?: 'jpg');
                    $filename = sprintf(
                        'sj_%d_%s_%s.%s',
                        $receipt->id,
                        now(config('app.business_timezone'))->format('Ymd_His'),
                        Str::lower(Str::random(6)),
                        $ext
                    );
                    $path = $image->storeAs('sj-hrc', $filename, 'local');
                    $receipt->images()->create([
                        'page_number' => $nextPage++,
                        'path' => $path,
                        'mime_type' => $image->getMimeType() ?: 'image/jpeg',
                        'file_size' => $image->getSize() ?? 0,
                    ]);
                }
            }
        });

        M_ActivityLog::record(
            'sj_hrc_updated',
            'Update SJ-HRC '.($receipt->document_number ?: '(tanpa nomor)').' (mobile)',
            $request->user()->id
        );

        return response()->json([
            'message' => 'Surat jalan berhasil diperbarui.',
            'id' => $receipt->id,
        ]);
    }

    public function destroy(Request $request, M_SjHrcReceipt $receipt): JsonResponse
    {
        abort_unless($request->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'delete'), 403, 'Anda tidak memiliki izin menghapus data.');
        $this->authorizeVendorReceipt($request->user(), $receipt);
        $docNum = $receipt->document_number ?: '(tanpa nomor)';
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
        $this->authorizeVendorReceipt($request->user(), $image->receipt);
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

    public function image(Request $request, M_SjHrcReceiptImage $image)
    {
        abort_if($image->receipt === null, 404);
        $this->authorizeVendorReceipt($request->user(), $image->receipt);
        $path = $image->resolveFullPath();
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function scopeToVendorReceipts(Builder $query, M_User $user): void
    {
        if ($user->hasRoleType(M_Role::TYPE_VENDOR)) {
            $query->where('created_by', $user->getKey());
        }
    }

    private function authorizeVendorReceipt(M_User $user, M_SjHrcReceipt $receipt): void
    {
        abort_unless(
            ! $user->hasRoleType(M_Role::TYPE_VENDOR) || (int) $receipt->created_by === (int) $user->getKey(),
            404
        );
    }

    private function receiptActions(M_User $user): array
    {
        return [
            'create' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'create'),
            'update' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'),
            'delete' => $user->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'delete'),
        ];
    }
}
