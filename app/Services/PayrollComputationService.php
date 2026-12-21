<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentStatus;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\PagibigSetting;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PhilhealthSetting;
use App\Models\SalaryStructure;
use App\Models\SssContributionBracket;
use App\Models\WithholdingTaxBracket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollComputationService
{
    private bool $referenceDataLoaded = false;

    private ?Collection $sssBrackets = null;

    private ?PhilhealthSetting $philhealthSetting = null;

    private ?PagibigSetting $pagibigSetting = null;

    private ?Collection $taxBrackets = null;

    /**
     * Compute and generate/update payroll items for an entire payroll run.
     */
    public function computePayrollRun(PayrollRun $run): void
    {
        if ($run->status === 'locked') {
            throw new RuntimeException('Locked payroll runs cannot be recomputed.');
        }

        DB::transaction(function () use ($run): void {
            $employees = Employee::withoutGlobalScopes()
                ->where('entity_id', $run->entity_id)
                ->whereNotIn('employment_status', [EmploymentStatus::Resigned, EmploymentStatus::Terminated])
                ->with(['salaryStructure', 'salaryAllowances', 'salaryDeductions', 'loans'])
                ->get();

            $dtrsByEmployee = DailyTimeRecord::withoutGlobalScopes()
                ->with('leaveRequest.leaveType')
                ->whereIn('employee_id', $employees->pluck('id'))
                ->whereBetween('record_date', [$run->cutoff_start, $run->cutoff_end])
                ->get()
                ->groupBy('employee_id');

            $amortizeLoans = $this->shouldAmortizeLoans($run);

            $totalGross = 0.00;
            $totalDeductions = 0.00;
            $totalNet = 0.00;
            $employeeCount = 0;

            foreach ($employees as $employee) {
                $item = $this->computeFromContext(
                    $run,
                    $employee,
                    $dtrsByEmployee->get($employee->id, collect()),
                    $amortizeLoans,
                );

                $totalGross += (float) $item->gross_pay;
                $totalDeductions += (float) $item->total_deductions;
                $totalNet += (float) $item->net_pay;
                $employeeCount++;
            }

            $run->update([
                'total_gross' => $totalGross,
                'total_deductions' => $totalDeductions,
                'total_net' => $totalNet,
                'total_employees' => $employeeCount,
                'loans_amortized' => $run->loans_amortized || $amortizeLoans,
            ]);
        });
    }

    /**
     * Compute individual payroll breakdown for an employee in a given run.
     */
    public function computeEmployeePayrollItem(PayrollRun $run, Employee $employee): PayrollItem
    {
        return DB::transaction(function () use ($run, $employee): PayrollItem {
            $lockedRun = PayrollRun::withoutGlobalScopes()
                ->whereKey($run->id)
                ->lockForUpdate()
                ->firstOrFail();

            $employee->loadMissing(['salaryStructure', 'salaryAllowances', 'salaryDeductions', 'loans']);

            $dtrs = DailyTimeRecord::withoutGlobalScopes()
                ->with('leaveRequest.leaveType')
                ->where('employee_id', $employee->id)
                ->whereBetween('record_date', [$lockedRun->cutoff_start, $lockedRun->cutoff_end])
                ->get();

            $amortizeLoans = $this->shouldAmortizeLoans($lockedRun);
            $item = $this->computeFromContext($lockedRun, $employee, $dtrs, $amortizeLoans);

            if ($amortizeLoans) {
                $lockedRun->update(['loans_amortized' => true]);
            }

            return $item;
        });
    }

    private function shouldAmortizeLoans(PayrollRun $run): bool
    {
        return in_array($run->status, ['approved', 'locked'], true) && ! $run->loans_amortized;
    }

    private function computeFromContext(
        PayrollRun $run,
        Employee $employee,
        Collection $dtrs,
        bool $amortizeLoans,
    ): PayrollItem {
        $structure = $employee->salaryStructure;

        if (! $structure) {
            $basicSalary = (float) ($employee->basic_salary ?? 0);

            if ($basicSalary <= 0) {
                throw new \DomainException("Employee #{$employee->employee_number} has no active salary structure or positive basic salary.");
            }

            $structure = SalaryStructure::firstOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $basicSalary,
                    'pay_frequency' => 'semi-monthly',
                    'payment_method' => $employee->bank_account_number ? 'bank_transfer' : 'cash',
                    'bank_name' => $employee->bank_name,
                    'bank_account_number' => $employee->bank_account_number,
                    'is_minimum_wage_earner' => ($basicSalary <= 15000.00),
                    'daily_rate' => round(($basicSalary * 12) / $this->workDaysPerYear(), 2),
                    'hourly_rate' => round((($basicSalary * 12) / $this->workDaysPerYear()) / 8, 2),
                    'effective_date' => now()->startOfYear()->toDateString(),
                    'is_active' => true,
                ]
            );
        }

        $basicSalary = (float) $structure->basic_salary;
        $dailyRate = (float) ($structure->daily_rate ?: round(($basicSalary * 12) / $this->workDaysPerYear(), 2));
        $hourlyRate = (float) ($structure->hourly_rate ?: round($dailyRate / 8, 2));

        $payFrequency = match ($structure->pay_frequency) {
            'monthly', 'weekly', 'semi-monthly' => $structure->pay_frequency,
            default => 'semi-monthly',
        };
        $periodDivisor = match ($payFrequency) {
            'monthly' => 1,
            'weekly' => 4,
            default => 2,
        };

        // Basic pay earned for this pay frequency
        $basicPayEarned = round($basicSalary / $periodDivisor, 2);

        // 1. DTR punches & computations between cutoff_start and cutoff_end
        $absentDays = 0.00;
        $lateMinutes = 0;
        $undertimeMinutes = 0;
        $regularOtHours = 0.00;
        $restDayOtHours = 0.00;
        $holidayOtHours = 0.00;

        foreach ($dtrs as $dtr) {
            if ($dtr->status === AttendanceStatus::Absent) {
                $absentDays += 1.00;
            } elseif (
                $dtr->status === AttendanceStatus::OnLeave
                && $dtr->leaveRequest?->leaveType
                && ! $dtr->leaveRequest->leaveType->is_paid
            ) {
                $absentDays += $dtr->leaveRequest->is_half_day ? 0.50 : 1.00;
            }

            $lateMinutes += (int) $dtr->late_minutes;
            $undertimeMinutes += (int) $dtr->undertime_minutes;

            $otHours = (float) $dtr->overtime_hours;
            if ($dtr->is_holiday) {
                $holidayOtHours += $otHours;
            } elseif ($dtr->record_date?->isWeekend()) {
                $restDayOtHours += $otHours;
            } else {
                $regularOtHours += $otHours;
            }
        }

        $standardDailyHours = max(1.0, (float) config('hris.standard_daily_hours', 8.0));
        $daysWorked = round(
            (float) $dtrs->sum(fn (DailyTimeRecord $dtr): float => min(1.0, (float) $dtr->regular_hours / $standardDailyHours)),
            2,
            PHP_ROUND_HALF_UP,
        );
        $hoursWorked = round((float) $dtrs->sum('regular_hours'), 2, PHP_ROUND_HALF_UP);
        $overtimeHours = round($regularOtHours + $restDayOtHours + $holidayOtHours, 2, PHP_ROUND_HALF_UP);

        $absentDeduction = round($absentDays * $dailyRate, 2);
        $lateDeduction = round($lateMinutes * ($hourlyRate / 60), 2);
        $undertimeDeduction = round($undertimeMinutes * ($hourlyRate / 60), 2);

        // OT calculations under Philippine Labor Code
        $regularOtPay = round($regularOtHours * $hourlyRate * 1.25, 2);
        $restDayOtPay = round($restDayOtHours * $hourlyRate * 1.30, 2);
        $holidayOtPay = round($holidayOtHours * $hourlyRate * 2.00, 2);

        // 2. Allowances
        $taxableAllowances = 0.00;
        $nonTaxableAllowances = 0.00;
        $allowancesBreakdown = [];

        foreach ($employee->salaryAllowances->where('is_active', true) as $allowance) {
            $amount = (float) $allowance->amount;
            if ($allowance->frequency === 'monthly' && $periodDivisor > 1) {
                $amount = round($amount / $periodDivisor, 2);
            } elseif ($allowance->frequency === 'semi-monthly' && $payFrequency === 'monthly') {
                $amount = round($amount * 2, 2);
            } elseif ($allowance->frequency === 'semi-monthly' && $payFrequency === 'weekly') {
                $amount = round($amount / 2, 2);
            }

            if ($allowance->is_taxable) {
                $taxableAllowances += $amount;
            } else {
                $nonTaxableAllowances += $amount;
            }

            $allowancesBreakdown[] = [
                'name' => $allowance->name,
                'amount' => $amount,
                'taxable' => $allowance->is_taxable,
            ];
        }

        // 3. Gross Pay
        $adjustedBasic = max(0.00, $basicPayEarned - $absentDeduction - $lateDeduction - $undertimeDeduction);
        $grossPay = round(
            $adjustedBasic +
            $regularOtPay +
            $restDayOtPay +
            $holidayOtPay +
            $taxableAllowances +
            $nonTaxableAllowances,
            2
        );

        // 4. Statutory deductions (split by pay frequency)
        $statutory = $this->calculateStatutoryContributions($basicSalary);

        $sssEe = round($statutory['sss_ee'] / $periodDivisor, 2);
        $sssEr = round($statutory['sss_er'] / $periodDivisor, 2);
        $sssEc = round($statutory['sss_ec'] / $periodDivisor, 2);
        $sssWispEe = round($statutory['sss_wisp_ee'] / $periodDivisor, 2);
        $sssWispEr = round($statutory['sss_wisp_er'] / $periodDivisor, 2);

        $philhealthEe = round($statutory['philhealth_ee'] / $periodDivisor, 2);
        $philhealthEr = round($statutory['philhealth_er'] / $periodDivisor, 2);

        $pagibigEe = round($statutory['pagibig_ee'] / $periodDivisor, 2);
        $pagibigEr = round($statutory['pagibig_er'] / $periodDivisor, 2);

        $totalStatutoryEe = $sssEe + $sssWispEe + $philhealthEe + $pagibigEe;

        // 5. Withholding tax (TRAIN Law)
        $withholdingTax = 0.00;
        $taxableIncome = 0.00;

        if (! $structure->is_minimum_wage_earner) {
            $grossTaxablePay = max(0.00, round($grossPay - $nonTaxableAllowances, 2, PHP_ROUND_HALF_UP));
            $taxableIncome = max(0.00, round($grossTaxablePay - $totalStatutoryEe, 2, PHP_ROUND_HALF_UP));
            $withholdingTax = $this->calculateWithholdingTax($taxableIncome, $payFrequency);
        }

        // 6. Loans & other deductions
        $loanDeductions = 0.00;
        $loanBreakdown = [];

        foreach ($employee->loans->where('status', 'active')->where('balance_remaining', '>', 0) as $loan) {
            $deduction = min((float) $loan->amortization_per_cutoff, (float) $loan->balance_remaining);
            $loanDeductions += $deduction;

            $loanBreakdown[] = [
                'loan_id' => $loan->id,
                'loan_type' => $loan->loan_type,
                'amount' => $deduction,
                'remaining' => max(0.00, (float) $loan->balance_remaining - $deduction),
            ];

            if ($amortizeLoans) {
                $newBalance = max(0.00, (float) $loan->balance_remaining - $deduction);
                $loan->update([
                    'balance_remaining' => $newBalance,
                    'status' => ($newBalance <= 0) ? 'paid' : 'active',
                ]);
            }
        }

        $otherDeductions = 0.00;
        $deductionsBreakdown = [];
        foreach ($employee->salaryDeductions->where('is_active', true) as $ded) {
            $amt = (float) $ded->amount;
            if ($ded->frequency === 'monthly' && $periodDivisor > 1) {
                $amt = round($amt / $periodDivisor, 2);
            } elseif ($ded->frequency === 'semi-monthly' && $payFrequency === 'monthly') {
                $amt = round($amt * 2, 2);
            } elseif ($ded->frequency === 'semi-monthly' && $payFrequency === 'weekly') {
                $amt = round($amt / 2, 2);
            }
            $otherDeductions += $amt;
            $deductionsBreakdown[] = [
                'name' => $ded->name,
                'amount' => $amt,
            ];
        }

        // 7. Totals & net pay
        $totalDeductions = round(
            $totalStatutoryEe +
            $withholdingTax +
            $loanDeductions +
            $otherDeductions,
            2
        );

        $netPay = max(0.00, round($grossPay - $totalDeductions, 2));

        return PayrollItem::updateOrCreate(
            [
                'payroll_run_id' => $run->id,
                'employee_id' => $employee->id,
            ],
            [
                'basic_salary' => $basicSalary,
                'basic_pay_earned' => $basicPayEarned,
                'daily_rate' => $dailyRate,
                'hourly_rate' => $hourlyRate,
                'absent_days' => $absentDays,
                'absent_deduction' => $absentDeduction,
                'late_minutes' => $lateMinutes,
                'late_deduction' => $lateDeduction,
                'undertime_minutes' => $undertimeMinutes,
                'undertime_deduction' => $undertimeDeduction,
                'regular_ot_hours' => $regularOtHours,
                'regular_ot_pay' => $regularOtPay,
                'rest_day_ot_hours' => $restDayOtHours,
                'rest_day_ot_pay' => $restDayOtPay,
                'holiday_ot_hours' => $holidayOtHours,
                'holiday_ot_pay' => $holidayOtPay,
                'taxable_allowances' => $taxableAllowances,
                'non_taxable_allowances' => $nonTaxableAllowances,
                'gross_pay' => $grossPay,
                'sss_ee' => $sssEe,
                'sss_er' => $sssEr,
                'sss_ec' => $sssEc,
                'sss_wisp_ee' => $sssWispEe,
                'sss_wisp_er' => $sssWispEr,
                'philhealth_ee' => $philhealthEe,
                'philhealth_er' => $philhealthEr,
                'pagibig_ee' => $pagibigEe,
                'pagibig_er' => $pagibigEr,
                'taxable_income' => $taxableIncome,
                'withholding_tax' => $withholdingTax,
                'loan_deductions' => $loanDeductions,
                'other_deductions' => $otherDeductions,
                'total_deductions' => $totalDeductions,
                'net_pay' => $netPay,
                'payment_method' => $structure->payment_method ?: 'bank_transfer',
                'bank_name' => $structure->bank_name,
                'bank_account_number' => $structure->bank_account_number,
                'metadata' => [
                    'allowances' => $allowancesBreakdown,
                    'deductions' => $deductionsBreakdown,
                    'loans' => $loanBreakdown,
                    'attendance_summary' => [
                        'has_time_logs' => $dtrs->isNotEmpty(),
                        'days_worked' => $daysWorked,
                        'hours_worked' => $hoursWorked,
                        'late_minutes' => $lateMinutes,
                        'undertime_minutes' => $undertimeMinutes,
                        'overtime_hours' => $overtimeHours,
                    ],
                ],
            ]
        );
    }

    /**
     * Compute full monthly statutory contributions based on Philippine database tables.
     */
    public function calculateStatutoryContributions(float $monthlyBasicSalary): array
    {
        $this->loadReferenceData();

        // 1. SSS calculation from the preloaded bracket table
        $sssBracket = $this->sssBrackets?->first(fn (SssContributionBracket $bracket): bool => (float) $bracket->range_min <= $monthlyBasicSalary
            && ($bracket->range_max === null || (float) $bracket->range_max >= $monthlyBasicSalary));

        if (! $sssBracket) {
            $sssBracket = ($monthlyBasicSalary < 4000)
                ? $this->sssBrackets?->sortBy('range_min')->first()
                : $this->sssBrackets?->sortByDesc('monthly_salary_credit')->first();
        }

        $sssEe = (float) ($sssBracket?->regular_employee_share ?? 0.00);
        $sssEr = (float) ($sssBracket?->regular_employer_share ?? 0.00);
        $sssEc = (float) ($sssBracket?->ec_employer_share ?? 10.00);
        $sssWispEe = (float) ($sssBracket?->wisp_employee_share ?? 0.00);
        $sssWispEr = (float) ($sssBracket?->wisp_employer_share ?? 0.00);

        // 2. PhilHealth calculation from settings
        $phSetting = $this->philhealthSetting;
        $phRate = (float) ($phSetting?->premium_rate_percent ?? 5.00) / 100;
        $phFloor = (float) ($phSetting?->income_floor ?? 10000.00);
        $phCeiling = (float) ($phSetting?->income_ceiling ?? 100000.00);
        $phEePercent = (float) ($phSetting?->employee_share_percent ?? 50.00) / 100;
        $phErPercent = (float) ($phSetting?->employer_share_percent ?? 50.00) / 100;

        $phSalaryBase = min(max($monthlyBasicSalary, $phFloor), $phCeiling);
        $totalPhPremium = round($phSalaryBase * $phRate, 2);
        $philhealthEe = round($totalPhPremium * $phEePercent, 2);
        $philhealthEr = round($totalPhPremium * $phErPercent, 2);

        // 3. Pag-IBIG calculation from settings
        $pagibigEe = (float) ($this->pagibigSetting?->mandatory_employee_share ?? 200.00);
        $pagibigEr = (float) ($this->pagibigSetting?->mandatory_employer_share ?? 200.00);

        return [
            'sss_ee' => $sssEe,
            'sss_er' => $sssEr,
            'sss_ec' => $sssEc,
            'sss_wisp_ee' => $sssWispEe,
            'sss_wisp_er' => $sssWispEr,
            'philhealth_ee' => $philhealthEe,
            'philhealth_er' => $philhealthEr,
            'pagibig_ee' => $pagibigEe,
            'pagibig_er' => $pagibigEr,
        ];
    }

    /**
     * Compute withholding tax under TRAIN Law semi-monthly table.
     */
    public function calculateWithholdingTax(float $taxableIncome, string $frequency = 'semi-monthly'): float
    {
        if ($taxableIncome <= 0) {
            return 0.00;
        }

        $this->loadReferenceData();

        $brackets = $this->taxBrackets?->get($frequency, collect()) ?? collect();

        $bracket = $brackets->first(fn (WithholdingTaxBracket $candidate): bool => (float) $candidate->range_min <= $taxableIncome
            && ($candidate->range_max === null || (float) $candidate->range_max >= $taxableIncome));

        if (! $bracket) {
            return 0.00;
        }

        $baseTaxCents = (int) round((float) $bracket->base_tax * 100, 0, PHP_ROUND_HALF_UP);
        $taxableIncomeCents = (int) round($taxableIncome * 100, 0, PHP_ROUND_HALF_UP);
        $bracketMinCents = (int) round((float) $bracket->range_min * 100, 0, PHP_ROUND_HALF_UP);
        $excessCents = max(0, $taxableIncomeCents - $bracketMinCents);

        // Work in centavos so exact half-cent results are not lost to float precision before half-up rounding.
        $excessTaxCents = (int) round($excessCents * (float) $bracket->excess_rate_percent / 100, 0, PHP_ROUND_HALF_UP);

        return round(($baseTaxCents + $excessTaxCents) / 100, 2, PHP_ROUND_HALF_UP);
    }

    private function loadReferenceData(): void
    {
        if ($this->referenceDataLoaded) {
            return;
        }

        $this->sssBrackets = SssContributionBracket::query()
            ->where('is_active', true)
            ->orderBy('range_min')
            ->get();

        $this->philhealthSetting = PhilhealthSetting::query()
            ->where('is_active', true)
            ->first();

        $this->pagibigSetting = PagibigSetting::query()
            ->where('is_active', true)
            ->first();

        $this->taxBrackets = WithholdingTaxBracket::query()
            ->where('is_active', true)
            ->get()
            ->groupBy('pay_frequency');

        $this->referenceDataLoaded = true;
    }

    private function workDaysPerYear(): int
    {
        return max(1, (int) config('hris.work_days_per_year', 261));
    }
}
