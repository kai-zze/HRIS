<?php

namespace App\Filament\Pages;

use App\Enums\EmploymentStatus;
use App\Enums\EntityCode;
use App\Enums\RoleName;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\EmployeeIdCardService;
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
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
            RoleName::AttendanceKiosk->value,
        ]);
    }

    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?string $navigationLabel = 'Attendance';

    protected static ?string $title = 'Attendance & QR Scan';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.attendance-scanner';

    public string $scanInput = '';

    public string $selectedDate = '';

    public string $search = '';

    public bool $kioskMode = false;

    public bool $soundEnabled = true;

    /** @var array{type: string, title: string, message: string, employee?: string, employee_number?: string, entity?: string, department?: string, photo?: string|null, initials?: string, time?: string}|null */
    public ?array $lastResult = null;

    public function mount(): void
    {
        $this->selectedDate = Carbon::today()->toDateString();
        $user = Auth::user();
        $this->kioskMode = $user instanceof User && $user->hasRole(RoleName::AttendanceKiosk->value);
    }

    public function toggleKioskMode(): void
    {
        $this->kioskMode = ! $this->kioskMode;
    }

    public function toggleSound(): void
    {
        $this->soundEnabled = ! $this->soundEnabled;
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

        $user = Auth::user();
        $employee = $this->findScannedEmployee($raw, $user);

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

        $scopedEntityId = $this->resolveScopedEntityId($user);
        if ($scopedEntityId !== null && (int) $employee->entity_id !== (int) $scopedEntityId) {
            $companyName = $employee->entity?->short_name ?? 'another company';

            $this->lastResult = [
                'type' => 'error',
                'title' => 'Entity Mismatch',
                'message' => "{$employee->full_name} belongs to {$companyName}, not the active company scope.",
            ];

            return;
        }

        $today = Carbon::today();
        $now = Carbon::now();
        $existing = DailyTimeRecord::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('record_date', $today)
            ->first();

        if (! $existing || ! $existing->time_in) {
            $this->recordTimeIn($employee, $today, $now);

            return;
        }

        if (! $existing->time_out) {
            $this->recordTimeOut($employee, $existing, $today, $now);

            return;
        }

        $this->lastResult = $this->formatEmployeeResult(
            $employee,
            'info',
            'Already Completed Today',
            "{$employee->full_name} already logged Time-In (".Carbon::parse($existing->time_in)->format('h:i A').') and Time-Out ('.Carbon::parse($existing->time_out)->format('h:i A').').',
        );
        $this->dispatch('scan-processed', type: 'info');
    }

    private function findScannedEmployee(string $raw, mixed $user): ?Employee
    {
        $employee = app(EmployeeIdCardService::class)->resolveEmployeeFromScan($raw);
        if ($employee) {
            return $employee;
        }

        $isKioskOnly = $user instanceof User && $user->hasRole(RoleName::AttendanceKiosk->value);

        return Employee::withoutGlobalScopes()
            ->with(['entity', 'department', 'position'])
            ->where(function ($query) use ($raw, $isKioskOnly): void {
                $query->where('qr_token', $raw);
                if (! $isKioskOnly) {
                    $query->orWhereRaw('LOWER(employee_number) = ?', [strtolower($raw)]);
                }
            })
            ->first();
    }

    private function resolveScopedEntityId(mixed $user): ?int
    {
        if (! $user instanceof User) {
            return null;
        }

        return $user->hasGroupWideAccess()
            ? app(EntityContextService::class)->activeEntityId()
            : ($user->entity_id ?? -1);
    }

    private function recordTimeIn(Employee $employee, Carbon $today, Carbon $now): void
    {
        $displayTime = $now->format('h:i A');
        $dtr = app(AttendanceService::class)->computeAttendance(
            $employee,
            $today,
            $now->format('H:i:s'),
            null,
            'qr_scan',
            'QR Scanner Time-In'
        );

        $this->clearWidgetCache();

        $lateNote = $dtr->late_minutes > 0 ? ' ('.static::formatMinutes((int) $dtr->late_minutes).' late)' : ' (On time)';
        $this->lastResult = $this->formatEmployeeResult(
            $employee,
            $dtr->late_minutes > 0 ? 'warning' : 'success',
            'Time-In Recorded',
            "{$employee->full_name} ({$employee->entity?->short_name}) timed in at {$displayTime}{$lateNote}.",
            $displayTime,
        );
        $this->dispatch('scan-processed', type: $this->lastResult['type']);
    }

    private function recordTimeOut(Employee $employee, DailyTimeRecord $existing, Carbon $today, Carbon $now): void
    {
        $timeInCarbon = Carbon::parse($today->toDateString().' '.$existing->time_in);
        if ($timeInCarbon->diffInSeconds($now, false) < 60) {
            $this->lastResult = $this->formatEmployeeResult(
                $employee,
                'warning',
                'Already Timed In',
                "{$employee->full_name} just timed in at ".$timeInCarbon->format('h:i A').'. Wait at least 1 minute before timing out.',
                $timeInCarbon->format('h:i A'),
            );
            $this->dispatch('scan-processed', type: 'warning');

            return;
        }

        $displayTime = $now->format('h:i A');
        $dtr = app(AttendanceService::class)->computeAttendance(
            $employee,
            $today,
            $existing->time_in,
            $now->format('H:i:s'),
            'qr_scan',
            'QR Scanner Time-Out'
        );

        $this->clearWidgetCache();

        $this->lastResult = $this->formatEmployeeResult(
            $employee,
            'success',
            'Time-Out Recorded',
            "{$employee->full_name} timed out at {$displayTime} • Regular hours: {$dtr->regular_hours} hrs.",
            $displayTime,
        );
        $this->dispatch('scan-processed', type: 'success');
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
        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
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
        $keys = ['all', ...array_map(fn (EntityCode $code): string => $code->value, EntityCode::cases())];

        foreach ($keys as $key) {
            Cache::forget("hris.widget.attendance_chart.{$key}");
        }
    }

    /**
     * @return array{type: string, title: string, message: string, employee: string, employee_number: string, entity: string, department: string, photo: string|null, initials: string, time: string|null}
     */
    public static function formatMinutes(int $minutes): string
    {
        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $remainder = $minutes % 60;

            return $remainder > 0 ? "{$hours}h {$remainder}m" : "{$hours}h";
        }

        return $minutes === 1 ? '1 min' : "{$minutes} mins";
    }

    private function formatEmployeeResult(
        Employee $employee,
        string $type,
        string $title,
        string $message,
        ?string $time = null,
    ): array {
        $photoUrl = null;
        if (method_exists($employee, 'getFirstMediaUrl')) {
            $mediaUrl = $employee->getFirstMediaUrl('avatar');
            if ($mediaUrl !== '') {
                $photoUrl = $mediaUrl;
            }
        }
        if (! $photoUrl && $employee->photo_path) {
            $photoUrl = asset('storage/'.ltrim($employee->photo_path, '/'));
        }

        $initials = strtoupper(
            substr((string) $employee->first_name, 0, 1).substr((string) $employee->last_name, 0, 1)
        ) ?: 'ID';

        return [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'employee' => $employee->full_name,
            'employee_number' => $employee->employee_number,
            'entity' => (string) ($employee->entity?->short_name ?? ''),
            'department' => (string) ($employee->department?->name ?? ''),
            'photo' => $photoUrl,
            'initials' => $initials,
            'time' => $time,
        ];
    }
}
