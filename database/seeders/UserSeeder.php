<?php

namespace Database\Seeders;

use App\Enums\EntityCode;
use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('UserSeeder creates demo accounts and must not run in production.');
        }

        $password = Hash::make('Password123!');

        // 1. Group Owners (system owner with full global access)
        $aprilAdmin = User::query()->updateOrCreate(
            ['email' => 'aprilennevargas09@gmail.com'],
            [
                'entity_id' => null,
                'name' => fake()->name(),
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $aprilAdmin->syncRoles([RoleName::Owner->value]);

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'superadmin@km100group.ph'],
            [
                'entity_id' => null,
                'name' => 'Company Owner',
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $superAdmin->syncRoles([RoleName::Owner->value]);

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@km100group.ph'],
            [
                'entity_id' => null,
                'name' => 'Company Owner',
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $owner->syncRoles([RoleName::Owner->value]);

        // 2. HR Admins per entity
        $leadership = [
            EntityCode::Stc->value => [
                'hr' => ['name' => 'Marites Navarro', 'email' => 'hr.stc@km100group.ph'],
            ],
            EntityCode::KnoahMari->value => [
                'hr' => ['name' => 'Patricia Santos', 'email' => 'hr.knoah@km100group.ph'],
            ],
            EntityCode::RedGoose->value => [
                'hr' => ['name' => 'Jerome Aquino', 'email' => 'hr.redgoose@km100group.ph'],
            ],
            EntityCode::Petc->value => [
                'hr' => ['name' => 'Camille Soriano', 'email' => 'hr.petc@km100group.ph'],
            ],
        ];

        $entities = Entity::query()->get()->keyBy('code');

        foreach ($leadership as $code => $accounts) {
            $entity = $entities->get($code);

            if (! $entity) {
                continue;
            }

            $hrUser = User::query()->updateOrCreate(
                ['email' => $accounts['hr']['email']],
                [
                    'entity_id' => $entity->id,
                    'name' => $accounts['hr']['name'],
                    'password' => $password,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $hrUser->syncRoles([RoleName::HrAdmin->value]);
        }

        // 3. Employee demo accounts distributed across the 4 KM100 entities
        $employeesByEntity = [
            EntityCode::Stc->value => [
                'Angelo Dela Cruz', 'Bianca Ramos', 'Carlo Fernandez', 'Denise Bautista',
                'Eduardo Garcia', 'Fatima Lim', 'Gianna Torres', 'Henrik Ocampo',
                'Vincent Magno', 'Wendy Castro', 'Xavier Domingo', 'Yvette Manalo',
                'Zachary Alonzo', 'Abigail Vergara',
            ],
            EntityCode::KnoahMari->value => [
                'Irene Castillo', 'Jayson Rivera', 'Katrina Flores', 'Lorenzo Diaz',
                'Mikaela Gonzales', 'Nathaniel Tan', 'Olivia Pangilinan',
            ],
            EntityCode::RedGoose->value => [
                'Paulo Salazar', 'Queenie Morales', 'Rico Tolentino', 'Samantha Uy',
                'Tristan Velasco', 'Ursula De Leon',
            ],
            EntityCode::Petc->value => [
                'Bryan Evangelista', 'Cherry Ann Lopez', 'Derrick Roxas', 'Elaine Dizon',
                'Francis Corpuz',
            ],
        ];

        $index = 1;
        foreach ($employeesByEntity as $code => $names) {
            $entity = $entities->get($code);

            if (! $entity) {
                continue;
            }

            foreach ($names as $name) {
                $slug = strtolower(str_replace([' ', '.'], ['.', ''], $name));
                $email = $index === 1
                    ? 'employee@km100group.ph'
                    : "{$slug}@km100group.ph";

                $employee = User::query()->updateOrCreate(
                    ['email' => $email],
                    [
                        'entity_id' => $entity->id,
                        'name' => $name,
                        'password' => $password,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );
                $employee->syncRoles([RoleName::Employee->value]);
                $index++;
            }
        }
    }
}
