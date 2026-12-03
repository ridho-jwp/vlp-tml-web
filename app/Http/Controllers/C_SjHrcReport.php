<?php

namespace App\Http\Controllers;

use App\Exports\SjHrcReceiptXlsx;
use App\Http\Requests\IndexSjHrcReportRequest;
use App\Http\Requests\UpdateSjHrcReportItemRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_SjHrcReceiptItem;
use App\Models\M_Supplier;
use App\Models\M_User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class C_SjHrcReport extends Controller
{
    public function index(IndexSjHrcReportRequest $request): View
    {
        $filters = $request->validated();
        $mode = $filters['mode'] ?? 'batch';
        $suppliers = M_Supplier::orderBy('company_name')->get();

        if ($mode === 'receipt') {
            $receipts = $this->filteredReceiptQuery($filters)
                ->with(['supplier', 'creator', 'images', 'items'])
                ->latest('arrival_date')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();

            return view($this->viewName('V_report'), compact('filters', 'mode', 'receipts', 'suppliers'));
        }

        $items = $this->filteredItemQuery($filters)
            ->with(['receipt.supplier', 'receipt.creator', 'receipt.images'])
            ->orderByDesc('receipt_id')
            ->orderBy('line_number')
            ->paginate(20)
            ->withQueryString();

        return view($this->viewName('V_report'), compact('filters', 'mode', 'items', 'suppliers'));
    }

    public function show(M_SjHrcReceipt $receipt): View
    {
        $receipt->load(['supplier', 'creator', 'items', 'images']);

        return view($this->viewName('V_report_show'), compact('receipt'));
    }

    public function image(M_SjHrcReceipt $receipt, M_SjHrcReceiptImage $image)
    {
        abort_unless($image->receipt_id === $receipt->id, 404);
        abort_unless(Storage::disk('local')->exists($image->path), 404);

        return response(Storage::disk('local')->get($image->path), 200, [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function pdf(M_SjHrcReceipt $receipt)
    {
        $receipt->load(['supplier', 'images']);
        abort_if($receipt->images->isEmpty(), 404, 'Surat jalan ini belum memiliki scan.');

        $pages = $receipt->images->map(function (M_SjHrcReceiptImage $image): string {
            abort_unless(Storage::disk('local')->exists($image->path), 404);
            $contents = Storage::disk('local')->get($image->path);
            $mimeType = $image->mime_type;

            if ($mimeType === 'image/webp') {
                $contents = $this->convertWebpToJpeg($contents);
                $mimeType = 'image/jpeg';
            }

            return 'data:'.$mimeType.';base64,'.base64_encode($contents);
        })->all();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('exports.V_sj_hrc_receipt_pdf', compact('receipt', 'pages'))->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdf = $dompdf->output();
        $fileNumber = preg_replace('/[^A-Za-z0-9._-]+/', '-', $receipt->document_number);
        $fileNumber = trim((string) $fileNumber, '-_.') ?: (string) $receipt->id;

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            "SJ-HRC_{$fileNumber}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function export(IndexSjHrcReportRequest $request, SjHrcReceiptXlsx $export)
    {
        $filters = $request->validated();
        $items = ($filters['mode'] ?? 'batch') === 'receipt'
            ? M_SjHrcReceiptItem::query()->whereIn('receipt_id', $this->filteredReceiptQuery($filters)->select('id'))
            : $this->filteredItemQuery($filters);

        $spreadsheet = $export->create($items, $filters);

        return response()->streamDownload(
            static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
            },
            'Laporan-SJ-HRC_'.now()->format('Ymd_His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function updateItem(UpdateSjHrcReportItemRequest $request, M_SjHrcReceiptItem $item): RedirectResponse
    {
        $receipt = $item->receipt()->firstOrFail();
        $item->update($request->validated());

        M_ActivityLog::record(
            'update_sj_hrc_receipt_item',
            "Memperbarui batch {$item->batch} pada surat jalan {$receipt->document_number}"
        );

        return back()->with('success', 'Rincian batch berhasil diperbarui.');
    }

    public function destroyItem(M_SjHrcReceiptItem $item): RedirectResponse
    {
        $batchName = $item->batch;
        $receiptNumber = $item->receipt()->value('document_number');

        DB::transaction(function () use ($item): void {
            $receipt = M_SjHrcReceipt::query()
                ->whereKey($item->receipt_id)
                ->lockForUpdate()
                ->firstOrFail();
            $activeItems = $receipt->items()->lockForUpdate()->get();

            if ($activeItems->count() <= 1) {
                throw ValidationException::withMessages([
                    'batch' => 'Batch terakhir tidak dapat diarsipkan sendiri. Arsipkan seluruh surat jalan jika diperlukan.',
                ]);
            }

            $activeItem = $activeItems->firstWhere('id', $item->id);
            abort_unless($activeItem !== null, 404);
            $activeItem->delete();
        });

        M_ActivityLog::record(
            'archive_sj_hrc_receipt_item',
            "Mengarsipkan batch {$batchName} pada surat jalan {$receiptNumber}"
        );

        return back()->with('success', 'Batch berhasil diarsipkan.');
    }

    private function filteredReceiptQuery(array $filters): Builder
    {
        $query = M_SjHrcReceipt::query();
        $this->applyHeaderFilters($query, $filters);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $this->applyReceiptSearch($searchQuery, $search);
                $searchQuery->orWhereHas('items', fn (Builder $items) => $items
                    ->where('batch', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    private function filteredItemQuery(array $filters): Builder
    {
        $query = M_SjHrcReceiptItem::query();
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('batch', 'like', "%{$search}%")
                    ->orWhereHas('receipt', function (Builder $receiptQuery) use ($search): void {
                        $this->applyReceiptSearch($receiptQuery, $search);
                    });
            });
        }

        $query->whereHas('receipt', fn (Builder $receiptQuery) => $this->applyHeaderFilters($receiptQuery, $filters));

        return $query;
    }

    private function applyReceiptSearch(Builder $query, string $search): void
    {
        $query
            ->where('document_number', 'like', "%{$search}%")
            ->orWhereHas('supplier', fn (Builder $supplierQuery) => $supplierQuery
                ->where('company_name', 'like', "%{$search}%"));
    }

    private function applyHeaderFilters(Builder $query, array $filters): void
    {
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

    private function convertWebpToJpeg(string $contents): string
    {
        $image = imagecreatefromstring($contents);
        if ($image === false) {
            throw new RuntimeException('Scan WebP tidak dapat dikonversi untuk PDF.');
        }

        ob_start();
        $converted = imagejpeg($image, null, 92);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        if (! $converted || ! \is_string($jpeg)) {
            throw new RuntimeException('Gagal mengonversi scan WebP untuk PDF.');
        }

        return $jpeg;
    }

    private function viewName(string $view): string
    {
        $user = auth()->user();
        $folder = $user instanceof M_User && $user->hasRoleType(M_Role::TYPE_MITRAKERJA)
            ? 'mitrakerja'
            : 'admin';

        return "{$folder}.sj-hrc.{$view}";
    }
}
