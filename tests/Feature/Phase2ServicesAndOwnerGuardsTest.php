<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentStatus;
use App\Enums\RoleName;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\LeaveRequests\Tables\LeaveRequestsTable;
use App\Filament\Resources\PayrollRuns\Pages\ListPayrollRuns;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Entity;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\LeaveBalanceService;
use App\Services\PayrollComputationService;
use App\Services\ThirteenthMonthService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatutoryTablesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2ServicesAndOwnerGuardsTest extends TestCase
{
    use RefreshDatabase;

    private Entity $entity;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            StatutoryTablesSeeder::class,
        ]);

        $this->entity = Entity::create([
            'code' => 'TESTCO',
            'name' => 'Test Company Corp.',
            'short_name' => 'TestCo',
            'is_active' => true,
        ]);
    }

    private function makeEmployee(string $number, float $basicSalary = 30000.00, EmploymentStatus $status = EmploymentStatus::Regular): Employee
    {
        return Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'employee_number' => $number,
            'first_name' => 'Test',
            'last_name' => $number,
            'birthdate' => '1994-05-10',
            'sex' => 'male',
            'date_hired' => '2025-01-01',
            'employment_status' => $status,
            'basic_salary' => $basicSalary,
        ]);
    }

    public function test_payroll_respects_monthly_pay_frequency_and_single_item_does_not_lock_loans(): void
    {
        $monthlyEmp = $this->makeEmployee('TESTCO-0001', 30000.00);
        SalaryStructure::create([
            'employee_id' => $monthlyEmp->id,
            'basic_salary' => 30000.00,
            'pay_frequency' => 'monthly',
            'effective_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $semiMonthlyEmp = $this->makeEmployee('TESTCO-0002', 30000.00);
        SalaryStructure::create([
            'employee_id' => $semiMonthlyEmp->id,
            'basic_salary' => 30000.00,
            'pay_frequency' => 'semi-monthly',
            'effective_date' => '2026-01-01',
            'is_active' => true,
        ]);

        EmployeeLoan::create([
            'employee_id' => $monthlyEmp->id,
            'loan_type' => 'Cash Advance',
            'principal_amount' => 5000.00,
            'term_months' => 5,
            'monthly_amortization' => 1000.00,
            'amortization_per_cutoff' => 500.00,
            'balance_remaining' => 5000.00,
            'start_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Dec 2026 Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'period_type' => 'first_half',
            'year' => 2026,
            'month' => 12,
            'status' => 'approved',
        ]);

        $service = app(PayrollComputationService::class);
        $monthlyItem = $service->computeEmployeePayrollItem($run, $monthlyEmp);
        $semiMonthlyItem = $service->computeEmployeePayrollItem($run, $semiMonthlyEmp);

        $this->assertEquals(30000.00, (float) $monthlyItem->basic_pay_earned);
        $this->assertEquals(15000.00, (float) $semiMonthlyItem->basic_pay_earned);
        $this->assertFalse((bool) $run->fresh()->loans_amortized);
    }

    public function test_thirteenth_month_includes_resigned_with_earnings_and_never_fabricates_default(): void
    {
        $resignedWithEarnings = $this->makeEmployee('TESTCO-0010', 24000.00, EmploymentStatus::Resigned);
        $activeZeroEarnings = $this->makeEmployee('TESTCO-0011', 0.00, EmploymentStatus::Regular);

        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Jan 2026 Cutoff',
            'cutoff_start' => '2026-01-01',
            'cutoff_end' => '2026-01-31',
            'payout_date' => '2026-02-05',
            'period_type' => 'monthly',
            'year' => 2026,
            'month' => 1,
            'status' => 'approved',
        ]);

        PayrollItem::create([
            'payroll_run_id' => $run->id,
            'employee_id' => $resignedWithEarnings->id,
            'basic_salary' => 24000.00,
            'daily_rate' => 1103.45,
            'hourly_rate' => 137.93,
            'basic_pay_earned' => 24000.00,
            'gross_pay' => 24000.00,
            'total_deductions' => 0.00,
            'net_pay' => 24000.00,
        ]);

        $records = app(ThirteenthMonthService::class)->computeEntityThirteenthMonth($this->entity->id, 2026);
        $byEmployee = collect($records)->keyBy('employee_id');

        $this->assertTrue($byEmployee->has($resignedWithEarnings->id));
        $this->assertEquals(2000.00, (float) $byEmployee[$resignedWithEarnings->id]->thirteenth_month_pay);

        $this->assertTrue($byEmployee->has($activeZeroEarnings->id));
        $this->assertEquals(0.00, (float) $byEmployee[$activeZeroEarnings->id]->total_basic_pay_earned);
        $this->assertEquals(0.00, (float) $byEmployee[$activeZeroEarnings->id]->thirteenth_month_pay);
    }

    public function test_attendance_service_handles_half_day_overnight_short_shift_and_absent_ot(): void
    {
        $daySchedule = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'name' => 'Day 8-5',
            'time_in' => '08:00:00',
            'time_out' => '17:00:00',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'grace_period_minutes' => 15,
            'break_minutes' => 60,
            'is_default' => false,
            'is_active' => true,
        ]);

        $nightSchedule = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'name' => 'Night 22-06',
            'time_in' => '22:00:00',
            'time_out' => '06:00:00',
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'grace_period_minutes' => 15,
            'break_minutes' => 60,
            'is_default' => false,
            'is_active' => true,
        ]);

        $leaveType = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entity->id,
            'code' => 'VL',
            'name' => 'Vacation Leave',
            'is_paid' => true,
            'default_credit_days' => 15,
            'is_active' => true,
        ]);

        $dayEmp = $this->makeEmployee('TESTCO-0020');
        $dayEmp->update(['work_schedule_id' => $daySchedule->id]);
        $dayEmp->refresh();

        $service = app(AttendanceService::class);

        // 1. Half-day leave + 4h shift (08:00-12:00) preserves worked hours and skips 60m break deduction
        LeaveRequest::create([
            'entity_id' => $this->entity->id,
            'employee_id' => $dayEmp->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-10',
            'number_of_days' => 0.5,
            'is_half_day' => true,
            'reason' => 'Half-day errand',
            'status' => 'approved',
        ]);

        $halfDayDtr = $service->computeAttendance($dayEmp, '2026-11-10', '08:00:00', '12:00:00');
        $this->assertSame(AttendanceStatus::OnLeave, $halfDayDtr->status);
        $this->assertEquals(4.00, (float) $halfDayDtr->regular_hours);

        // 2. Absent / missing time_out gets 0 overtime_hours even with approved OvertimeRequest
        OvertimeRequest::create([
            'employee_id' => $dayEmp->id,
            'overtime_date' => '2026-11-11',
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'hours_requested' => 2.0,
            'purpose' => 'Planned OT',
            'status' => 'approved',
        ]);

        $absentDtr = $service->computeAttendance($dayEmp, '2026-11-11', null, null);
        $this->assertSame(AttendanceStatus::Absent, $absentDtr->status);
        $this->assertEquals(0.00, (float) $absentDtr->overtime_hours);

        $noOutDtr = $service->computeAttendance($dayEmp, '2026-11-11', '08:00:00', null);
        $this->assertEquals(0.00, (float) $noOutDtr->overtime_hours);

        // 3. Overnight shift post-midnight clock-in (00:05 on 22:00-06:00 shift = 125m late, ~4.92h worked)
        $nightEmp = $this->makeEmployee('TESTCO-0021');
        $nightEmp->update(['work_schedule_id' => $nightSchedule->id]);
        $nightEmp->refresh();

        $overnightDtr = $service->computeAttendance($nightEmp, '2026-11-12', '00:05:00', '06:00:00');
        $this->assertSame(AttendanceStatus::Late, $overnightDtr->status);
        $this->assertSame(125, $overnightDtr->late_minutes);
        $this->assertSame(0, $overnightDtr->undertime_minutes);
        $this->assertGreaterThan(4.0, (float) $overnightDtr->regular_hours);
    }

    public function test_leave_balance_service_credit_for_uses_leave_type_default_credit_days(): void
    {
        $employee = $this->makeEmployee('TESTCO-0030');
        $customLeaveType = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entity->id,
            'code' => 'SL-7',
            'name' => 'Custom 7-Day Leave',
            'is_paid' => true,
            'default_credit_days' => 7.0,
            'is_active' => true,
        ]);

        $leaveRequest = LeaveRequest::create([
            'entity_id' => $this->entity->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $customLeaveType->id,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-21',
            'number_of_days' => 2.0,
            'reason' => 'Flu',
            'status' => 'pending',
        ]);

        app(LeaveBalanceService::class)->addPending($leaveRequest);

        $credit = LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $customLeaveType->id)
            ->where('year', 2026)
            ->firstOrFail();

        $this->assertEquals(7.0, (float) $credit->allocated_days);
        $this->assertEquals(2.0, (float) $credit->pending_days);
    }

    public function test_owner_cannot_see_export_bank_or_print201_table_actions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $owner = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $owner->assignRole(RoleName::Owner->value);

        $employee = $this->makeEmployee('TESTCO-0040');
        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Owner Guard Run',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'status' => 'approved',
        ]);

        $this->actingAs($owner);

        Livewire::test(ListPayrollRuns::class)
            ->assertSuccessful()
            ->assertTableActionHidden('export_bank', $run);

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertTableActionHidden('print201', $employee);
    }

    public function test_hr_cannot_self_approve_own_leave_and_can_link_user_account_in_employee_form(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $hrUser = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $hrUser->assignRole(RoleName::HrAdmin->value);

        $superAdmin = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $superAdmin->assignRole(RoleName::SuperAdmin->value);

        $hrEmployee = $this->makeEmployee('TESTCO-0050');
        $hrEmployee->update(['user_id' => $hrUser->id]);

        $otherEmployee = $this->makeEmployee('TESTCO-0051');

        $leaveType = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entity->id,
            'code' => 'SL',
            'name' => 'Sick Leave',
            'is_paid' => true,
            'default_credit_days' => 15,
            'is_active' => true,
        ]);

        $hrLeave = LeaveRequest::create([
            'employee_id' => $hrEmployee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-21',
            'number_of_days' => 1,
            'reason' => 'Personal',
            'status' => 'pending',
        ]);

        $otherLeave = LeaveRequest::create([
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-22',
            'number_of_days' => 1,
            'reason' => 'Medical',
            'status' => 'pending',
        ]);

        $this->actingAs($hrUser);
        $this->assertFalse(LeaveRequestsTable::canProcessLeave($hrLeave));
        $this->assertTrue(LeaveRequestsTable::canProcessLeave($otherLeave));

        Livewire::test(EditEmployee::class, ['record' => $otherEmployee->getRouteKey()])
            ->assertSuccessful()
            ->assertFormFieldExists('user_id');

        $this->actingAs($superAdmin);
        $this->assertTrue(LeaveRequestsTable::canProcessLeave($hrLeave));
    }
}
