<?php

namespace App\Livewire;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\WorkSchedules\WorkScheduleResource;
use App\Models\Employee;
use App\Models\EmployeeScheduleAssignment;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class EmployeeScheduleCalendar extends Component
{
    public Employee $employee;

    public int $year;

    public int $month;

    public ?int $baseScheduleId = null;

    public int|string|null $advanceScheduleId = null;

    public string $customTemplate = 'custom';

    public string $customName = '';

    public string $customTimeIn = '08:00';

    public string $customTimeOut = '17:00';

    public int $customBreakMinutes = 60;

    public int $customGraceMinutes = 15;

    /** @var list<string> */
    public array $customWorkingDays = ['mon', 'tue', 'wed', 'thu', 'fri'];

    public string $effectiveFrom = '';

    public ?string $effectiveUntil = null;

    public ?string $notes = null;

    public ?string $selectedDate = null;

    public function mount(Employee $employee): void
    {
        $this->employee = $employee;
        $now = Carbon::now();
        $this->year = $now->year;
        $this->month = $now->month;
        $this->baseScheduleId = $employee->work_schedule_id;
        $this->effectiveFrom = $now->toDateString();
        $this->selectedDate = $now->toDateString();
    }

    #[Computed]
    public function canManage(): bool
    {
        return EmployeeResource::canEdit($this->employee);
    }

    /**
     * @return Collection<int, WorkSchedule>
     */
    #[Computed]
    public function availableSchedules(): Collection
    {
        return WorkSchedule::withoutGlobalScopes()
            ->where('entity_id', $this->employee->entity_id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function shiftTemplateOptions(): array
    {
        return WorkScheduleResource::shiftTemplateOptions();
    }

    public function updatedCustomTemplate(?string $value): void
    {
        $presets = WorkScheduleResource::shiftTemplates();

        if (! $value || ! isset($presets[$value])) {
            return;
        }

        $preset = $presets[$value];
        $this->customName = $preset['name'];
        $this->customTimeIn = substr($preset['time_in'], 0, 5);
        $this->customTimeOut = substr($preset['time_out'], 0, 5);
        $this->customBreakMinutes = $preset['break_minutes'];
        $this->customGraceMinutes = $preset['grace_period_minutes'];
        $this->customWorkingDays = $preset['working_days'];
    }

    /**
     * @return Collection<int, EmployeeScheduleAssignment>
     */
    #[Computed]
    public function assignments(): Collection
    {
        return $this->employee->scheduleAssignments()
            ->with('workSchedule')
            ->get();
    }

    #[Computed]
    public function fallbackSchedule(): ?WorkSchedule
    {
        if ($this->employee->work_schedule_id && $this->employee->workSchedule?->exists) {
            return $this->employee->workSchedule;
        }

        return WorkSchedule::withoutGlobalScopes()
            ->where('entity_id', $this->employee->entity_id)
            ->where('is_default', true)
            ->first()
            ?? WorkSchedule::withoutGlobalScopes()
                ->where('entity_id', $this->employee->entity_id)
                ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function calendarDays(): array
    {
        $startOfMonth = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $gridStart = $startOfMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $endOfMonth->copy()->endOfWeek(Carbon::SATURDAY);

        $assignments = $this->assignments;
        $fallback = $this->fallbackSchedule;
        $today = Carbon::today()->toDateString();
        $days = [];

        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $dayKey = strtolower($cursor->format('D'));

            $override = $assignments->first(function (EmployeeScheduleAssignment $item) use ($dateStr): bool {
                $from = $item->effective_from->toDateString();
                $until = $item->effective_until?->toDateString();

                return $from <= $dateStr && ($until === null || $until >= $dateStr);
            });

            $schedule = $override?->workSchedule ?? $fallback;
            $workingDays = $schedule?->working_days ?? ['mon', 'tue', 'wed', 'thu', 'fri'];
            $isWorkingDay = $schedule ? in_array($dayKey, $workingDays, true) : false;

            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'inMonth' => $cursor->month === $this->month,
                'isToday' => $dateStr === $today,
                'isSelected' => $dateStr === $this->selectedDate,
                'isOverride' => $override !== null,
                'isWorkingDay' => $isWorkingDay,
                'scheduleName' => $schedule?->name ?? 'Unassigned',
                'timeLabel' => $schedule
                    ? sprintf('%s–%s', Carbon::parse($schedule->time_in)->format('g:i A'), Carbon::parse($schedule->time_out)->format('g:i A'))
                    : null,
            ];
        }

        return $days;
    }

    public function previousMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function nextMonth(): void
    {
        $date = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
    }

    public function goToToday(): void
    {
        $now = Carbon::now();
        $this->year = $now->year;
        $this->month = $now->month;
        $this->selectDate($now->toDateString());
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->effectiveFrom = $date;

        if ($this->effectiveUntil !== null && $this->effectiveUntil < $date) {
            $this->effectiveUntil = $date;
        }
    }

    public function saveBaseSchedule(): void
    {
        if (! $this->canManage) {
            return;
        }

        $this->validate([
            'baseScheduleId' => ['required', 'integer', 'exists:work_schedules,id'],
        ]);

        $schedule = WorkSchedule::withoutGlobalScopes()->findOrFail($this->baseScheduleId);

        $this->employee->update([
            'work_schedule_id' => $schedule->id,
            'work_schedule' => sprintf(
                '%s (%s - %s)',
                $schedule->name,
                Carbon::parse($schedule->time_in)->format('g:i A'),
                Carbon::parse($schedule->time_out)->format('g:i A'),
            ),
        ]);

        $this->employee->refresh();
        unset($this->fallbackSchedule, $this->calendarDays);

        Notification::make()
            ->title('Base Work Schedule Updated')
            ->body("Assigned {$schedule->name} as base schedule.")
            ->success()
            ->send();
    }

    public function saveAdvanceSchedule(): void
    {
        if (! $this->canManage) {
            return;
        }

        $isCustom = $this->advanceScheduleId === 'custom';

        $rules = [
            'effectiveFrom' => ['required', 'date'],
            'effectiveUntil' => ['nullable', 'date', 'after_or_equal:effectiveFrom'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        if ($isCustom) {
            $rules['customName'] = ['required', 'string', 'max:120'];
            $rules['customTimeIn'] = ['required', 'date_format:H:i'];
            $rules['customTimeOut'] = ['required', 'date_format:H:i'];
            $rules['customBreakMinutes'] = ['required', 'integer', 'min:0', 'max:240'];
            $rules['customGraceMinutes'] = ['required', 'integer', 'min:0', 'max:120'];
            $rules['customWorkingDays'] = ['required', 'array', 'min:1'];
        } else {
            $rules['advanceScheduleId'] = ['required', 'integer', 'exists:work_schedules,id'];
        }

        $validated = $this->validate($rules);

        if ($isCustom) {
            $schedule = WorkSchedule::create([
                'entity_id' => $this->employee->entity_id,
                'name' => trim($validated['customName']),
                'time_in' => $validated['customTimeIn'].':00',
                'time_out' => $validated['customTimeOut'].':00',
                'break_minutes' => (int) $validated['customBreakMinutes'],
                'grace_period_minutes' => (int) $validated['customGraceMinutes'],
                'working_days' => array_values($validated['customWorkingDays']),
                'is_default' => false,
                'is_active' => true,
            ]);

            $scheduleId = $schedule->id;
            $this->advanceScheduleId = $scheduleId;
            $this->customName = '';
        } else {
            $scheduleId = (int) $validated['advanceScheduleId'];
        }

        EmployeeScheduleAssignment::create([
            'employee_id' => $this->employee->id,
            'work_schedule_id' => $scheduleId,
            'effective_from' => $validated['effectiveFrom'],
            'effective_until' => $validated['effectiveUntil'] ?: null,
            'notes' => $validated['notes'] ?: null,
            'created_by' => Auth::id(),
        ]);

        $this->notes = null;
        $this->effectiveUntil = null;
        unset($this->availableSchedules, $this->assignments, $this->calendarDays);

        Notification::make()
            ->title('Advance Schedule Saved')
            ->body('The scheduled shift has been added to the employee calendar.')
            ->success()
            ->send();
    }

    public function deleteAssignment(int $assignmentId): void
    {
        if (! $this->canManage) {
            return;
        }

        $this->employee->scheduleAssignments()->whereKey($assignmentId)->delete();
        unset($this->assignments, $this->calendarDays);

        Notification::make()
            ->title('Scheduled Assignment Removed')
            ->success()
            ->send();
    }

    public function render(): View
    {
        return view('livewire.employee-schedule-calendar', [
            'monthLabel' => Carbon::create($this->year, $this->month, 1)->format('F Y'),
        ]);
    }
}
