<?php

namespace App\Http\Controllers;

use App\Exports\SjHrcReceiptXlsx;
use App\Http\Requests\IndexSjHrcReportRequest;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use App\Models\M_User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class C_SjHrcReport extends Controller
{
    public function index(IndexSjHrcReportRequest $request): View
    {
        $filters = $request->validated();
        $suppliers = M_Supplier::orderBy('company_name')->get();
        $receipts = $this->filteredReceiptQuery($filters)
            ->with(['supplier', 'creator', 'images'])
            ->latest('arrival_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view($this->viewName('V_report'), compact('filters', 'receipts', 'suppliers'));
    }

    public function show(M_SjHrcReceipt $receipt): View
    {
        $this->authorizeVendorReceipt($receipt);
        $receipt->load(['supplier', 'creator', 'images']);

        return view($this->viewName('V_report_show'), compact('receipt'));
    }

    public function image(M_SjHrcReceipt $receipt, M_SjHrcReceiptImage $image)
    {
        $this->authorizeVendorReceipt($receipt);
        abort_unless($image->receipt_id === $receipt->id, 404);
        abort_unless($image->fileExists(), 404);

        return response()->file($image->resolveFullPath(), [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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

    public function exportPdf(IndexSjHrcReportRequest $request)
    {
        $filters = $request->validated();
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

            return back()->withErrors(['export' => 'Tidak ada surat jalan dengan halaman scan pada filter yang dipilih.']);
        }

        $zipName = 'SJ-HRC_PDF_' . now()->format('Ymd_His') . '.zip';

        return response()->download($tmpZip, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function sanitizePdfFilename(M_SjHrcReceipt $receipt): string
    {
        $fileNumber = preg_replace('/[^A-Za-z0-9._-]+/', '-', $receipt->document_number ?? '');

        return trim((string) $fileNumber, '-_.') ?: (string) $receipt->id;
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

    public function export(IndexSjHrcReportRequest $request, SjHrcReceiptXlsx $export)
    {
        $filters = $request->validated();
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

    private function filteredReceiptQuery(array $filters): Builder
    {
        $query = M_SjHrcReceipt::query();
        $this->applyHeaderFilters($query, $filters);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $this->applyReceiptSearch($searchQuery, $search);
            });
        }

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
