<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'hris:create-super-admin
                            {--name= : Full name of the Super Admin}
                            {--email= : Email address for login}
                            {--password= : Password (min 8 characters)}';

    protected $description = 'Create a new Super Admin user account for the HRIS';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full Name');
        $email = $this->option('email') ?: $this->ask('Email Address');
        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Password (min 8 characters)');
            $confirm = $this->secret('Confirm Password');

            if ($password !== $confirm) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Role::query()->firstOrCreate([
            'name' => RoleName::SuperAdmin->value,
            'guard_name' => 'web',
        ]);

        $user = User::query()->create([
            'entity_id' => null,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([RoleName::SuperAdmin->value]);

        $this->newLine();
        $this->info('Super Admin created successfully.');
        $this->table(
            ['ID', 'Name', 'Email', 'Role', 'Login URL'],
            [[$user->id, $user->name, $user->email, RoleName::SuperAdmin->value, url('/admin/login')]],
        );

        return self::SUCCESS;
    }
}
