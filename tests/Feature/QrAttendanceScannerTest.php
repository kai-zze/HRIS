<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\RoleName;
use App\Filament\Pages\Attendance;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use App\Services\EntityContextService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QrAttendanceScannerTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdminAndEmployee(): array
    {
        Role::firstOrCreate(['name' => RoleName::SuperAdmin->value]);

        $entity = Entity::create([
            'code' => 'STC',
            'name' => 'KM100 Skills and Training Center, Inc.',
            'short_name' => 'STC',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.ph',
            'password' => 'Password123!',
            'entity_id' => null,
            'is_active' => true,
        ]);
        $admin->assignRole(RoleName::SuperAdmin->value);

        $employee = Employee::create([
            'entity_id' => $entity->id,
            'employee_number' => 'STC-2026-0001',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1995-05-15',
            'sex' => 'male',
            'civil_status' => 'single',
            'date_hired' => '2025-01-10',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        return [$admin, $employee];
    }

    public function test_qr_scan_records_time_in_prevents_double_scan_and_records_time_out(): void
    {
        [$admin, $employee] = $this->createSuperAdminAndEmployee();
        $this->actingAs($admin);

        Carbon::setTestNow(Carbon::parse('2026-12-07 08:05:00'));

        Livewire::test(Attendance::class)
            ->set('scanInput', 'STC-2026-0001')
            ->call('processScan')
            ->assertSet('lastResult.title', 'Time-In Recorded');

        $dtr = DailyTimeRecord::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('record_date', '2026-12-07')
            ->first();

        $this->assertNotNull($dtr);
        $this->assertSame('08:05:00', $dtr->time_in);
        $this->assertNull($dtr->time_out);
        $this->assertSame('qr_scan', $dtr->source);

        // Immediate accidental re-scan within 60 seconds should not time out
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:05:20'));
        Livewire::test(Attendance::class)
            ->set('scanInput', 'STC-2026-0001')
            ->call('processScan')
            ->assertSet('lastResult.title', 'Already Timed In');

        $this->assertNull($dtr->fresh()->time_out);

        // Scan at end of shift records time_out and regular_hours
        Carbon::setTestNow(Carbon::parse('2026-12-07 17:05:00'));
        Livewire::test(Attendance::class)
            ->set('scanInput', 'STC-2026-0001')
            ->call('processScan')
            ->assertSet('lastResult.title', 'Time-Out Recorded');

        $dtr->refresh();
        $this->assertSame('17:05:00', $dtr->time_out);
        $this->assertEquals(8.0, (float) $dtr->regular_hours);

        Carbon::setTestNow();
    }

    public function test_unknown_qr_code_returns_error(): void
    {
        [$admin] = $this->createSuperAdminAndEmployee();
        $this->actingAs($admin);

        Livewire::test(Attendance::class)
            ->set('scanInput', 'UNKNOWN-9999')
            ->call('processScan')
            ->assertSet('lastResult.type', 'error')
            ->assertSet('lastResult.title', 'Employee Not Found');
    }

    public function test_hr_or_super_admin_can_filter_attendance_by_past_or_present_date(): void
    {
        [$admin, $employee] = $this->createSuperAdminAndEmployee();
        $this->actingAs($admin);

        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00'));

        DailyTimeRecord::withoutGlobalScopes()->create([
            'employee_id' => $employee->id,
            'entity_id' => $employee->entity_id,
            'record_date' => '2026-12-01',
            'time_in' => '08:00:00',
            'time_out' => '17:00:00',
            'late_minutes' => 0,
            'undertime_minutes' => 0,
            'regular_hours' => 8.0,
            'overtime_hours' => 0,
            'status' => 'present',
            'source' => 'qr_scan',
        ]);

        Livewire::test(Attendance::class)
            ->assertSet('selectedDate', '2026-12-07')
            ->assertSee('No attendance records found')
            ->set('selectedDate', '2026-12-01')
            ->assertSee('STC-2026-0001')
            ->assertSee('08:00 AM')
            ->assertSee('Timed In (Tuesday, Dec 01, 2026)')
            ->call('goToToday')
            ->assertSet('selectedDate', '2026-12-07');

        Carbon::setTestNow();
    }

    public function test_blocks_scanning_employee_from_different_entity_when_scoped(): void
    {
        [$admin, $stcEmployee] = $this->createSuperAdminAndEmployee();

        $otherEntity = Entity::create([
            'code' => 'REDGOOSE',
            'name' => 'Red Goose Corp',
            'short_name' => 'Red Goose',
            'is_active' => true,
        ]);

        $otherEmployee = Employee::create([
            'entity_id' => $otherEntity->id,
            'employee_number' => 'RG-2026-0001',
            'first_name' => 'Pedro',
            'last_name' => 'Cruz',
            'email' => 'pedro@km100group.ph',
            'birthdate' => '1995-01-01',
            'sex' => 'male',
            'employment_status' => EmploymentStatus::Regular,
            'date_hired' => '2025-01-01',
            'basic_salary' => 20000,
        ]);

        $this->actingAs($admin);
        session()->start();
        app(EntityContextService::class)->setActiveEntity($stcEmployee->entity_id);

        Livewire::test(Attendance::class)
            ->set('scanInput', $otherEmployee->employee_number)
            ->call('processScan')
            ->assertSet('lastResult.type', 'error')
            ->assertSet('lastResult.title', 'Entity Mismatch');

        $this->assertSame(0, DailyTimeRecord::withoutGlobalScopes()->where('employee_id', $otherEmployee->id)->count());
    }
}
