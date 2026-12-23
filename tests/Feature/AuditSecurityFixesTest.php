<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\BankExportService;
use App\Services\PayrollComputationService;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AuditSecurityFixesTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected Entity $entity;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::Owner->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::HrAdmin->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::Employee->value, 'guard_name' => 'web']);

        $this->entity = Entity::factory()->create();
    }

    public function test_department_and_position_view_policies_require_owner_or_hr_admin(): void
    {
        $department = Department::factory()->create(['entity_id' => $this->entity->id]);
        $position = Position::factory()->create([
            'entity_id' => $this->entity->id,
            'department_id' => $department->id,
        ]);

        $employeeUser = User::factory()->create(['entity_id' => $this->entity->id]);
        $employeeUser->assignRole(RoleName::Employee->value);

        $hrUser = User::factory()->create(['entity_id' => $this->entity->id]);
        $hrUser->assignRole(RoleName::HrAdmin->value);

        $this->assertFalse(Gate::forUser($employeeUser)->allows('view', $department));
        $this->assertFalse(Gate::forUser($employeeUser)->allows('view', $position));

        $this->assertTrue(Gate::forUser($hrUser)->allows('view', $department));
        $this->assertTrue(Gate::forUser($hrUser)->allows('view', $position));
    }

    public function test_employee_policy_blocks_full_update_for_employee_role(): void
    {
        $employeeUser = User::factory()->create(['entity_id' => $this->entity->id]);
        $employeeUser->assignRole(RoleName::Employee->value);

        $employee = Employee::create([
            'entity_id' => $this->entity->id,
            'user_id' => $employeeUser->id,
            'employee_number' => 'EMP-TEST-001',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1995-01-01',
            'sex' => 'male',
            'civil_status' => 'single',
            'date_hired' => today(),
            'email' => $employeeUser->email,
            'hire_date' => now()->subYear()->toDateString(),
            'employment_status' => 'regular',
            'basic_salary' => 20000,
        ]);

        $this->assertTrue(Gate::forUser($employeeUser)->allows('view', $employee));
        $this->assertFalse(Gate::forUser($employeeUser)->allows('update', $employee));
        $this->assertTrue(Gate::forUser($employeeUser)->allows('updateSelfProfile', $employee));
    }

    public function test_payroll_computation_throws_when_employee_has_no_salary_or_structure(): void
    {
        $employee = Employee::create([
            'entity_id' => $this->entity->id,
            'employee_number' => 'EMP-TEST-002',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'birthdate' => '1995-01-01',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => today(),
            'employment_status' => 'regular',
            'basic_salary' => 0,
        ]);

        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Test Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'year' => 2026,
            'month' => 12,
            'cutoff_period' => 1,
            'status' => 'draft',
        ]);

        $this->expectException(\DomainException::class);

        app(PayrollComputationService::class)->computeEmployeePayrollItem($run, $employee);
    }

    public function test_compute_employee_payroll_item_does_not_double_amortize_loans(): void
    {
        $employee = Employee::create([
            'entity_id' => $this->entity->id,
            'employee_number' => 'EMP-TEST-003',
            'first_name' => 'Pedro',
            'last_name' => 'Reyes',
            'birthdate' => '1995-01-01',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => today(),
            'employment_status' => 'regular',
            'basic_salary' => 30000,
        ]);

        SalaryStructure::create([
            'employee_id' => $employee->id,
            'basic_salary' => 30000,
            'pay_frequency' => 'semi-monthly',
            'payment_method' => 'bank_transfer',
            'daily_rate' => 1379.31,
            'hourly_rate' => 172.41,
            'effective_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $loan = EmployeeLoan::create([
            'employee_id' => $employee->id,
            'entity_id' => $this->entity->id,
            'loan_type' => 'company_loan',
            'principal_amount' => 10000,
            'balance_remaining' => 10000,
            'monthly_amortization' => 2000,
            'amortization_per_cutoff' => 1000,
            'term_months' => 5,
            'total_installments' => 10,
            'remaining_installments' => 10,
            'start_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Approved Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'year' => 2026,
            'month' => 12,
            'cutoff_period' => 1,
            'status' => 'approved',
            'loans_amortized' => false,
        ]);

        $service = app(PayrollComputationService::class);
        $service->computeEmployeePayrollItem($run, $employee);
        $service->computeEmployeePayrollItem($run, $employee);

        $this->assertTrue((bool) $run->fresh()->loans_amortized);
        $this->assertSame('9000.00', number_format((float) $loan->fresh()->balance_remaining, 2, '.', ''));
    }

    public function test_bank_export_handles_soft_deleted_employee_without_crashing(): void
    {
        $employee = Employee::create([
            'entity_id' => $this->entity->id,
            'employee_number' => 'EMP-DEL-001',
            'first_name' => 'Deleted',
            'last_name' => 'Staff',
            'birthdate' => '1995-01-01',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => today(),
            'employment_status' => 'resigned',
            'basic_salary' => 25000,
        ]);

        $run = PayrollRun::create([
            'entity_id' => $this->entity->id,
            'name' => 'Archive Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'year' => 2026,
            'month' => 12,
            'cutoff_period' => 1,
            'status' => 'approved',
        ]);

        SalaryStructure::create([
            'employee_id' => $employee->id,
            'basic_salary' => 25000,
            'pay_frequency' => 'semi-monthly',
            'payment_method' => 'bank_transfer',
            'bank_name' => 'BDO',
            'bank_account_number' => '1234567890',
            'daily_rate' => 1149.43,
            'hourly_rate' => 143.68,
            'effective_date' => '2026-01-01',
            'is_active' => true,
        ]);

        app(PayrollComputationService::class)->computeEmployeePayrollItem($run, $employee);

        $employee->delete();

        $response = app(BankExportService::class)->exportPayrollRunCsv($run);

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString('EMP-DEL-001', $csv);
        $this->assertStringContainsString('Deleted', $csv);
    }

    public function test_entity_hides_passkey_and_statutory_numbers_on_serialization(): void
    {
        $entity = Entity::factory()->create([
            'passkey' => 'SECRET-PASSKEY',
            'tin' => '000-111-222-333',
            'sss_employer_number' => '03-9999999-1',
        ]);

        $serialized = $entity->toArray();

        $this->assertArrayNotHasKey('passkey', $serialized);
        $this->assertArrayNotHasKey('tin', $serialized);
        $this->assertArrayNotHasKey('sss_employer_number', $serialized);
        $this->assertArrayNotHasKey('philhealth_employer_number', $serialized);
        $this->assertArrayNotHasKey('pagibig_employer_number', $serialized);
    }

    public function test_report_export_service_forbids_employee_role(): void
    {
        $employeeUser = User::factory()->create(['entity_id' => $this->entity->id]);
        $employeeUser->assignRole(RoleName::Employee->value);

        $this->actingAs($employeeUser);

        $this->expectException(HttpException::class);

        app(ReportExportService::class)->exportHeadcountReport();
    }
}
