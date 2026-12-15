<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\SalaryAllowance;
use App\Models\SalaryStructure;
use App\Services\PayrollComputationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::withoutGlobalScopes()->get();

        foreach ($employees as $employee) {
            $basic = $employee->basic_salary ?: 25000.00;
            // 261 working days factor (standard 5-day work week in PH)
            $dailyRate = round(($basic * 12) / 261, 2);
            $hourlyRate = round($dailyRate / 8, 2);

            SalaryStructure::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'basic_salary' => $basic,
                    'pay_frequency' => 'semi-monthly',
                    'payment_method' => 'bank_transfer',
                    'bank_name' => $employee->bank_name ?: 'BDO',
                    'bank_account_number' => $employee->bank_account_number ?: '001234567890',
                    'is_minimum_wage_earner' => ($basic <= 15000.00),
                    'daily_rate' => $dailyRate,
                    'hourly_rate' => $hourlyRate,
                    'effective_date' => '2026-01-01',
                    'is_active' => true,
                ]
            );

            // Recurring Allowance: Transportation & Communication
            SalaryAllowance::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'name' => 'Transportation Allowance',
                ],
                [
                    'amount' => 1500.00,
                    'frequency' => 'per_cutoff',
                    'is_taxable' => false,
                    'is_active' => true,
                ]
            );

            // Occasional sample loan for Employee #1 and #2
            if (in_array($employee->id, [1, 2])) {
                EmployeeLoan::firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'loan_type' => 'SSS Salary Loan',
                    ],
                    [
                        'reference_number' => 'SSS-LN-2026-00'.$employee->id,
                        'principal_amount' => 24000.00,
                        'term_months' => 24,
                        'monthly_amortization' => 1000.00,
                        'amortization_per_cutoff' => 500.00,
                        'balance_remaining' => 18500.00,
                        'start_date' => '2025-06-01',
                        'end_date' => '2027-05-31',
                        'status' => 'active',
                        'notes' => 'Direct salary deduction via SSS billing',
                    ]
                );
            }
        }

        // Seed approved semi-monthly Payroll Runs across all active entities so charts & reports are populated
        $cutoffs = [
            ['2026-09-16', '2026-09-30', '2026-10-05', 'second_half', 2026, 9, 'September 16-30, 2026'],
            ['2026-10-16', '2026-10-31', '2026-11-05', 'second_half', 2026, 10, 'October 16-31, 2026'],
            ['2026-11-16', '2026-11-30', '2026-12-05', 'second_half', 2026, 11, 'November 16-30, 2026'],
            ['2026-12-01', '2026-12-15', '2026-12-20', 'first_half', 2026, 12, 'December 1-15, 2026'],
        ];

        $computationService = app(PayrollComputationService::class);

        foreach (Entity::where('is_active', true)->get() as $entity) {
            foreach ($cutoffs as [$start, $end, $payout, $periodType, $year, $month, $label]) {
                $payrollRun = PayrollRun::updateOrCreate(
                    [
                        'entity_id' => $entity->id,
                        'name' => "{$label} Regular Cutoff - {$entity->short_name}",
                    ],
                    [
                        'cutoff_start' => Carbon::parse($start),
                        'cutoff_end' => Carbon::parse($end),
                        'payout_date' => Carbon::parse($payout),
                        'period_type' => $periodType,
                        'year' => $year,
                        'month' => $month,
                        'status' => 'approved',
                        'notes' => 'Seeded semi-monthly payroll run.',
                    ]
                );

                $computationService->computePayrollRun($payrollRun);
            }
        }
    }
}
