<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Entity;
use App\Models\LeaveType;
use App\Models\PagibigSetting;
use App\Models\PhilhealthSetting;
use App\Models\SssContributionBracket;
use App\Models\User;
use App\Models\WithholdingTaxBracket;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (Entity::query()->doesntExist()) {
            $this->call(EntitySeeder::class);
        }

        if (Department::query()->doesntExist()) {
            $this->call(DepartmentPositionSeeder::class);
        }

        $this->seedDefaultWorkSchedules();
        $this->seedDefaultLeaveTypes();

        $statutoryTablesAreEmpty = SssContributionBracket::query()->doesntExist()
            && PhilhealthSetting::query()->doesntExist()
            && PagibigSetting::query()->doesntExist()
            && WithholdingTaxBracket::query()->doesntExist();

        if ($statutoryTablesAreEmpty) {
            $this->call(StatutoryTablesSeeder::class);
        }

        $this->seedInitialAccounts();
    }

    private function seedDefaultWorkSchedules(): void
    {
        if (WorkSchedule::withoutGlobalScopes()->exists()) {
            return;
        }

        foreach (Entity::query()->get() as $entity) {
            WorkSchedule::withoutGlobalScopes()->firstOrCreate(
                ['entity_id' => $entity->id, 'name' => "{$entity->short_name} Regular Day Shift"],
                [
                    'time_in' => '08:00:00',
                    'time_out' => '17:00:00',
                    'break_minutes' => 60,
                    'grace_period_minutes' => 15,
                    'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                    'is_default' => true,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedDefaultLeaveTypes(): void
    {
        if (LeaveType::withoutEntityScope()->exists()) {
            return;
        }

        $leaveTypes = [
            ['code' => 'VL', 'name' => 'Vacation Leave', 'credits' => 15, 'paid' => true, 'convertible' => true],
            ['code' => 'SL', 'name' => 'Sick Leave', 'credits' => 15, 'paid' => true, 'convertible' => true],
            ['code' => 'EL', 'name' => 'Emergency / Personal Leave', 'credits' => 5, 'paid' => true, 'convertible' => false],
            ['code' => 'ML', 'name' => 'Maternity Leave (RA 11210)', 'credits' => 105, 'paid' => true, 'convertible' => false],
            ['code' => 'PL', 'name' => 'Paternity Leave (RA 8187)', 'credits' => 7, 'paid' => true, 'convertible' => false],
            ['code' => 'SPL', 'name' => 'Solo Parent Leave (RA 8972)', 'credits' => 7, 'paid' => true, 'convertible' => false],
            ['code' => 'VAWC', 'name' => 'Battered Woman Leave (RA 9262)', 'credits' => 10, 'paid' => true, 'convertible' => false],
        ];

        foreach ($leaveTypes as $lt) {
            LeaveType::withoutEntityScope()->firstOrCreate(
                ['code' => $lt['code']],
                [
                    'name' => $lt['name'],
                    'default_credit_days' => $lt['credits'],
                    'is_paid' => $lt['paid'],
                    'is_convertible_to_cash' => $lt['convertible'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedInitialAccounts(): void
    {
        if (User::query()->exists()) {
            return;
        }

        $ownerEmail = trim((string) config('hris.initial_owner_email', ''));
        $ownerPassword = (string) config('hris.initial_owner_password', '');

        if ($ownerEmail !== '' && $ownerPassword !== '') {
            $owner = User::query()->create([
                'entity_id' => null,
                'name' => trim((string) config('hris.initial_owner_name', 'Super Admin')) ?: 'Super Admin',
                'email' => $ownerEmail,
                'password' => Hash::make($ownerPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $owner->syncRoles([RoleName::Owner->value]);
        }

        $hrEmail = trim((string) config('hris.initial_hr_email', ''));
        $hrPassword = (string) config('hris.initial_hr_password', '');

        if ($hrEmail !== '' && $hrPassword !== '') {
            $hr = User::query()->create([
                'entity_id' => null,
                'name' => trim((string) config('hris.initial_hr_name', 'Human Resource')) ?: 'Human Resource',
                'email' => $hrEmail,
                'password' => Hash::make($hrPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $hr->syncRoles([RoleName::HrAdmin->value]);
        }
    }
}
