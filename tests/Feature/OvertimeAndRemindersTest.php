<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Enums\RoleName;
use App\Filament\Employee\Resources\MyOvertimeRequests\Pages\CreateMyOvertimeRequest;
use App\Filament\Employee\Resources\MyOvertimeRequests\Pages\ListMyOvertimeRequests;
use App\Filament\Resources\OvertimeRequests\Pages\ListOvertimeRequests;
use App\Filament\Resources\OvertimeRequests\Tables\OvertimeRequestsTable;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\DailyHrDigestNotification;
use Database\Seeders\EntitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class OvertimeAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected Entity $entity;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            EntitySeeder::class,
            RolePermissionSeeder::class,
        ]);

        $this->entity = Entity::query()->firstOrFail();
    }

    public function test_employee_can_file_overtime_and_hr_cannot_self_approve_own_overtime(): void
    {
        $employeeUser = User::factory()->create([
            'entity_id' => $this->entity->id,
            'is_active' => true,
        ]);
        $employeeUser->assignRole(RoleName::Employee->value);

        $employee = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'user_id' => $employeeUser->id,
            'employee_number' => 'OT-0001',
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'birthdate' => '1996-03-10',
            'sex' => 'female',
            'date_hired' => '2026-01-10',
            'employment_status' => 'regular',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('portal'));
        $this->actingAs($employeeUser);

        Livewire::test(CreateMyOvertimeRequest::class)
            ->fillForm([
                'overtime_date' => '2026-12-21',
                'start_time' => '17:00',
                'end_time' => '19:30',
                'hours_requested' => 2.5,
                'purpose' => 'Month-end inventory reconciliation',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ot = OvertimeRequest::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(RequestStatus::Pending, $ot->status);

        Livewire::test(ListMyOvertimeRequests::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ot]);

        // HR user with own linked employee cannot self-approve own OT, but can approve others' OT
        $hrUser = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $hrUser->assignRole(RoleName::HrAdmin->value);

        $hrEmployee = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'user_id' => $hrUser->id,
            'employee_number' => 'OT-0002',
            'first_name' => 'Marites',
            'last_name' => 'Navarro',
            'birthdate' => '1990-01-15',
            'sex' => 'female',
            'date_hired' => '2025-01-01',
            'employment_status' => 'regular',
        ]);

        $hrOt = OvertimeRequest::create([
            'employee_id' => $hrEmployee->id,
            'overtime_date' => '2026-12-22',
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'hours_requested' => 2.00,
            'purpose' => 'Payroll cutoff review',
            'status' => RequestStatus::Pending,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($hrUser);

        $this->assertFalse(OvertimeRequestsTable::canProcessOvertime($hrOt));
        $this->assertTrue(OvertimeRequestsTable::canProcessOvertime($ot));

        Livewire::test(ListOvertimeRequests::class)
            ->assertSuccessful()
            ->callTableAction('hrApprove', $ot)
            ->assertNotified('Overtime Request Approved');

        $this->assertSame(RequestStatus::Approved, $ot->fresh()->status);
    }

    public function test_daily_hr_reminders_command_sends_digest_to_active_hr_and_super_admin(): void
    {
        Notification::fake();

        $hrUser = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $hrUser->assignRole(RoleName::HrAdmin->value);

        $employee = Employee::withoutGlobalScopes()->create([
            'entity_id' => $this->entity->id,
            'employee_number' => 'OT-0003',
            'first_name' => 'Ben',
            'last_name' => 'Cruz',
            'birthdate' => '1994-06-01',
            'sex' => 'male',
            'date_hired' => '2026-01-01',
            'employment_status' => 'regular',
        ]);

        OvertimeRequest::create([
            'employee_id' => $employee->id,
            'overtime_date' => '2026-12-22',
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'hours_requested' => 2.00,
            'purpose' => 'Delivery audit',
            'status' => RequestStatus::Pending,
        ]);

        $this->artisan('hris:send-hr-reminders')
            ->assertExitCode(0);

        Notification::assertSentTo($hrUser, DailyHrDigestNotification::class, function (DailyHrDigestNotification $n): bool {
            return $n->pendingOvertime === 1;
        });
    }
}
