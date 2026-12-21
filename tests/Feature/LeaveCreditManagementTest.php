<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Resources\LeaveCredits\LeaveCreditResource;
use App\Filament\Resources\LeaveCredits\Pages\CreateLeaveCredit;
use App\Filament\Resources\LeaveCredits\Pages\EditLeaveCredit;
use App\Filament\Resources\LeaveCredits\Pages\ListLeaveCredits;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\LeaveCredit;
use App\Models\LeaveType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeaveCreditManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_hr_can_create_and_edit_leave_credit_with_recalculated_remaining_days(): void
    {
        $owner = User::query()->role(RoleName::Owner->value)->firstOrFail();
        $employee = Employee::withoutEntityScope()->firstOrFail();
        $leaveType = LeaveType::query()->where('code', 'VL')->firstOrFail();

        $this->actingAs($owner);

        Livewire::test(CreateLeaveCredit::class)
            ->fillForm([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'year' => 2031,
                'allocated_days' => 15,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $credit = LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('year', 2031)
            ->firstOrFail();

        $this->assertEquals(15.0, (float) $credit->allocated_days);
        $this->assertEquals(0.0, (float) $credit->used_days);
        $this->assertEquals(15.0, (float) $credit->remaining_days);

        $credit->update(['used_days' => 3, 'remaining_days' => 12]);

        Livewire::test(EditLeaveCredit::class, ['record' => $credit->getRouteKey()])
            ->fillForm(['allocated_days' => 20])
            ->call('save')
            ->assertHasNoFormErrors();

        $credit->refresh();

        $this->assertEquals(20.0, (float) $credit->allocated_days);
        $this->assertEquals(17.0, (float) $credit->remaining_days);
    }

    public function test_leave_credit_create_rejects_duplicate_employee_type_and_year(): void
    {
        $owner = User::query()->role(RoleName::Owner->value)->firstOrFail();
        $employee = Employee::withoutEntityScope()->firstOrFail();
        $leaveType = LeaveType::query()->where('code', 'VL')->firstOrFail();

        LeaveCredit::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'year' => 2031,
            'allocated_days' => 15,
            'used_days' => 0,
            'pending_days' => 0,
            'remaining_days' => 15,
        ]);

        $this->actingAs($owner);

        Livewire::test(CreateLeaveCredit::class)
            ->fillForm([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'year' => 2031,
                'allocated_days' => 15,
            ])
            ->call('create')
            ->assertHasFormErrors(['year']);
    }

    public function test_generate_yearly_credits_action_creates_missing_credits_and_keeps_existing_ones(): void
    {
        $owner = User::query()->role(RoleName::Owner->value)->firstOrFail();

        $this->actingAs($owner);

        $this->assertSame(0, LeaveCredit::query()->where('year', 2032)->count());

        Livewire::test(ListLeaveCredits::class)
            ->callAction('generateYearlyCredits', data: [
                'year' => 2032,
                'entity_id' => null,
            ])
            ->assertNotified('Leave Credits Generated');

        $generatedCount = LeaveCredit::query()->where('year', 2032)->count();
        $this->assertGreaterThan(0, $generatedCount);

        $credit = LeaveCredit::query()->where('year', 2032)->firstOrFail();
        $credit->update(['allocated_days' => 99, 'remaining_days' => 99]);

        Livewire::test(ListLeaveCredits::class)
            ->callAction('generateYearlyCredits', data: [
                'year' => 2032,
                'entity_id' => null,
            ])
            ->assertNotified('Leave Credits Generated');

        $this->assertSame($generatedCount, LeaveCredit::query()->where('year', 2032)->count());
        $this->assertEquals(99.0, (float) $credit->fresh()->allocated_days);
    }

    public function test_pinned_hr_only_sees_and_allocates_credits_for_own_entity(): void
    {
        $entities = Entity::query()->orderBy('id')->take(2)->get();
        $this->assertCount(2, $entities);

        $pinnedHr = User::query()
            ->where('entity_id', $entities[0]->id)
            ->role(RoleName::HrAdmin->value)
            ->firstOrFail();

        $this->actingAs($pinnedHr);

        $visibleEntityIds = LeaveCreditResource::getEloquentQuery()
            ->with(['employee' => fn ($query) => $query->withoutEntityScope()])
            ->get()
            ->pluck('employee.entity_id')
            ->unique()
            ->values();

        $this->assertTrue($visibleEntityIds->contains($entities[0]->id));
        $this->assertFalse($visibleEntityIds->contains($entities[1]->id));

        $ownCredit = LeaveCredit::query()
            ->whereHas('employee', fn ($query) => $query->withoutEntityScope()->where('entity_id', $entities[0]->id))
            ->firstOrFail();
        $otherCredit = LeaveCredit::query()
            ->whereHas('employee', fn ($query) => $query->withoutEntityScope()->where('entity_id', $entities[1]->id))
            ->firstOrFail();

        $this->assertTrue($pinnedHr->can('update', $ownCredit));
        $this->assertFalse($pinnedHr->can('update', $otherCredit));
        $this->assertFalse($pinnedHr->can('delete', $otherCredit));

        Livewire::test(ListLeaveCredits::class)
            ->callAction('generateYearlyCredits', data: [
                'year' => 2033,
                'entity_id' => null,
            ])
            ->assertNotified('Leave Credits Generated');

        $allocatedEntityIds = LeaveCredit::query()
            ->where('year', 2033)
            ->with(['employee' => fn ($query) => $query->withoutEntityScope()])
            ->get()
            ->pluck('employee.entity_id')
            ->unique()
            ->values();

        $this->assertSame([$entities[0]->id], $allocatedEntityIds->all());
    }

    public function test_employee_role_cannot_manage_leave_credits(): void
    {
        $employeeUser = User::query()->role(RoleName::Employee->value)->firstOrFail();

        $this->assertFalse($employeeUser->can('viewAny', LeaveCredit::class));
        $this->assertFalse($employeeUser->can('create', LeaveCredit::class));
    }
}
