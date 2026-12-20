<?php

namespace Database\Seeders;

use App\Models\PagibigSetting;
use App\Models\PhilhealthSetting;
use App\Models\SssContributionBracket;
use App\Models\WithholdingTaxBracket;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $statutoryTablesAreEmpty = SssContributionBracket::query()->doesntExist()
            && PhilhealthSetting::query()->doesntExist()
            && PagibigSetting::query()->doesntExist()
            && WithholdingTaxBracket::query()->doesntExist();

        if ($statutoryTablesAreEmpty) {
            $this->call(StatutoryTablesSeeder::class);
        }
    }
}
