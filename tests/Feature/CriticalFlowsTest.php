<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\LeaveBalanceService;
use App\Services\PayrollComputationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CriticalFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_hr_admin_is_strictly_isolated_to_their_own_entity(): void
    {
        $entities = Entity::query()->orderBy('id')->take(2)->get();
        $this->assertCount(2, $entities);

        [$entityA, $entityB] = [$entities[0], $entities[1]];

        $hrAdminA = User::query()
            ->where('entity_id', $entityA->id)
            ->role(RoleName::HrAdmin->value)
            ->firstOrFail();

        $this->actingAs($hrAdminA);

        $visibleEmployees = EmployeeResource::getEloquentQuery()->get();
        $this->assertNotEmpty($visibleEmployees);
        $this->assertTrue($visibleEmployees->every(fn (Employee $e): bool => $e->entity_id === $entityA->id));

        $entityBEmployeeIds = Employee::withoutGlobalScopes()
            ->where('entity_id', $entityB->id)
            ->pluck('id');

        $this->assertNotEmpty($entityBEmployeeIds);
        $this->assertEmpty($visibleEmployees->whereIn('id', $entityBEmployeeIds));

        $visiblePayrollRuns = PayrollRun::query()->get();
        $this->assertTrue($visiblePayrollRuns->every(fn (PayrollRun $run): bool => $run->entity_id === $entityA->id));
    }

    public function test_hr_admin_can_provision_employee_portal_account(): void
    {
        $entity = Entity::query()->firstOrFail();

        $employee = Employee::withoutGlobalScopes()->create([
            'entity_id' => $entity->id,
            'employee_number' => 'EMP-99999',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan.provisioned@km100group.ph',
            'birthdate' => '1995-05-15',
            'sex' => 'male',
            'date_hired' => '2026-01-15',
            'employment_status' => 'regular',
            'user_id' => null,
        ]);

        $user = $employee->provisionPortalAccount('juan.provisioned@km100group.ph', 'SecretPass123!');

        $employee->refresh();

        $this->assertSame($user->id, $employee->user_id);
        $this->assertSame($entity->id, $user->entity_id);
        $this->assertTrue($user->hasRole(RoleName::Employee->value));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('SecretPass123!', $user->password));
    }

    public function test_leave_and_overtime_approval_flows(): void
    {
        $employee = Employee::withoutGlobalScopes()->firstOrFail();
        $hrAdmin = User::query()
            ->where('entity_id', $employee->entity_id)
            ->role(RoleName::HrAdmin->value)
            ->firstOrFail();

        $this->actingAs($hrAdmin);

        $leaveType = LeaveType::withoutGlobalScopes()
            ->where('entity_id', $employee->entity_id)
            ->first()
            ?? LeaveType::withoutGlobalScopes()->first()
            ?? LeaveType::withoutGlobalScopes()->create([
                'entity_id' => $employee->entity_id,
                'name' => 'Vacation Leave',
                'code' => 'VL',
                'default_days_per_year' => 15,
                'is_paid' => true,
            ]);
        $leaveService = app(LeaveBalanceService::class);
        $leaveService->allocateYearlyCredits($employee, 2026);

        $usedBefore = (float) LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('year', 2026)
            ->value('used_days');

        $leaveRequest = LeaveRequest::query()->create([
            'entity_id' => $employee->entity_id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'number_of_days' => 1.0,
            'reason' => 'Personal errand',
            'status' => 'pending',
        ]);

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => $hrAdmin->id,
            'approved_at' => now(),
        ]);
        $leaveService->deductBalance($leaveRequest);

        $usedAfter = (float) LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('year', 2026)
            ->value('used_days');

        $this->assertSame('approved', $leaveRequest->fresh()->status->value ?? $leaveRequest->fresh()->status);
        $this->assertSame($usedBefore + 1.0, $usedAfter);

        $overtime = OvertimeRequest::query()->create([
            'employee_id' => $employee->id,
            'overtime_date' => '2026-12-11',
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'hours_requested' => 2.0,
            'purpose' => 'Month-end closing',
            'status' => 'pending',
        ]);

        $overtime->update([
            'status' => 'approved',
            'hr_id' => $hrAdmin->id,
            'hr_action_at' => now(),
        ]);

        $this->assertSame('approved', $overtime->fresh()->status->value ?? $overtime->fresh()->status);
        $this->assertSame($hrAdmin->id, $overtime->fresh()->hr_id);
    }

    public function test_payroll_statutory_contributions_calculation(): void
    {
        $service = app(PayrollComputationService::class);
        $statutory = $service->calculateStatutoryContributions(25000.00);

        $this->assertSame(900.00, (float) $statutory['sss_ee']);
        $this->assertSame(225.00, (float) $statutory['sss_wisp_ee']);
        $this->assertSame(625.00, (float) $statutory['philhealth_ee']);
        $this->assertSame(200.00, (float) $statutory['pagibig_ee']);
    }
}
