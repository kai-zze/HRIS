<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->call(ProductionSeeder::class);

            return;
        }

        $this->call([
            RolePermissionSeeder::class,
            EntitySeeder::class,
            DepartmentPositionSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
            TimeAttendanceLeaveSeeder::class,
            AnnouncementSeeder::class,
            Phase5RecruitmentPerformanceDisciplineTrainingSeeder::class,
            DisciplinaryRecordSeeder::class,
            StatutoryTablesSeeder::class,
            PayrollSeeder::class,
        ]);
    }
}
