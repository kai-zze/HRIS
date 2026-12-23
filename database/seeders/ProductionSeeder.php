<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\PagibigSetting;
use App\Models\PhilhealthSetting;
use App\Models\SssContributionBracket;
use App\Models\User;
use App\Models\WithholdingTaxBracket;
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

        $statutoryTablesAreEmpty = SssContributionBracket::query()->doesntExist()
            && PhilhealthSetting::query()->doesntExist()
            && PagibigSetting::query()->doesntExist()
            && WithholdingTaxBracket::query()->doesntExist();

        if ($statutoryTablesAreEmpty) {
            $this->call(StatutoryTablesSeeder::class);
        }

        $this->seedInitialAccounts();
    }

    private function seedInitialAccounts(): void
    {
        if (User::query()->exists()) {
            return;
        }

        $ownerEmail = trim((string) env('INITIAL_OWNER_EMAIL', ''));
        $ownerPassword = (string) env('INITIAL_OWNER_PASSWORD', '');

        if ($ownerEmail !== '' && $ownerPassword !== '') {
            $owner = User::query()->create([
                'entity_id' => null,
                'name' => trim((string) env('INITIAL_OWNER_NAME', 'Super Admin')) ?: 'Super Admin',
                'email' => $ownerEmail,
                'password' => Hash::make($ownerPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $owner->syncRoles([RoleName::Owner->value]);
        }

        $hrEmail = trim((string) env('INITIAL_HR_EMAIL', ''));
        $hrPassword = (string) env('INITIAL_HR_PASSWORD', '');

        if ($hrEmail !== '' && $hrPassword !== '') {
            $hr = User::query()->create([
                'entity_id' => null,
                'name' => trim((string) env('INITIAL_HR_NAME', 'Human Resource')) ?: 'Human Resource',
                'email' => $hrEmail,
                'password' => Hash::make($hrPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $hr->syncRoles([RoleName::HrAdmin->value]);
        }
    }
}
