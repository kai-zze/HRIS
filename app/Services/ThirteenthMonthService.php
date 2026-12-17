<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\ThirteenthMonthRecord;
use Illuminate\Support\Facades\DB;

class ThirteenthMonthService
{
    /**
     * Compute 13th month pay for all employees in an entity for a given year.
     * Formula: Total Basic Salary Earned in the Calendar Year / 12 (PD 851)
     * Tax Exemption: Up to ₱90,000 tax exempt under RA 10963 TRAIN Law.
     */
    public function computeEntityThirteenthMonth(int $entityId, int $year): array
    {
        return DB::transaction(function () use ($entityId, $year) {
            $employees = Employee::withoutGlobalScopes()
                ->where('entity_id', $entityId)
                ->get();

            $basicEarnedByEmployee = PayrollItem::query()
                ->whereIn('employee_id', $employees->pluck('id'))
                ->whereHas('payrollRun', function ($q) use ($year) {
                    $q->withoutEntityScope()
                        ->where('year', $year)
                        ->whereIn('status', ['approved', 'locked']);
                })
                ->selectRaw('employee_id, SUM(basic_pay_earned) as total_basic')
                ->groupBy('employee_id')
                ->pluck('total_basic', 'employee_id');

            $records = [];

            foreach ($employees as $employee) {
                $preAggregated = (float) ($basicEarnedByEmployee->get($employee->id) ?? 0.00);
                $record = $this->computeEmployeeThirteenthMonth($employee, $year, $preAggregated);
                if ($record) {
                    $records[] = $record;
                }
            }

            return $records;
        });
    }

    /**
     * Compute 13th month pay for a single employee.
     */
    public function computeEmployeeThirteenthMonth(Employee $employee, int $year, ?float $preAggregatedBasicEarned = null): ThirteenthMonthRecord
    {
        // 1. Sum up all basic_pay_earned from approved/locked payroll runs in this year
        $totalBasicEarned = $preAggregatedBasicEarned ?? (float) PayrollItem::where('employee_id', $employee->id)
            ->whereHas('payrollRun', function ($q) use ($year) {
                $q->withoutEntityScope()
                    ->where('year', $year)
                    ->whereIn('status', ['approved', 'locked']);
            })
            ->sum('basic_pay_earned');

        // Months worked within the calendar year (hire date pro-rating)
        $monthsWorked = 12.00;
        $hiredDate = $employee->date_hired;
        if ($hiredDate && (int) $hiredDate->year === $year) {
            $monthsWorked = max(1.00, 13 - (int) $hiredDate->month);
        } elseif ($hiredDate && (int) $hiredDate->year > $year) {
            $monthsWorked = 0.00;
        }

        // If no payroll items exist yet for an active employee, estimate from recorded basic_salary (never fabricate a default)
        if ($totalBasicEarned <= 0 && ! in_array($employee->employment_status, [EmploymentStatus::Resigned, EmploymentStatus::Terminated], true)) {
            $monthlyBasic = (float) ($employee->basic_salary ?? 0.00);
            $totalBasicEarned = round($monthlyBasic * $monthsWorked, 2);
        }

        $thirteenthMonthPay = round($totalBasicEarned / 12, 2);

        // Tax exemption check: TRAIN Law ceiling (configurable)
        $taxExemptCap = (float) config('hris.thirteenth_month_tax_exempt_cap', 90000.00);
        $taxExemptAmount = min($thirteenthMonthPay, $taxExemptCap);
        $taxableAmount = max(0.00, round($thirteenthMonthPay - $taxExemptCap, 2));

        return ThirteenthMonthRecord::updateOrCreate(
            [
                'entity_id' => $employee->entity_id,
                'employee_id' => $employee->id,
                'year' => $year,
            ],
            [
                'total_basic_pay_earned' => $totalBasicEarned,
                'months_worked' => $monthsWorked,
                'thirteenth_month_pay' => $thirteenthMonthPay,
                'tax_exempt_amount' => $taxExemptAmount,
                'taxable_amount' => $taxableAmount,
                'status' => 'pending',
            ]
        );
    }
}
