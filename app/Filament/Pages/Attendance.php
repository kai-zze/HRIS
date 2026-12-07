<?php

namespace App\Filament\Pages;

use App\Enums\EmploymentStatus;
use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\EntityContextService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class Attendance extends Page
{
    use RestrictsToHrAndSuperAdmin;

    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?string $navigationLabel = 'Attendance';

    protected static ?string $title = 'Attendance & QR Scan';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.attendance-scanner';

    public string $scanInput = '';

    public string $selectedDate = '';

    public string $search = '';

    /** @var array{type: string, title: string, message: string, employee?: string, time?: string}|null */
    public ?array $lastResult = null;

    public function mount(): void
    {
        $this->selectedDate = Carbon::today()->toDateString();
    }

    public function goToToday(): void
    {
        $this->selectedDate = Carbon::today()->toDateString();
    }

    public function goToYesterday(): void
    {
        $this->selectedDate = Carbon::yesterday()->toDateString();
    }

    public function previousDay(): void
    {
        $this->selectedDate = $this->resolvedSelectedDate()->subDay()->toDateString();
    }

    public function nextDay(): void
    {
        $next = $this->resolvedSelectedDate()->addDay();
        if ($next->lte(Carbon::today())) {
            $this->selectedDate = $next->toDateString();
        }
    }

    public function processScan(?string $code = null): void
    {
        $raw = trim((string) ($code ?? $this->scanInput));
        $this->scanInput = '';

        if ($raw === '') {
            $this->lastResult = [
                'type' => 'error',
                'title' => 'Empty Scan',
                'message' => 'Please scan an employee QR badge or enter an Employee ID.',
            ];

            return;
        }

        $employee = Employee::withoutGlobalScopes()
            ->with(['entity', 'department', 'position'])
            ->whereRaw('LOWER(employee_number) = ?', [strtolower($raw)])
            ->first();

        if (! $employee) {
            $this->lastResult = [
                'type' => 'error',
                'title' => 'Employee Not Found',
                'message' => "No employee matched QR code \"{$raw}\".",
            ];

            return;
        }

        if (in_array($employee->employment_status, [EmploymentStatus::Resigned, EmploymentStatus::Terminated], true)) {
            $this->lastResult = [
                'type' => 'error',
                'title' => 'Inactive Employee',
                'message' => "{$employee->full_name} ({$employee->employee_number}) is no longer active.",
            ];

            return;
        }

        $user = Auth::user();
        if ($user instanceof User && ! $user->isSuperAdmin() && $employee->entity_id !== $user->entity_id) {
            $this->lastResult = [
                'type' => 'error',
                'title' => 'Entity Mismatch',
                'message' => "{$employee->full_name} belongs to another company.",
            ];

            return;
        }

        $today = Carbon::today();
        $now = Carbon::now();
        $nowTime = $now->format('H:i:s');
        $displayTime = $now->format('h:i A');

        $existing = DailyTimeRecord::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('record_date', $today)
            ->first();

        $service = app(AttendanceService::class);

        if (! $existing || ! $existing->time_in) {
            $dtr = $service->computeAttendance(
                $employee,
                $today,
                $nowTime,
                null,
                'qr_scan',
                'QR Scanner Time-In'
            );

            $this->clearWidgetCache();

            $lateNote = $dtr->late_minutes > 0 ? " ({$dtr->late_minutes} mins late)" : ' (On time)';
            $this->lastResult = [
                'type' => $dtr->late_minutes > 0 ? 'warning' : 'success',
                'title' => 'Time-In Recorded',
                'message' => "{$employee->full_name} ({$employee->entity?->short_name}) timed in at {$displayTime}{$lateNote}.",
                'employee' => $employee->full_name,
                'time' => $displayTime,
            ];

            return;
        }

        if (! $existing->time_out) {
            $timeInCarbon = Carbon::parse($today->toDateString().' '.$existing->time_in);
            if ($timeInCarbon->diffInSeconds($now, false) < 60) {
                $this->lastResult = [
                    'type' => 'warning',
                    'title' => 'Already Timed In',
                    'message' => "{$employee->full_name} just timed in at ".$timeInCarbon->format('h:i A').'. Wait at least 1 minute before timing out.',
                    'employee' => $employee->full_name,
                    'time' => $timeInCarbon->format('h:i A'),
                ];

                return;
            }

            $dtr = $service->computeAttendance(
                $employee,
                $today,
                $existing->time_in,
                $nowTime,
                'qr_scan',
                'QR Scanner Time-Out'
            );

            $this->clearWidgetCache();

            $this->lastResult = [
                'type' => 'success',
                'title' => 'Time-Out Recorded',
                'message' => "{$employee->full_name} timed out at {$displayTime} • Regular hours: {$dtr->regular_hours} hrs.",
                'employee' => $employee->full_name,
                'time' => $displayTime,
            ];

            return;
        }

        $this->lastResult = [
            'type' => 'info',
            'title' => 'Already Completed Today',
            'message' => "{$employee->full_name} already logged Time-In (".Carbon::parse($existing->time_in)->format('h:i A').') and Time-Out ('.Carbon::parse($existing->time_out)->format('h:i A').').',
            'employee' => $employee->full_name,
        ];
    }

    public function getTodayScansProperty(): Collection
    {
        $query = $this->baseDateQuery()
            ->with(['employee' => fn ($q) => $q->withoutGlobalScopes()->with('entity')]);

        $term = trim($this->search);
        if ($term !== '') {
            $query->whereHas('employee', function ($q) use ($term): void {
                $q->withoutGlobalScopes()
                    ->where('employee_number', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%");
            });
        }

        return $query
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();
    }

    public function getTodaySummaryProperty(): array
    {
        $records = $this->baseDateQuery()->get();

        return [
            'total_in' => $records->whereNotNull('time_in')->count(),
            'late' => $records->where('late_minutes', '>', 0)->count(),
            'timed_out' => $records->whereNotNull('time_out')->count(),
        ];
    }

    public function getSelectedDateLabelProperty(): string
    {
        $date = $this->resolvedSelectedDate();

        return $date->isToday()
            ? 'Today — '.$date->format('M d, Y')
            : $date->format('l, M d, Y');
    }

    private function baseDateQuery()
    {
        $query = DailyTimeRecord::withoutGlobalScopes()
            ->whereDate('record_date', $this->resolvedSelectedDate());

        $user = Auth::user();
        if ($user instanceof User && ! $user->isSuperAdmin()) {
            $query->where('entity_id', $user->entity_id ?? -1);
        } else {
            $activeEntityId = app(EntityContextService::class)->activeEntityId();
            if ($activeEntityId && $activeEntityId > 0) {
                $query->where('entity_id', $activeEntityId);
            }
        }

        return $query;
    }

    private function resolvedSelectedDate(): Carbon
    {
        try {
            return $this->selectedDate !== ''
                ? Carbon::parse($this->selectedDate)->startOfDay()
                : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }

    private function clearWidgetCache(): void
    {
        foreach (['all', 'STC', 'KNOAH', 'REDGOOSE', 'PETC'] as $key) {
            Cache::forget("hris.widget.attendance_chart.{$key}");
        }
    }
}
