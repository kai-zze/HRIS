<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Pages\Attendance;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ReportsCenter;
use App\Filament\Pages\SystemSettings;
use App\Filament\Resources\DailyTimeRecords\DailyTimeRecordResource;
use App\Filament\Resources\EmployeePerformanceRankings\EmployeePerformanceRankingResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Entities\EntityResource;
use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use App\Filament\Resources\PayrollRuns\PayrollRunResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\MonthlyPayrollExpensesChartWidget;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use App\Services\EntityContextService;
use Database\Seeders\DepartmentPositionSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\EntitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_role_and_user_are_seeded_with_readonly_permissions(): void
    {
        $this->seed([
            EntitySeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);

        $this->assertSame('Owner', RoleName::Owner->value);

        $owner = User::query()->where('email', 'owner@km100group.ph')->first();
        $this->assertInstanceOf(User::class, $owner);
        $this->assertNull($owner->entity_id);
        $this->assertTrue($owner->is_active);
        $this->assertTrue($owner->hasRole(RoleName::Owner->value));
        $this->assertFalse($owner->hasRole(RoleName::SuperAdmin->value));

        $role = Role::query()->where('name', RoleName::Owner->value)->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('entities.view'));
        $this->assertTrue($role->hasPermissionTo('employees.view'));
        $this->assertFalse($role->hasPermissionTo('entities.create'));
        $this->assertFalse($role->hasPermissionTo('employees.create'));
        $this->assertFalse($role->hasPermissionTo('employees.update'));
        $this->assertFalse($role->hasPermissionTo('employees.delete'));
        $this->assertFalse($role->hasPermissionTo('roles.manage'));
    }

    public function test_owner_can_access_admin_panel_and_switch_entities(): void
    {
        $this->seed([
            EntitySeeder::class,
            DepartmentPositionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $totalEmployees = Employee::withoutGlobalScopes()->count();
        $this->assertGreaterThan(10, $totalEmployees);

        $this->actingAs($owner);

        $this->assertTrue($owner->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue($owner->isOwner());
        $this->assertTrue($owner->hasGroupWideAccess());
        $this->assertFalse($owner->isSuperAdmin());

        $this->assertTrue(app(EntityContextService::class)->canSwitchEntities($owner));

        $this->assertTrue(Gate::forUser($owner)->allows('view-all-entities'));
        $this->assertTrue(Gate::forUser($owner)->allows('switch-entity'));
        $this->assertTrue(Gate::forUser($owner)->allows('view-cross-entity-reports'));
        $this->assertTrue(Gate::forUser($owner)->allows('view-entity-dashboard'));
        $this->assertFalse(Gate::forUser($owner)->allows('manage-users-cross-entity'));
        $this->assertFalse(Gate::forUser($owner)->allows('manage-entity-settings'));

        $this->assertSame($totalEmployees, Employee::query()->count());
    }

    public function test_owner_has_readonly_access_to_entities_employees_and_payroll_runs(): void
    {
        $this->seed([
            EntitySeeder::class,
            DepartmentPositionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $entity = Entity::query()->firstOrFail();
        $employee = Employee::withoutGlobalScopes()->firstOrFail();
        $payrollRun = PayrollRun::withoutGlobalScopes()->create([
            'entity_id' => $entity->id,
            'name' => 'Test Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'status' => 'draft',
        ]);

        $this->actingAs($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', Entity::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $entity));
        $this->assertFalse(Gate::forUser($owner)->allows('create', Entity::class));
        $this->assertFalse(Gate::forUser($owner)->allows('update', $entity));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $entity));

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', Employee::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $employee));
        $this->assertFalse(Gate::forUser($owner)->allows('create', Employee::class));
        $this->assertFalse(Gate::forUser($owner)->allows('update', $employee));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $employee));

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', PayrollRun::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $payrollRun));
        $this->assertFalse(Gate::forUser($owner)->allows('create', PayrollRun::class));
        $this->assertFalse(Gate::forUser($owner)->allows('update', $payrollRun));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $payrollRun));

        $this->assertTrue(EntityResource::shouldRegisterNavigation());
        $this->assertSame(Entity::query()->count(), EntityResource::getEloquentQuery()->count());
        $this->assertSame(Employee::withoutGlobalScopes()->count(), EmployeeResource::getEloquentQuery()->count());
        $this->assertSame(1, PayrollRunResource::getEloquentQuery()->count());
    }

    public function test_owner_sees_focused_executive_pages_and_cannot_access_operational_or_system_pages(): void
    {
        $this->seed([
            EntitySeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $this->actingAs($owner);

        $this->assertTrue(Dashboard::canAccess());
        $this->assertTrue(ReportsCenter::canAccess());
        $this->assertTrue(MonthlyPayrollExpensesChartWidget::canView());
        $this->assertTrue(EntityResource::canViewAny());
        $this->assertTrue(EmployeeResource::canViewAny());
        $this->assertTrue(PayrollRunResource::canViewAny());

        $this->assertFalse(SystemSettings::canAccess());
        $this->assertFalse(Attendance::canAccess());
        $this->assertFalse(DailyTimeRecordResource::canAccess());
        $this->assertFalse(EmployeePerformanceRankingResource::canAccess());
        $this->assertFalse(LeaveRequestResource::canAccess());
        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(RoleResource::canViewAny());
    }

    public function test_owner_http_routes_work_end_to_end(): void
    {
        $this->seed([
            EntitySeeder::class,
            DepartmentPositionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $entity = Entity::query()->firstOrFail();
        $employee = Employee::withoutGlobalScopes()->firstOrFail();
        $payrollRun = PayrollRun::withoutGlobalScopes()->create([
            'entity_id' => $entity->id,
            'name' => 'Test Cutoff',
            'cutoff_start' => '2026-12-01',
            'cutoff_end' => '2026-12-15',
            'payout_date' => '2026-12-20',
            'status' => 'draft',
        ]);

        $this->actingAs($owner);

        // Allowed read-only executive pages
        $this->get(Dashboard::getUrl())->assertOk();
        $this->get(ReportsCenter::getUrl())->assertOk();
        $this->get(EntityResource::getUrl('index'))->assertOk();
        $this->get(EntityResource::getUrl('view', ['record' => $entity]))->assertOk();
        $this->get(EmployeeResource::getUrl('index'))->assertOk()->assertDontSeeText('No employees found in current scope');
        $this->get(EmployeeResource::getUrl('view', ['record' => $employee]))->assertOk();
        $this->get(PayrollRunResource::getUrl('index'))->assertOk();
        $this->get(PayrollRunResource::getUrl('view', ['record' => $payrollRun]))->assertOk();

        // Blocked create/edit/system routes
        $this->get(EmployeeResource::getUrl('create'))->assertForbidden();
        $this->get(EmployeeResource::getUrl('edit', ['record' => $employee]))->assertForbidden();
        $this->get(SystemSettings::getUrl())->assertForbidden();
        $this->get(UserResource::getUrl('index'))->assertForbidden();
        $this->get(RoleResource::getUrl('index'))->assertForbidden();
    }

    public function test_unlinked_owner_cannot_access_employee_portal_and_can_use_own_profile_avatar(): void
    {
        $this->seed([
            EntitySeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $this->actingAs($owner);

        $this->assertFalse($owner->canAccessPanel(Filament::getPanel('portal')));
        $this->get('/portal')->assertForbidden();
        $this->get('/admin/profile')->assertOk()->assertSee('Profile Picture');

        Storage::fake('public');
        Storage::disk('public')->put('user-avatars/owner.png', 'fake-image');
        $owner->update(['avatar_path' => 'user-avatars/owner.png']);

        $this->assertStringContainsString('storage/user-avatars/owner.png', (string) $owner->fresh()->getFilamentAvatarUrl());
    }
}
