<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\RoleName;
use App\Filament\Pages\Attendance;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Register;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\PayrollRuns\PayrollRunResource;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HardeningAndBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_qr_token_is_generated_and_accepted_by_attendance_kiosk(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $entity = Entity::create([
            'code' => 'STC',
            'name' => 'KM100 Skills and Training Center, Inc.',
            'short_name' => 'STC',
            'is_active' => true,
        ]);

        $kiosk = User::create([
            'name' => 'Front Desk Kiosk',
            'email' => 'kiosk@km100group.ph',
            'password' => 'Password123!',
            'entity_id' => $entity->id,
            'is_active' => true,
        ]);
        $kiosk->assignRole(RoleName::AttendanceKiosk->value);

        $employee = Employee::create([
            'entity_id' => $entity->id,
            'employee_number' => 'STC-2026-0099',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'birthdate' => '1994-03-10',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => '2025-02-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        $this->assertNotEmpty($employee->qr_token);
        $this->assertStringStartsWith('KM100-', $employee->getQrPayload());

        $this->actingAs($kiosk);

        $this->assertTrue(Attendance::canAccess());
        $this->assertFalse(Dashboard::canAccess());
        $this->assertFalse(EmployeeResource::canViewAny());
        $this->assertFalse(PayrollRunResource::canViewAny());

        Carbon::setTestNow(Carbon::parse('2026-12-09 07:55:00'));

        Livewire::test(Attendance::class)
            ->assertSet('kioskMode', true)
            ->set('scanInput', 'STC-2026-0099')
            ->call('processScan')
            ->assertSet('lastResult.title', 'Employee Not Found')
            ->set('scanInput', $employee->getQrPayload())
            ->call('processScan')
            ->assertSet('lastResult.title', 'Time-In Recorded');

        $this->assertDatabaseHas(DailyTimeRecord::class, [
            'employee_id' => $employee->id,
            'time_in' => '07:55:00',
            'source' => 'qr_scan',
        ]);

        Carbon::setTestNow();
    }

    public function test_register_passkey_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $entity = Entity::create([
            'code' => 'STC',
            'name' => 'KM100 Skills and Training Center, Inc.',
            'short_name' => 'STC',
            'passkey' => 'SECRET-KEY-123',
            'is_active' => true,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            Livewire::test(Register::class)
                ->fillForm([
                    'entity_id' => $entity->id,
                    'passkey' => 'WRONG-KEY',
                    'name' => 'Test HR',
                    'email' => "hr{$attempt}@km100group.ph",
                    'password' => 'Password123!',
                    'passwordConfirmation' => 'Password123!',
                    'declaration' => true,
                ])
                ->call('register');
        }

        Livewire::test(Register::class)
            ->fillForm([
                'entity_id' => $entity->id,
                'passkey' => 'SECRET-KEY-123',
                'name' => 'Test HR',
                'email' => 'hr6@km100group.ph',
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
                'declaration' => true,
            ])
            ->call('register');

        $this->assertDatabaseMissing(User::class, [
            'email' => 'hr6@km100group.ph',
        ]);
    }

    public function test_backup_command_succeeds(): void
    {
        $this->artisan('hris:backup', ['--keep' => 14])
            ->assertSuccessful();
    }
}
