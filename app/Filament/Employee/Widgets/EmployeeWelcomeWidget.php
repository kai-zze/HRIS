<?php

namespace App\Filament\Employee\Widgets;

use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\PayrollItem;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;

class EmployeeWelcomeWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.employee.widgets.employee-welcome-widget';

    #[Computed]
    public function employee(): ?Employee
    {
        return auth()->user()?->employeeProfile();
    }

    /**
     * @return array{today_in: string|null, today_out: string|null, leave_balance: float, leave_breakdown: array<string, float>, latest_net: float|null, latest_period: string|null}
     */
    #[Computed]
    public function portalSummary(): array
    {
        $employee = $this->employee;

        if (! $employee) {
            return [
                'today_in' => null,
                'today_out' => null,
                'leave_balance' => 0.0,
                'leave_breakdown' => [],
                'latest_net' => null,
                'latest_period' => null,
            ];
        }

        $todayDtr = DailyTimeRecord::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('record_date', Carbon::today())
            ->first();

        $credits = LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('year', (int) now()->year)
            ->with('leaveType')
            ->get();

        $leaveBreakdown = $credits
            ->mapWithKeys(fn (LeaveCredit $credit): array => [
                strtoupper($credit->leaveType?->code ?? 'Leave') => (float) $credit->remaining_days,
            ])
            ->all();

        $latestPayslip = PayrollItem::query()
            ->with('payrollRun:id,cutoff_end')
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'locked']))
            ->latest('id')
            ->first();

        return [
            'today_in' => $todayDtr?->time_in ? Carbon::parse($todayDtr->time_in)->format('h:i A') : null,
            'today_out' => $todayDtr?->time_out ? Carbon::parse($todayDtr->time_out)->format('h:i A') : null,
            'leave_balance' => (float) $credits->sum('remaining_days'),
            'leave_breakdown' => $leaveBreakdown,
            'latest_net' => $latestPayslip ? (float) $latestPayslip->net_pay : null,
            'latest_period' => $latestPayslip?->payrollRun?->cutoff_end?->format('M d, Y'),
        ];
    }
}
