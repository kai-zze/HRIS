<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Exports\GenericReportExport;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\LeaveCredit;
use App\Models\PayrollItem;
use App\Models\User;
use App\Services\Concerns\SanitizesCsvValues;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    use SanitizesCsvValues;

    public function __construct(
        private readonly EntityContextService $entityContext,
    ) {}

    /**
     * 1. Export Headcount & Workforce Demographics Report
     */
    public function exportHeadcountReport(?int $entityId = null, string $format = 'csv'): StreamedResponse|BinaryFileResponse
    {
        $entityId = $this->resolveEntityId($entityId);
        $baseName = 'KM100-Headcount-Report-'.date('Ymd-His');

        $headers = [
            'Entity Code',
            'Entity Name',
            'Employee Number',
            'Last Name',
            'First Name',
            'Department',
            'Position',
            'Employment Status',
            'Sex / Gender',
            'Civil Status',
            'Date Hired',
            'Regularization Date',
            'Monthly Basic Salary (PHP)',
            'Daily Rate (PHP)',
        ];

        $query = Employee::withoutGlobalScopes()
            ->with(['entity', 'department', 'position', 'salaryStructure'])
            ->orderBy('id');

        if ($entityId) {
            $query->where('entity_id', $entityId);
        }

        $formatRow = static fn (Employee $emp): array => [
            $emp->entity->code ?? '',
            $emp->entity->name ?? '',
            $emp->employee_number,
            $emp->last_name,
            $emp->first_name,
            $emp->department->name ?? 'N/A',
            $emp->position->title ?? 'N/A',
            $emp->employment_status?->getLabel() ?? '',
            $emp->sex?->value ?? '',
            $emp->civil_status?->value ?? '',
            $emp->date_hired?->format('Y-m-d') ?? '',
            $emp->regularization_date?->format('Y-m-d') ?? '',
            number_format((float) $emp->basic_salary, 2, '.', ''),
            number_format((float) ($emp->salaryStructure?->daily_rate ?? round(($emp->basic_salary * 12) / 261, 2)), 2, '.', ''),
        ];

        if (strtolower($format) === 'csv') {
            return $this->streamQueryCsv("{$baseName}.csv", $headers, $query, $formatRow);
        }

        $rows = [];
        $query->chunkById(500, function ($employees) use (&$rows, $formatRow): void {
            foreach ($employees as $emp) {
                $rows[] = $formatRow($emp);
            }
        });

        return $this->dispatchExport(
            $format,
            $baseName,
            'Headcount & Workforce Demographics',
            $this->entitySubtitle($entityId),
            $headers,
            $rows,
        );
    }

    /**
     * 2. Export Attendance, Tardiness & Overtime Summary Report
     */
    public function exportAttendanceReport(string $startDate, string $endDate, ?int $entityId = null, string $format = 'csv'): StreamedResponse|BinaryFileResponse
    {
        $entityId = $this->resolveEntityId($entityId);
        $baseName = "KM100-Attendance-Report-{$startDate}-to-{$endDate}";

        $headers = [
            'Entity',
            'Emp #',
            'Employee Name',
            'Date',
            'Day',
            'Time In',
            'Time Out',
            'Status',
            'Late (mins)',
            'Undertime (mins)',
            'Regular Hours',
            'Regular OT Hours',
            'Night Diff Hours',
        ];

        $query = DailyTimeRecord::withoutGlobalScopes()
            ->with(['employee' => fn ($q) => $q->withTrashed()->with('entity')])
            ->whereBetween('record_date', [$startDate, $endDate])
            ->orderBy('id');

        if ($entityId) {
            $query->where('entity_id', $entityId);
        }

        $formatRow = static function (DailyTimeRecord $dtr): array {
            $employee = $dtr->employee;

            return [
                $employee?->entity?->code ?? '',
                $employee?->employee_number ?? 'N/A',
                $employee ? sprintf('%s, %s', $employee->last_name, $employee->first_name) : 'Deleted Employee',
                $dtr->record_date->format('Y-m-d'),
                $dtr->record_date->format('D'),
                $dtr->time_in ?? '—',
                $dtr->time_out ?? '—',
                strtoupper((string) ($dtr->status?->value ?? $dtr->status)),
                $dtr->late_minutes,
                $dtr->undertime_minutes,
                number_format((float) $dtr->regular_hours, 2, '.', ''),
                number_format((float) $dtr->overtime_hours, 2, '.', ''),
                number_format((float) $dtr->night_diff_hours, 2, '.', ''),
            ];
        };

        if (strtolower($format) === 'csv') {
            return $this->streamQueryCsv("{$baseName}.csv", $headers, $query, $formatRow);
        }

        $rows = [];
        $query->chunkById(500, function ($records) use (&$rows, $formatRow): void {
            foreach ($records as $dtr) {
                $rows[] = $formatRow($dtr);
            }
        });

        return $this->dispatchExport(
            $format,
            $baseName,
            'Attendance, Tardiness & Overtime',
            "{$this->entitySubtitle($entityId)} - {$startDate} to {$endDate}",
            $headers,
            $rows,
        );
    }

    /**
     * 3. Export Statutory Remittance Summary Report (SSS, PhilHealth, Pag-IBIG, BIR)
     */
    public function exportStatutoryRemittanceReport(int $year, ?int $month = null, ?int $entityId = null, string $format = 'csv'): StreamedResponse|BinaryFileResponse
    {
        $monthLabel = $month ? "M{$month}" : 'FullYear';
        $baseName = "KM100-Statutory-Remittance-{$year}-{$monthLabel}";
        $entityId = $this->resolveEntityId($entityId);

        $headers = [
            'Entity',
            'Emp #',
            'Employee Name',
            'TIN',
            'SSS Number',
            'PhilHealth Number',
            'Pag-IBIG Number',
            'Basic Salary',
            'Gross Pay',
            'SSS EE',
            'SSS ER',
            'SSS EC',
            'SSS WISP EE',
            'SSS WISP ER',
            'Total SSS Remittance',
            'PhilHealth EE',
            'PhilHealth ER',
            'Total PhilHealth Remittance',
            'Pag-IBIG EE',
            'Pag-IBIG ER',
            'Total Pag-IBIG Remittance',
            'Withholding Tax (BIR)',
            'Net Take-Home Pay',
        ];

        $query = PayrollItem::with([
            'employee' => fn ($q) => $q->withTrashed()->with('entity'),
            'payrollRun',
        ])
            ->whereHas('payrollRun', function ($q) use ($year, $month, $entityId): void {
                $q->where('year', $year)
                    ->whereIn('status', ['approved', 'locked']);
                if ($month) {
                    $q->where('month', $month);
                }
                if ($entityId) {
                    $q->where('entity_id', $entityId);
                }
            })
            ->orderBy('id');

        $formatRow = static function (PayrollItem $item): array {
            $employee = $item->employee;
            $totalSss = $item->sss_ee + $item->sss_er + $item->sss_ec + $item->sss_wisp_ee + $item->sss_wisp_er;
            $totalPh = $item->philhealth_ee + $item->philhealth_er;
            $totalHdmf = $item->pagibig_ee + $item->pagibig_er;

            return [
                $employee?->entity?->code ?? '',
                $employee?->employee_number ?? 'N/A',
                $employee ? sprintf('%s, %s', $employee->last_name, $employee->first_name) : 'Deleted Employee',
                $employee?->masked_tin ?? '—',
                $employee?->masked_sss ?? '—',
                $employee?->masked_philhealth ?? '—',
                $employee?->masked_pagibig ?? '—',
                number_format((float) $item->basic_salary, 2, '.', ''),
                number_format((float) $item->gross_pay, 2, '.', ''),
                number_format((float) $item->sss_ee, 2, '.', ''),
                number_format((float) $item->sss_er, 2, '.', ''),
                number_format((float) $item->sss_ec, 2, '.', ''),
                number_format((float) $item->sss_wisp_ee, 2, '.', ''),
                number_format((float) $item->sss_wisp_er, 2, '.', ''),
                number_format((float) $totalSss, 2, '.', ''),
                number_format((float) $item->philhealth_ee, 2, '.', ''),
                number_format((float) $item->philhealth_er, 2, '.', ''),
                number_format((float) $totalPh, 2, '.', ''),
                number_format((float) $item->pagibig_ee, 2, '.', ''),
                number_format((float) $item->pagibig_er, 2, '.', ''),
                number_format((float) $totalHdmf, 2, '.', ''),
                number_format((float) $item->withholding_tax, 2, '.', ''),
                number_format((float) $item->net_pay, 2, '.', ''),
            ];
        };

        if (strtolower($format) === 'csv') {
            return $this->streamQueryCsv("{$baseName}.csv", $headers, $query, $formatRow);
        }

        $rows = [];
        $query->chunkById(500, function ($items) use (&$rows, $formatRow): void {
            foreach ($items as $item) {
                $rows[] = $formatRow($item);
            }
        });

        $period = $month ? date('F', mktime(0, 0, 0, $month, 1))." {$year}" : (string) $year;

        return $this->dispatchExport(
            $format,
            $baseName,
            'Statutory Remittance Schedule',
            "{$this->entitySubtitle($entityId)} - {$period}",
            $headers,
            $rows,
        );
    }

    /**
     * 4. Export Leave Utilization & Balance Report
     */
    public function exportLeaveUtilizationReport(int $year, ?int $entityId = null, string $format = 'csv'): StreamedResponse|BinaryFileResponse
    {
        $baseName = "KM100-Leave-Utilization-{$year}";
        $entityId = $this->resolveEntityId($entityId);

        $headers = [
            'Entity',
            'Emp #',
            'Employee Name',
            'Department',
            'Leave Type',
            'Year',
            'Allocated Credits',
            'Used Days',
            'Pending Days',
            'Remaining Balance',
        ];

        $query = LeaveCredit::with([
            'employee' => fn ($q) => $q->withTrashed()->with(['entity', 'department']),
            'leaveType',
        ])
            ->where('year', $year)
            ->orderBy('id');

        if ($entityId) {
            $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->withTrashed()->where('entity_id', $entityId));
        }

        $formatRow = static function (LeaveCredit $credit): array {
            $employee = $credit->employee;

            return [
                $employee?->entity?->code ?? '',
                $employee?->employee_number ?? 'N/A',
                $employee ? sprintf('%s, %s', $employee->last_name, $employee->first_name) : 'Deleted Employee',
                $employee?->department?->name ?? 'N/A',
                $credit->leaveType->name ?? 'N/A',
                $credit->year,
                number_format((float) $credit->allocated_days, 1, '.', ''),
                number_format((float) $credit->used_days, 1, '.', ''),
                number_format((float) $credit->pending_days, 1, '.', ''),
                number_format((float) $credit->remaining_days, 1, '.', ''),
            ];
        };

        if (strtolower($format) === 'csv') {
            return $this->streamQueryCsv("{$baseName}.csv", $headers, $query, $formatRow);
        }

        $rows = [];
        $query->chunkById(500, function ($credits) use (&$rows, $formatRow): void {
            foreach ($credits as $credit) {
                $rows[] = $formatRow($credit);
            }
        });

        return $this->dispatchExport(
            $format,
            $baseName,
            'Leave Balances & Utilization',
            "{$this->entitySubtitle($entityId)} - Year {$year}",
            $headers,
            $rows,
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function dispatchExport(
        string $format,
        string $baseName,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
    ): StreamedResponse|BinaryFileResponse {
        return match (strtolower($format)) {
            'xlsx' => Excel::download(
                new GenericReportExport($title, $subtitle, $headers, $rows),
                "{$baseName}.xlsx",
            ),
            'pdf' => response()->streamDownload(
                function () use ($title, $subtitle, $headers, $rows): void {
                    $pdf = Pdf::loadView('pdf.report-table', [
                        'title' => $title,
                        'subtitle' => $subtitle,
                        'headers' => $headers,
                        'rows' => $rows,
                    ])->setPaper('a4', 'landscape');

                    echo $pdf->output();
                },
                "{$baseName}.pdf",
                ['Content-Type' => 'application/pdf'],
            ),
            default => $this->streamCsv("{$baseName}.csv", function ($handle) use ($headers, $rows): void {
                $this->writeRow($handle, $headers);
                foreach ($rows as $row) {
                    $this->writeRow($handle, $row);
                }
            }),
        };
    }

    private function entitySubtitle(?int $entityId): string
    {
        if (! $entityId || $entityId < 1) {
            return 'All Operating Entities';
        }

        return Entity::query()->whereKey($entityId)->value('name') ?? 'Company Report';
    }

    /**
     * Resolve the entity scope, never trusting a request parameter for non-super-admins.
     */
    private function resolveEntityId(?int $requestedEntityId): ?int
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            if (! app()->runningInConsole() && ! app()->runningUnitTests()) {
                abort(401);
            }

            return $requestedEntityId;
        }

        abort_unless($user->hasAnyRole([RoleName::Owner->value, RoleName::HrAdmin->value]), 403);

        if (! $user->hasGroupWideAccess()) {
            $entityId = (int) ($user->entity_id ?? 0);

            return $entityId > 0 ? $entityId : -1;
        }

        if ($requestedEntityId && $requestedEntityId > 0) {
            return $requestedEntityId;
        }

        $activeEntityId = $this->entityContext->activeEntityId();

        return ($activeEntityId && $activeEntityId > 0) ? $activeEntityId : null;
    }

    private function streamQueryCsv(string $filename, array $headers, Builder $query, callable $rowMapper): StreamedResponse
    {
        return $this->streamCsv($filename, function ($handle) use ($headers, $query, $rowMapper): void {
            $this->writeRow($handle, $headers);
            $query->chunkById(500, function ($records) use ($handle, $rowMapper): void {
                foreach ($records as $record) {
                    $this->writeRow($handle, $rowMapper($record));
                }
            });
        });
    }

    private function streamCsv(string $filename, callable $writer): StreamedResponse
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'report.csv';

        return response()->stream(function () use ($writer): void {
            $handle = fopen('php://output', 'w');
            $writer($handle);
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
        ]);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function writeRow($handle, array $row): void
    {
        fputcsv($handle, array_map(fn ($value) => $this->sanitizeCsvValue($value), $row));
    }
}
