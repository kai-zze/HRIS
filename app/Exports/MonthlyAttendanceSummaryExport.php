<?php

namespace App\Exports;

use App\Models\DailyTimeRecord;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyAttendanceSummaryExport implements FromQuery, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    protected ?int $entityId;

    protected int $year;

    protected int $month;

    public function __construct(?int $entityId = null, ?int $year = null, ?int $month = null)
    {
        $this->entityId = $entityId;
        $this->year = $year ?? (int) date('Y');
        $this->month = $month ?? (int) date('m');
    }

    public function query()
    {
        $start = Carbon::create($this->year, $this->month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = DailyTimeRecord::with(['employee.entity', 'employee.department'])
            ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()]);

        if ($this->entityId) {
            $query->where('entity_id', $this->entityId);
        }

        return $query->orderBy('record_date');
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Employee ID',
            'Employee Name',
            'Entity',
            'Department',
            'Time In',
            'Time Out',
            'Status',
            'Late (mins)',
            'Undertime (mins)',
            'Regular Hours',
            'Overtime Hours',
            'Source',
        ];
    }

    public function map($dtr): array
    {
        return [
            $dtr->record_date?->format('F d, Y'),
            $dtr->employee?->employee_number,
            $dtr->employee?->full_name,
            $dtr->employee?->entity?->short_name,
            $dtr->employee?->department?->name ?? '—',
            $dtr->time_in,
            $dtr->time_out,
            $dtr->status?->getLabel() ?? ucfirst($dtr->status?->value ?? ''),
            $dtr->late_minutes,
            $dtr->undertime_minutes,
            $dtr->regular_hours,
            $dtr->overtime_hours,
            strtoupper($dtr->source),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '3B3B3D'],
                ],
            ],
        ];
    }
}
