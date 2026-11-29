<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\PayrollItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        private readonly EntityContextService $entityContext,
    ) {}

    /**
     * 1. Export Headcount & Workforce Demographics Report
     */
    public function exportHeadcountReport(?int $entityId = null): StreamedResponse
    {
        $filename = 'KM100-Headcount-Report-'.date('Ymd-His').'.csv';
        $entityId = $this->resolveEntityId($entityId);

        return $this->streamCsv($filename, function ($handle) use ($entityId): void {
            $this->writeRow($handle, [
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
            ]);

            $query = Employee::withoutGlobalScopes()
                ->with(['entity', 'department', 'position', 'salaryStructure'])
                ->orderBy('id');

            if ($entityId) {
                $query->where('entity_id', $entityId);
            }

            $query->chunkById(500, function ($employees) use ($handle): void {
                foreach ($employees as $emp) {
                    $this->writeRow($handle, [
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
                    ]);
                }
            });
        });
    }

    /**
     * 2. Export Attendance, Tardiness & Overtime Summary Report
     */
    public function exportAttendanceReport(string $startDate, string $endDate, ?int $entityId = null): StreamedResponse
    {
        $filename = "KM100-Attendance-Report-{$startDate}-to-{$endDate}.csv";
        $entityId = $this->resolveEntityId($entityId);

        return $this->streamCsv($filename, function ($handle) use ($startDate, $endDate, $entityId): void {
            $this->writeRow($handle, [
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
            ]);

            $query = DailyTimeRecord::withoutGlobalScopes()
                ->with(['employee', 'employee.entity'])
                ->whereBetween('record_date', [$startDate, $endDate])
                ->orderBy('id');

            if ($entityId) {
                $query->where('entity_id', $entityId);
            }

            $query->chunkById(500, function ($records) use ($handle): void {
                foreach ($records as $dtr) {
                    $this->writeRow($handle, [
                        $dtr->employee->entity->code ?? '',
                        $dtr->employee->employee_number,
                        sprintf('%s, %s', $dtr->employee->last_name, $dtr->employee->first_name),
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
                    ]);
                }
            });
        });
    }

    /**
     * 3. Export Statutory Remittance Summary Report (SSS, PhilHealth, Pag-IBIG, BIR)
     */
    public function exportStatutoryRemittanceReport(int $year, ?int $month = null, ?int $entityId = null): StreamedResponse
    {
        $monthLabel = $month ? "M{$month}" : 'FullYear';
        $filename = "KM100-Statutory-Remittance-{$year}-{$monthLabel}.csv";
        $entityId = $this->resolveEntityId($entityId);

        return $this->streamCsv($filename, function ($handle) use ($year, $month, $entityId): void {
            $this->writeRow($handle, [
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
            ]);

            $query = PayrollItem::with(['employee', 'employee.entity', 'payrollRun'])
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

            $query->chunkById(500, function ($items) use ($handle): void {
                foreach ($items as $item) {
                    $totalSss = $item->sss_ee + $item->sss_er + $item->sss_ec + $item->sss_wisp_ee + $item->sss_wisp_er;
                    $totalPh = $item->philhealth_ee + $item->philhealth_er;
                    $totalHdmf = $item->pagibig_ee + $item->pagibig_er;

                    $this->writeRow($handle, [
                        $item->employee->entity->code ?? '',
                        $item->employee->employee_number,
                        sprintf('%s, %s', $item->employee->last_name, $item->employee->first_name),
                        $item->employee->masked_tin,
                        $item->employee->masked_sss,
                        $item->employee->masked_philhealth,
                        $item->employee->masked_pagibig,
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
                    ]);
                }
            });
        });
    }

    /**
     * 4. Export Leave Utilization & Balance Report
     */
    public function exportLeaveUtilizationReport(int $year, ?int $entityId = null): StreamedResponse
    {
        $filename = "KM100-Leave-Utilization-{$year}.csv";
        $entityId = $this->resolveEntityId($entityId);

        return $this->streamCsv($filename, function ($handle) use ($year, $entityId): void {
            $this->writeRow($handle, [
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
            ]);

            $query = LeaveCredit::with(['employee', 'employee.entity', 'employee.department', 'leaveType'])
                ->where('year', $year)
                ->orderBy('id');

            if ($entityId) {
                $query->whereHas('employee', fn (Builder $q) => $q->where('entity_id', $entityId));
            }

            $query->chunkById(500, function ($credits) use ($handle): void {
                foreach ($credits as $credit) {
                    $this->writeRow($handle, [
                        $credit->employee->entity->code ?? '',
                        $credit->employee->employee_number,
                        sprintf('%s, %s', $credit->employee->last_name, $credit->employee->first_name),
                        $credit->employee->department->name ?? 'N/A',
                        $credit->leaveType->name ?? 'N/A',
                        $credit->year,
                        number_format((float) $credit->allocated_days, 1, '.', ''),
                        number_format((float) $credit->used_days, 1, '.', ''),
                        number_format((float) $credit->pending_days, 1, '.', ''),
                        number_format((float) $credit->remaining_days, 1, '.', ''),
                    ]);
                }
            });
        });
    }

    /**
     * Resolve the entity scope, never trusting a request parameter for non-super-admins.
     */
    private function resolveEntityId(?int $requestedEntityId): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasRole(RoleName::SuperAdmin->value)) {
            $entityId = (int) ($user->entity_id ?? 0);

            return $entityId > 0 ? $entityId : -1;
        }

        if ($user instanceof User && $user->hasRole(RoleName::SuperAdmin->value)) {
            if ($requestedEntityId && $requestedEntityId > 0) {
                return $requestedEntityId;
            }

            $activeEntityId = $this->entityContext->activeEntityId();

            return ($activeEntityId && $activeEntityId > 0) ? $activeEntityId : null;
        }

        return $requestedEntityId;
    }

    private function streamCsv(string $filename, callable $writer): StreamedResponse
    {
        return response()->stream(function () use ($writer): void {
            $handle = fopen('php://output', 'w');
            $writer($handle);
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function writeRow($handle, array $row): void
    {
        fputcsv($handle, array_map(fn ($value) => $this->sanitizeCsvValue($value), $row));
    }

    /**
     * Prevent spreadsheet formula injection (CSV injection) while preserving numbers.
     */
    private function sanitizeCsvValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
