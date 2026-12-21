<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Pages\ViewEmployee;
use App\Filament\Resources\WorkSchedules\Pages\EditWorkSchedule;
use App\Filament\Resources\WorkSchedules\Pages\ListWorkSchedules;
use App\Filament\Resources\WorkSchedules\RelationManagers\EmployeesRelationManager;
use App\Filament\Resources\WorkSchedules\WorkScheduleResource;
use App\Livewire\EmployeeScheduleCalendar;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeScheduleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->superAdmin = User::query()
            ->role(RoleName::Owner->value)
            ->firstOrFail();

        $this->employee = Employee::withoutGlobalScopes()->firstOrFail();
    }

    public function test_admin_can_see_and_bulk_assign_employee_work_schedules(): void
    {
        $this->actingAs($this->superAdmin);

        $opening = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'Opening',
            'time_in' => '07:00:00',
            'time_out' => '16:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            'is_default' => false,
            'is_active' => true,
        ]);

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertTableColumnExists('workSchedule.name')
            ->assertTableFilterExists('work_schedule_id')
            ->callTableBulkAction('assignWorkSchedule', [$this->employee], data: [
                'work_schedule_id' => $opening->id,
            ])
            ->assertNotified('Work Schedule Assigned');

        $this->employee->refresh();

        $this->assertSame($opening->id, $this->employee->work_schedule_id);
        $this->assertSame('Opening (7:00 AM - 4:00 PM)', $this->employee->work_schedule);

        Livewire::test(ViewEmployee::class, ['record' => $this->employee->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Opening (7:00 AM - 4:00 PM)');

        Livewire::test(ListWorkSchedules::class)
            ->assertSuccessful()
            ->assertTableColumnExists('employees_count');
    }

    public function test_only_one_default_schedule_per_entity_and_duplicate_works(): void
    {
        $this->actingAs($this->superAdmin);

        $firstDefault = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'First Default',
            'time_in' => '08:00:00',
            'time_out' => '17:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'is_default' => true,
            'is_active' => true,
        ]);

        $secondDefault = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'Second Default',
            'time_in' => '09:00:00',
            'time_out' => '18:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->assertFalse($firstDefault->fresh()->is_default);
        $this->assertTrue($secondDefault->fresh()->is_default);

        $presets = WorkScheduleResource::shiftTemplates();
        $this->assertArrayHasKey('mid', $presets);
        $this->assertArrayHasKey('closing', $presets);
        $this->assertSame('00:00:00', $presets['closing']['time_out']);
        $this->assertArrayNotHasKey('night', $presets);
    }

    public function test_work_schedule_relation_manager_lists_and_assigns_employees(): void
    {
        $this->actingAs($this->superAdmin);

        $night = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'Night Shift',
            'time_in' => '22:00:00',
            'time_out' => '07:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'is_default' => false,
            'is_active' => true,
        ]);

        Livewire::test(EmployeesRelationManager::class, [
            'ownerRecord' => $night,
            'pageClass' => EditWorkSchedule::class,
        ])
            ->assertSuccessful()
            ->callTableAction('assignEmployee', data: [
                'employee_ids' => [$this->employee->id],
            ])
            ->assertNotified('Employees Assigned');

        $this->assertSame($night->id, $this->employee->fresh()->work_schedule_id);
    }

    public function test_group_wide_hr_admin_can_manage_all_entities_while_entity_pinned_hr_stays_scoped(): void
    {
        $entities = Entity::query()->orderBy('id')->take(2)->get();
        $this->assertCount(2, $entities);

        $pinnedHr = User::query()
            ->where('entity_id', $entities[0]->id)
            ->role(RoleName::HrAdmin->value)
            ->firstOrFail();

        $this->assertFalse($pinnedHr->hasGroupWideAccess());

        $groupHr = User::factory()->create([
            'entity_id' => null,
            'is_active' => true,
        ]);
        $groupHr->assignRole(RoleName::HrAdmin->value);

        $this->assertTrue($groupHr->hasGroupWideAccess());

        $this->actingAs($groupHr);

        $visibleEntityIds = EmployeeResource::getEloquentQuery()
            ->pluck('entity_id')
            ->unique()
            ->values();

        $this->assertTrue($visibleEntityIds->contains($entities[0]->id));
        $this->assertTrue($visibleEntityIds->contains($entities[1]->id));

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertTableFilterExists('entity_id');
    }

    public function test_hr_can_assign_base_and_advance_schedules_on_employee_calendar(): void
    {
        $this->actingAs($this->superAdmin);

        $regular = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'Regular Day',
            'time_in' => '08:00:00',
            'time_out' => '17:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'is_default' => false,
            'is_active' => true,
        ]);

        $closing = WorkSchedule::withoutGlobalScopes()->create([
            'entity_id' => $this->employee->entity_id,
            'name' => 'Closing Shift',
            'time_in' => '13:00:00',
            'time_out' => '22:00:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            'is_default' => false,
            'is_active' => true,
        ]);

        Livewire::test(ViewEmployee::class, ['record' => $this->employee->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Work Schedule');

        $component = Livewire::test(EmployeeScheduleCalendar::class, ['employee' => $this->employee])
            ->assertSuccessful()
            ->set('baseScheduleId', $regular->id)
            ->call('saveBaseSchedule')
            ->assertNotified('Base Work Schedule Updated');

        $this->assertSame($regular->id, $this->employee->fresh()->work_schedule_id);

        $component
            ->call('selectDate', '2026-12-21')
            ->set('advanceScheduleId', $closing->id)
            ->set('effectiveUntil', '2026-12-25')
            ->set('notes', 'Holiday week closing')
            ->call('saveAdvanceSchedule')
            ->assertNotified('Advance Schedule Saved');

        $freshEmployee = $this->employee->fresh();

        $this->assertSame($closing->id, $freshEmployee->resolveScheduleForDate(Carbon::parse('2026-12-22'))?->id);
        $this->assertSame($regular->id, $freshEmployee->resolveScheduleForDate(Carbon::parse('2026-12-28'))?->id);

        $assignmentId = $freshEmployee->scheduleAssignments()->value('id');
        $this->assertNotNull($assignmentId);

        $component
            ->call('deleteAssignment', $assignmentId)
            ->assertNotified('Scheduled Assignment Removed');

        $this->assertSame($regular->id, $freshEmployee->fresh()->resolveScheduleForDate(Carbon::parse('2026-12-22'))?->id);
    }

    public function test_hr_can_create_and_assign_custom_work_schedule_from_calendar(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(EmployeeScheduleCalendar::class, ['employee' => $this->employee])
            ->set('advanceScheduleId', 'custom')
            ->set('customName', 'Special Half Day')
            ->set('customTimeIn', '08:00')
            ->set('customTimeOut', '12:00')
            ->set('customBreakMinutes', 0)
            ->set('customGraceMinutes', 10)
            ->set('customWorkingDays', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'])
            ->set('effectiveFrom', '2026-12-24')
            ->set('effectiveUntil', '2026-12-24')
            ->call('saveAdvanceSchedule')
            ->assertNotified('Advance Schedule Saved');

        $custom = WorkSchedule::withoutGlobalScopes()
            ->where('entity_id', $this->employee->entity_id)
            ->where('name', 'Special Half Day')
            ->first();

        $this->assertNotNull($custom);
        $this->assertSame('08:00:00', $custom->time_in);
        $this->assertSame('12:00:00', $custom->time_out);
        $this->assertSame($custom->id, $this->employee->fresh()->resolveScheduleForDate(Carbon::parse('2026-12-24'))?->id);
    }

    public function test_hr_can_create_and_assign_custom_base_work_schedule_from_calendar(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(EmployeeScheduleCalendar::class, ['employee' => $this->employee])
            ->set('baseScheduleId', 'custom')
            ->set('baseCustomTemplate', 'closing')
            ->set('baseCustomName', 'Custom Base Closing')
            ->set('baseCustomTimeIn', '14:00')
            ->set('baseCustomTimeOut', '23:00')
            ->set('baseCustomBreakMinutes', 60)
            ->set('baseCustomGraceMinutes', 15)
            ->set('baseCustomWorkingDays', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'])
            ->call('saveBaseSchedule')
            ->assertNotified('Base Work Schedule Updated');

        $customBase = WorkSchedule::withoutGlobalScopes()
            ->where('entity_id', $this->employee->entity_id)
            ->where('name', 'Custom Base Closing')
            ->first();

        $this->assertNotNull($customBase);
        $this->assertSame('14:00:00', $customBase->time_in);
        $this->assertSame('23:00:00', $customBase->time_out);

        $freshEmployee = $this->employee->fresh();
        $this->assertSame($customBase->id, $freshEmployee->work_schedule_id);
        $this->assertSame('Custom Base Closing (2:00 PM - 11:00 PM)', $freshEmployee->work_schedule);
    }
}
