<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\Entity;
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
}
