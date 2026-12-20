<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'entities.view',
            'entities.create',
            'entities.update',
            'entities.delete',

            'departments.view',
            'departments.create',
            'departments.update',
            'departments.delete',

            'positions.view',
            'positions.create',
            'positions.update',
            'positions.delete',

            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'employees.view',
            'employees.create',
            'employees.update',
            'employees.delete',

            'roles.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $owner = Role::findOrCreate(RoleName::Owner->value, 'web');
        $owner->syncPermissions($permissions);

        $legacySuperAdmin = Role::query()
            ->where('name', 'Super Admin')
            ->where('guard_name', 'web')
            ->first();

        if ($legacySuperAdmin) {
            foreach ($legacySuperAdmin->users()->get() as $user) {
                $user->assignRole($owner->name);
            }

            $legacySuperAdmin->delete();
        }

        $hrAdmin = Role::findOrCreate(RoleName::HrAdmin->value, 'web');
        $hrAdmin->syncPermissions([
            'entities.view',
            'entities.update',
            'departments.view',
            'departments.create',
            'departments.update',
            'departments.delete',
            'positions.view',
            'positions.create',
            'positions.update',
            'positions.delete',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.delete',
        ]);

        Role::query()->where('name', 'Manager')->delete();

        $employee = Role::findOrCreate(RoleName::Employee->value, 'web');
        $employee->syncPermissions([]);

        $kiosk = Role::findOrCreate(RoleName::AttendanceKiosk->value, 'web');
        $kiosk->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
