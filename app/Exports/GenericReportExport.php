<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class GenericReportExport implements FromArray, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithTitle
{
    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly string $subtitle,
        private readonly array $headings,
        private readonly array $rows,
        private readonly string $headerHex = '#1E293B',
    ) {}

    public function startCell(): string
    {
        return 'A4';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $colCount = max(1, count($this->headings));
                $lastCol = Coordinate::stringFromColumnIndex($colCount);
                $headerRow = 4;
                $lastRow = $headerRow + count($this->rows);
                $headerRgb = ltrim($this->headerHex, '#');

                // Title & Subtitle Banner
                $sheet->setCellValue('A1', $this->sheetTitle);
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                $sheet->setCellValue('A2', "{$this->subtitle} - Generated ".now()->format('F d, Y h:i A'));
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['size' => 9, 'color' => ['rgb' => '475569']],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(16);
                $sheet->getRowDimension(3)->setRowHeight(8);

                // Header Row Styling (Industry-Standard Corporate Slate)
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $headerRgb],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension($headerRow)->setRowHeight(22);

                // Freeze header & enable AutoFilter
                $sheet->freezePane('A5');
                $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastRow}");

                // Data Rows: Borders, Zebra Striping & Numeric Alignment
                if (count($this->rows) > 0) {
                    $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'E4E4E7'],
                            ],
                        ],
                    ]);

                    for ($r = $headerRow + 1; $r <= $lastRow; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(18);
                        if ($r % 2 === 0) {
                            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => 'FAFAFA'],
                                ],
                            ]);
                        }
                    }

                    foreach ($this->rows[0] as $colIndex => $sampleValue) {
                        if (is_numeric($sampleValue)) {
                            $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                            $sheet->getStyle("{$colLetter}5:{$colLetter}{$lastRow}")
                                ->getAlignment()
                                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                        }
                    }
                }

                // Print setup (Landscape, Fit to 1 page wide)
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);
            },
        ];
    }
}
