<?php

namespace App\Filament\Employee\Widgets;

use App\Enums\RequestStatus;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeLeaveStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        $count = count($this->getCachedStats());

        return [
            'default' => 1,
            'sm' => min(max($count, 1), 2),
            'lg' => min(max($count, 1), 4),
        ];
    }

    protected function getStats(): array
    {
        $employee = auth()->user()?->employeeProfile();

        if (! $employee) {
            return [];
        }

        $currentYear = (int) now()->year;
        $credits = LeaveCredit::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->where('year', $currentYear)
            ->with('leaveType')
            ->get();

        $pendingRequests = LeaveRequest::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->where('status', RequestStatus::Pending)
            ->count();

        $leaveUrl = url('/portal/my-leave-requests');

        $categories = [
            ['label' => 'Vacation Leave', 'keyword' => 'vacation', 'icon' => 'heroicon-m-sun', 'color' => 'primary'],
            ['label' => 'Sick Leave', 'keyword' => 'sick', 'icon' => 'heroicon-m-heart', 'color' => 'success'],
            ['label' => 'Emergency Leave', 'keyword' => 'emergency', 'icon' => 'heroicon-m-shield-exclamation', 'color' => 'warning'],
        ];

        $stats = [];

        foreach ($categories as $category) {
            $credit = $credits->first(fn ($c) => str_contains(strtolower($c->leaveType?->name ?? ''), $category['keyword']));

            $stat = Stat::make($category['label'], sprintf('%.1f Days', $credit ? (float) $credit->remaining_days : 0.0))
                ->descriptionIcon($credit ? $category['icon'] : 'heroicon-m-information-circle')
                ->color($credit ? $category['color'] : 'gray')
                ->url($leaveUrl);

            if ($credit) {
                $stat->description(sprintf('Allocated: %.1f | Used: %.1f', $credit->allocated_days, $credit->used_days));
            } else {
                $stat->description('No leave credits on file');
            }

            $stats[] = $stat;
        }

        $stats[] = Stat::make('Pending Requests', (string) $pendingRequests)
            ->description('Applications awaiting supervisor / HR action')
            ->descriptionIcon('heroicon-m-clock')
            ->color($pendingRequests > 0 ? 'warning' : 'gray')
            ->url($leaveUrl);

        return $stats;
    }
}
