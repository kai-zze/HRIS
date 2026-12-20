<?php

namespace Tests\Feature;

use App\Enums\EntityCode;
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
use App\Models\Department;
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

    public function test_owner_role_and_user_are_seeded_with_full_access_permissions(): void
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
        $this->assertTrue($owner->isOwner());
        $this->assertTrue($owner->isSuperAdmin());
        $this->assertTrue($owner->hasGroupWideAccess());

        $legacyAdmin = User::query()->where('email', 'superadmin@km100group.ph')->firstOrFail();
        $this->assertTrue($legacyAdmin->hasRole(RoleName::Owner->value));

        $this->assertDatabaseMissing('roles', ['name' => 'Super Admin']);

        $role = Role::query()->where('name', RoleName::Owner->value)->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('entities.create'));
        $this->assertTrue($role->hasPermissionTo('entities.update'));
        $this->assertTrue($role->hasPermissionTo('entities.delete'));
        $this->assertTrue($role->hasPermissionTo('employees.create'));
        $this->assertTrue($role->hasPermissionTo('employees.update'));
        $this->assertTrue($role->hasPermissionTo('employees.delete'));
        $this->assertTrue($role->hasPermissionTo('users.delete'));
        $this->assertTrue($role->hasPermissionTo('roles.manage'));
    }

    public function test_owner_has_group_wide_access_and_full_management_authorization(): void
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

        $this->assertTrue($owner->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue(app(EntityContextService::class)->canSwitchEntities($owner));

        $this->assertTrue(Gate::forUser($owner)->allows('view-all-entities'));
        $this->assertTrue(Gate::forUser($owner)->allows('switch-entity'));
        $this->assertTrue(Gate::forUser($owner)->allows('view-cross-entity-reports'));
        $this->assertTrue(Gate::forUser($owner)->allows('view-entity-dashboard'));
        $this->assertTrue(Gate::forUser($owner)->allows('manage-users-cross-entity'));
        $this->assertTrue(Gate::forUser($owner)->allows('manage-entity-settings'));

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', Entity::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $entity));
        $this->assertTrue(Gate::forUser($owner)->allows('create', Entity::class));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $entity));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $entity));

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', Employee::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $employee));
        $this->assertTrue(Gate::forUser($owner)->allows('create', Employee::class));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $employee));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $employee));

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', PayrollRun::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $payrollRun));
        $this->assertTrue(Gate::forUser($owner)->allows('create', PayrollRun::class));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $payrollRun));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $payrollRun));
    }

    public function test_owner_can_access_all_admin_pages_and_resources(): void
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
        $this->assertTrue(SystemSettings::canAccess());
        $this->assertTrue(Attendance::canAccess());
        $this->assertTrue(MonthlyPayrollExpensesChartWidget::canView());
        $this->assertTrue(EntityResource::canViewAny());
        $this->assertTrue(EmployeeResource::canViewAny());
        $this->assertTrue(PayrollRunResource::canViewAny());
        $this->assertTrue(DailyTimeRecordResource::canAccess());
        $this->assertTrue(EmployeePerformanceRankingResource::canAccess());
        $this->assertTrue(LeaveRequestResource::canAccess());
        $this->assertTrue(UserResource::canViewAny());
        $this->assertTrue(RoleResource::canViewAny());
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

        $this->get(Dashboard::getUrl())->assertOk();
        $this->get(ReportsCenter::getUrl())->assertOk();
        $this->get(SystemSettings::getUrl())->assertOk();
        $this->get(EntityResource::getUrl('index'))->assertOk();
        $this->get(EntityResource::getUrl('view', ['record' => $entity]))->assertOk();
        $this->get(EmployeeResource::getUrl('index'))->assertOk();
        $this->get(EmployeeResource::getUrl('view', ['record' => $employee]))->assertOk();
        $this->get(PayrollRunResource::getUrl('index'))->assertOk();
        $this->get(PayrollRunResource::getUrl('view', ['record' => $payrollRun]))->assertOk();
        $this->get(UserResource::getUrl('index'))->assertOk();
        $this->get(RoleResource::getUrl('index'))->assertOk();
    }

    public function test_owner_selected_entity_persists_across_admin_navigation(): void
    {
        $this->seed([
            EntitySeeder::class,
            DepartmentPositionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@km100group.ph')->firstOrFail();
        $entity = Entity::query()->where('code', EntityCode::RedGoose->value)->firstOrFail();

        $this->actingAs($owner);
        $this->withSession([EntityContextService::SESSION_KEY => $entity->id]);

        $this->get(Dashboard::getUrl())->assertOk();
        $this->get(ReportsCenter::getUrl())->assertOk();
        $this->get(EmployeeResource::getUrl('index'))->assertOk();

        $this->assertSame($entity->id, session(EntityContextService::SESSION_KEY));

        $this->startSession();
        $this->actingAs($owner);

        $this->assertSame([$entity->id], Department::query()->pluck('entity_id')->unique()->all());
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
