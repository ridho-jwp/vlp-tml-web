<?php

namespace App\Exports;

use App\Models\M_Supplier;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class SjHrcReceiptXlsx
{
    public function create(Builder $items, array $filters): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan SJ-HRC');
        $spreadsheet->getProperties()
            ->setCreator('VLP-TML')
            ->setTitle('Laporan Penerimaan SJ-HRC');

        $supplierName = isset($filters['supplier_id'])
            ? M_Supplier::find($filters['supplier_id'])?->company_name ?? 'Supplier tidak ditemukan'
            : 'Semua supplier';
        $period = $this->periodLabel($filters);

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'LAPORAN PENERIMAAN SJ-HRC');
        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', "Periode: {$period}  |  Supplier: {$supplierName}");
        if (filled($filters['search'] ?? null)) {
            $sheet->mergeCells('A3:H3');
            $sheet->setCellValue('A3', 'Pencarian: '.$filters['search']);
        }

        $headers = [
            'No.',
            'Tanggal Kedatangan',
            'No. Surat Jalan',
            'Supplier',
            'Batch',
            'Ukuran',
            'Weight',
            'Diinput Oleh',
        ];
        $sheet->fromArray($headers, null, 'A5');

        $row = 6;
        $items
            ->with(['receipt.supplier', 'receipt.creator'])
            ->chunkById(500, function ($batchItems) use ($sheet, &$row): void {
                foreach ($batchItems as $item) {
                    $receipt = $item->receipt;
                    if ($receipt === null) {
                        continue;
                    }

                    $sheet->setCellValue("A{$row}", $row - 5);
                    $sheet->setCellValue(
                        "B{$row}",
                        Date::PHPToExcel(new DateTimeImmutable($receipt->arrival_date->format('Y-m-d')))
                    );
                    $sheet->getCell("C{$row}")->setValueExplicit($receipt->document_number, DataType::TYPE_STRING);
                    $sheet->getCell("D{$row}")->setValueExplicit(
                        $receipt->supplier?->company_name ?? '—',
                        DataType::TYPE_STRING
                    );
                    $sheet->getCell("E{$row}")->setValueExplicit($item->batch, DataType::TYPE_STRING);
                    $sheet->getCell("F{$row}")->setValueExplicit(
                        "{$item->size_a} × {$item->size_b}",
                        DataType::TYPE_STRING
                    );
                    $sheet->getCell("G{$row}")->setValueExplicit($item->weight, DataType::TYPE_STRING);
                    $sheet->getCell("H{$row}")->setValueExplicit(
                        $receipt->creator?->name ?? '—',
                        DataType::TYPE_STRING
                    );

                    if (($row - 6) % 2 === 1) {
                        $sheet->getStyle("A{$row}:H{$row}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF4F7FA');
                    }

                    $row++;
                }
            });

        $lastRow = max(5, $row - 1);
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF243B53']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A2:H3')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['argb' => 'FF334E68']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A5:H5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF486581']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle("A5:H{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFD9E2EC'],
                ],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B6:B{$lastRow}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("B6:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ([
            'A' => 7,
            'B' => 20,
            'C' => 24,
            'D' => 28,
            'E' => 22,
            'F' => 22,
            'G' => 14,
            'H' => 24,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(5)->setRowHeight(32);
        $sheet->freezePane('A6');
        $sheet->setAutoFilter("A5:H{$lastRow}");
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);

        return $spreadsheet;
    }

    private function periodLabel(array $filters): string
    {
        $from = $filters['arrival_from'] ?? null;
        $to = $filters['arrival_to'] ?? null;

        if ($from === null && $to === null) {
            return 'Semua tanggal';
        }

        return ($from ? date('d/m/Y', strtotime($from)) : 'Awal')
            .' s.d. '
            .($to ? date('d/m/Y', strtotime($to)) : 'Sekarang');
    }
}
