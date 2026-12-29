<?php

namespace App\Exports;

use App\Support\CsvExport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** One sheet per report table (FacilitatorReportService::sections()). */
class FacilitatorReportExport implements WithMultipleSheets
{
    public function __construct(private array $sections) {}

    public function sheets(): array
    {
        return array_map(fn ($s) => new class($s) implements FromArray, ShouldAutoSize, WithStrictNullComparison, WithStyles, WithTitle
        {
            public function __construct(private array $s) {}

            public function array(): array
            {
                return [$this->s['header'], ...array_map(fn ($r) => array_map([CsvExport::class, 'cell'], $r), $this->s['rows'])];
            }

            public function title(): string
            {
                return $this->s['title'];
            }

            public function styles(Worksheet $sheet): array
            {
                $sheet->freezePane('A2');

                return [1 => ['font' => ['bold' => true]]];
            }
        }, $this->sections);
    }
}
