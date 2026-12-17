<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\RoleName;
use App\Filament\Resources\Users\UserResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use App\Services\EntityContextService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class Phase1MultiEntityIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Entity $entityA;

    private Entity $entityB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->entityA = Entity::create([
            'code' => 'ENTA',
            'name' => 'Entity Alpha Corp.',
            'short_name' => 'Alpha',
            'is_active' => true,
        ]);

        $this->entityB = Entity::create([
            'code' => 'ENTB',
            'name' => 'Entity Beta Inc.',
            'short_name' => 'Beta',
            'is_active' => true,
        ]);
    }

    public function test_group_wide_hr_admin_can_access_policies_user_resource_and_id_card_service_across_entities(): void
    {
        $groupHr = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $groupHr->assignRole(RoleName::HrAdmin->value);

        $superAdmin = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $superAdmin->assignRole(RoleName::SuperAdmin->value);

        $userA = User::factory()->create(['entity_id' => $this->entityA->id, 'is_active' => true]);
        $userB = User::factory()->create(['entity_id' => $this->entityB->id, 'is_active' => true]);

        $deptA = Department::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'code' => 'HR-A',
            'name' => 'HR Alpha',
            'is_active' => true,
        ]);
        $deptB = Department::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'code' => 'HR-B',
            'name' => 'HR Beta',
            'is_active' => true,
        ]);

        $posA = Position::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'department_id' => $deptA->id,
            'code' => 'SPEC-A',
            'title' => 'Specialist Alpha',
            'is_active' => true,
        ]);
        $posB = Position::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'department_id' => $deptB->id,
            'code' => 'SPEC-B',
            'title' => 'Specialist Beta',
            'is_active' => true,
        ]);

        $leaveA = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'code' => 'VLA',
            'name' => 'VL Alpha',
            'is_paid' => true,
            'default_credit_days' => 15,
            'is_active' => true,
        ]);
        $leaveB = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'code' => 'VLB',
            'name' => 'VL Beta',
            'is_paid' => true,
            'default_credit_days' => 15,
            'is_active' => true,
        ]);

        $empA = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entityA->id,
            'employee_number' => 'ENTA-2026-0001',
            'first_name' => 'Alice',
            'last_name' => 'Alpha',
            'birthdate' => '1994-01-01',
            'sex' => 'female',
            'date_hired' => '2025-01-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);
        $empB = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entityB->id,
            'employee_number' => 'ENTB-2026-0001',
            'first_name' => 'Bob',
            'last_name' => 'Beta',
            'birthdate' => '1994-02-02',
            'sex' => 'male',
            'date_hired' => '2025-01-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        $runA = PayrollRun::withoutGlobalScopes()->create([
            'entity_id' => $this->entityA->id,
            'name' => 'Alpha Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'status' => 'draft',
        ]);
        $runB = PayrollRun::withoutGlobalScopes()->create([
            'entity_id' => $this->entityB->id,
            'name' => 'Beta Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'status' => 'draft',
        ]);

        $this->actingAs($groupHr);

        $gate = Gate::forUser($groupHr);

        // EmployeePolicy
        $this->assertTrue($gate->allows('view', $empA));
        $this->assertTrue($gate->allows('update', $empB));

        // PayrollRunPolicy
        $this->assertTrue($gate->allows('view', $runA));
        $this->assertTrue($gate->allows('update', $runB));

        // DepartmentPolicy & PositionPolicy
        $this->assertTrue($gate->allows('view', $deptA));
        $this->assertTrue($gate->allows('update', $deptB));
        $this->assertTrue($gate->allows('view', $posA));
        $this->assertTrue($gate->allows('update', $posB));

        // LeaveTypePolicy
        $this->assertTrue($gate->allows('view', $leaveA));
        $this->assertTrue($gate->allows('update', $leaveB));

        // UserResource::getEloquentQuery() sees both entities' users, excluding SuperAdmin
        $visibleUserIds = UserResource::getEloquentQuery()->pluck('id')->all();
        $this->assertContains($userA->id, $visibleUserIds);
        $this->assertContains($userB->id, $visibleUserIds);
        $this->assertNotContains($superAdmin->id, $visibleUserIds);

        // EmployeeIdCardService::canManage()
        $idService = app(EmployeeIdCardService::class);
        $this->assertTrue($idService->canManage($groupHr, $empA));
        $this->assertTrue($idService->canManage($groupHr, $empB));
    }

    public function test_entity_scope_includes_global_null_records_for_holiday_and_leave_type(): void
    {
        $hrA = User::factory()->create([
            'entity_id' => $this->entityA->id,
            'is_active' => true,
        ]);
        $hrA->assignRole(RoleName::HrAdmin->value);

        $globalHoliday = Holiday::withoutEntityScope()->create([
            'entity_id' => null,
            'name' => 'National Heroes Day',
            'holiday_date' => '2026-08-31',
            'type' => 'regular',
            'is_recurring' => true,
        ]);
        $entityAHoliday = Holiday::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'name' => 'Alpha Foundation Day',
            'holiday_date' => '2026-09-10',
            'type' => 'special_non_working',
            'is_recurring' => false,
        ]);
        $entityBHoliday = Holiday::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'name' => 'Beta Foundation Day',
            'holiday_date' => '2026-09-15',
            'type' => 'special_non_working',
            'is_recurring' => false,
        ]);

        $globalLeave = LeaveType::withoutEntityScope()->create([
            'entity_id' => null,
            'code' => 'VL-GLOBAL',
            'name' => 'Standard Vacation Leave',
            'is_paid' => true,
            'default_credit_days' => 15,
            'is_active' => true,
        ]);
        $entityALeave = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'code' => 'VL-A',
            'name' => 'Alpha Leave',
            'is_paid' => true,
            'default_credit_days' => 10,
            'is_active' => true,
        ]);
        $entityBLeave = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'code' => 'VL-B',
            'name' => 'Beta Leave',
            'is_paid' => true,
            'default_credit_days' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($hrA);

        $visibleHolidayIds = Holiday::query()->pluck('id')->all();
        $this->assertContains($globalHoliday->id, $visibleHolidayIds);
        $this->assertContains($entityAHoliday->id, $visibleHolidayIds);
        $this->assertNotContains($entityBHoliday->id, $visibleHolidayIds);

        $visibleLeaveIds = LeaveType::query()->pluck('id')->all();
        $this->assertContains($globalLeave->id, $visibleLeaveIds);
        $this->assertContains($entityALeave->id, $visibleLeaveIds);
        $this->assertNotContains($entityBLeave->id, $visibleLeaveIds);

        $this->assertTrue(Gate::forUser($hrA)->allows('view', $globalLeave));
        $this->assertFalse(Gate::forUser($hrA)->allows('view', $entityBLeave));
    }

    public function test_cached_active_rows_do_not_leak_across_entities_when_context_switches(): void
    {
        Cache::flush();

        $deptA = Department::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'code' => 'OPS-A',
            'name' => 'Operations Alpha',
            'is_active' => true,
        ]);
        $deptB = Department::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'code' => 'OPS-B',
            'name' => 'Operations Beta',
            'is_active' => true,
        ]);

        $posA = Position::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'department_id' => $deptA->id,
            'code' => 'DEV-A',
            'title' => 'Developer Alpha',
            'is_active' => true,
        ]);
        $posB = Position::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'department_id' => $deptB->id,
            'code' => 'DEV-B',
            'title' => 'Developer Beta',
            'is_active' => true,
        ]);

        $leaveA = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityA->id,
            'code' => 'SL-A',
            'name' => 'Sick Alpha',
            'is_paid' => true,
            'default_credit_days' => 10,
            'is_active' => true,
        ]);
        $leaveB = LeaveType::withoutEntityScope()->create([
            'entity_id' => $this->entityB->id,
            'code' => 'SL-B',
            'name' => 'Sick Beta',
            'is_paid' => true,
            'default_credit_days' => 10,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create(['entity_id' => null, 'is_active' => true]);
        $superAdmin->assignRole(RoleName::SuperAdmin->value);

        $this->actingAs($superAdmin);
        $this->startSession();

        $context = app(EntityContextService::class);

        // Warm caches under Entity A
        $context->setActiveEntity($this->entityA->id);
        $this->assertSame([$deptA->id], array_column(Department::cachedActiveRows(), 'id'));
        $this->assertSame([$posA->id], array_column(Position::cachedActiveRows(), 'id'));
        $this->assertSame([$leaveA->id], array_column(LeaveType::cachedActiveRows(), 'id'));

        // Switch to Entity B and verify caches do not return Entity A rows
        $context->setActiveEntity($this->entityB->id);
        $this->assertSame([$deptB->id], array_column(Department::cachedActiveRows(), 'id'));
        $this->assertSame([$posB->id], array_column(Position::cachedActiveRows(), 'id'));
        $this->assertSame([$leaveB->id], array_column(LeaveType::cachedActiveRows(), 'id'));
    }

    public function test_user_employee_profile_email_fallback_does_not_cross_match_other_entity(): void
    {
        Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entityB->id,
            'user_id' => null,
            'employee_number' => 'ENTB-2026-0099',
            'first_name' => 'Shared',
            'last_name' => 'Email',
            'email' => 'shared.person@km100group.ph',
            'birthdate' => '1993-04-12',
            'sex' => 'female',
            'date_hired' => '2025-01-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        $userInEntityA = User::factory()->create([
            'entity_id' => $this->entityA->id,
            'email' => 'shared.person@km100group.ph',
            'is_active' => true,
        ]);

        $this->assertNull($userInEntityA->employeeProfile());

        $empInEntityA = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entityA->id,
            'user_id' => null,
            'employee_number' => 'ENTA-2026-0099',
            'first_name' => 'Shared',
            'last_name' => 'Alpha',
            'email' => 'shared.person@km100group.ph',
            'birthdate' => '1993-04-12',
            'sex' => 'female',
            'date_hired' => '2025-01-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        $freshUserA = $userInEntityA->fresh();
        $resolved = $freshUserA->employeeProfile();
        $this->assertNotNull($resolved);
        $this->assertSame($empInEntityA->id, $resolved->id);
        $this->assertSame($this->entityA->id, $resolved->entity_id);
    }
}
