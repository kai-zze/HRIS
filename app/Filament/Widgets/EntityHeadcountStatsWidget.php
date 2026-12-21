<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Entities\EntityResource;
use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use App\Filament\Resources\Positions\PositionResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Position;
use App\Services\EntityContextService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class EntityHeadcountStatsWidget extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected int|array|null $columns = ['default' => 2, 'md' => 2, 'xl' => 4];

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $context = app(EntityContextService::class);
        $activeEntityId = $context->activeEntityId();
        $isSingleEntity = $activeEntityId !== null && $activeEntityId > 0;
        $cacheKey = 'hris.widget.headcount_stats.'.($activeEntityId ?? 'all');

        /** @var array{entities: int, departments: int, positions: int, total: int, regular: int, pending_leaves: int, pending_overtime: int, scope: string} $metrics */
        $metrics = Cache::remember($cacheKey, 120, function () use ($context, $activeEntityId, $isSingleEntity): array {
            $activeEntity = $context->activeEntity();

            $entityQuery = Entity::query()->where('is_active', true);
            if ($isSingleEntity) {
                $entityQuery->whereKey($activeEntityId);
            }

            $employeeStats = Employee::query()
                ->when($isSingleEntity, fn ($q) => $q->where('entity_id', $activeEntityId))
                ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN employment_status = 'regular' THEN 1 ELSE 0 END), 0) as regular_count")
                ->first();

            $pendingLeaves = LeaveRequest::withoutGlobalScopes()
                ->where('status', 'pending')
                ->when($isSingleEntity, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('entity_id', $activeEntityId)))
                ->count();

            $pendingOvertime = OvertimeRequest::withoutGlobalScopes()
                ->where('status', 'pending')
                ->when($isSingleEntity, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('entity_id', $activeEntityId)))
                ->count();

            $entityCount = (int) $entityQuery->count();

            return [
                'entities' => $entityCount,
                'departments' => (int) Department::query()->where('is_active', true)->count(),
                'positions' => (int) Position::query()->where('is_active', true)->count(),
                'total' => (int) ($employeeStats?->total_count ?? 0),
                'regular' => (int) ($employeeStats?->regular_count ?? 0),
                'pending_leaves' => (int) $pendingLeaves,
                'pending_overtime' => (int) $pendingOvertime,
                'scope' => $activeEntity ? $activeEntity->short_name : "All {$entityCount} Active Entities",
            ];
        });

        $pendingTotal = $metrics['pending_leaves'] + $metrics['pending_overtime'];

        $firstStat = $isSingleEntity
            ? Stat::make('Pending Approvals', number_format($pendingTotal))
                ->description("{$metrics['pending_leaves']} Leave / {$metrics['pending_overtime']} OT")
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingTotal > 0 ? 'warning' : 'gray')
                ->url(LeaveRequestResource::getUrl('index'))
            : Stat::make('Active Entities in Scope', number_format($metrics['entities']))
                ->description($metrics['scope'])
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color('primary')
                ->url(EntityResource::getUrl('index'));

        return [
            $firstStat,
            Stat::make('Active Departments', number_format($metrics['departments']))
                ->description('Organizational units')
                ->descriptionIcon(Heroicon::OutlinedRectangleGroup)
                ->url(DepartmentResource::getUrl('index')),
            Stat::make('Active Positions', number_format($metrics['positions']))
                ->description('Job titles & grades')
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->url(PositionResource::getUrl('index')),
            Stat::make('Employee 201 Headcount', number_format($metrics['total']))
                ->description(number_format($metrics['regular']).' Regularized Employees')
                ->descriptionIcon(Heroicon::OutlinedIdentification)
                ->color('primary')
                ->url(EmployeeResource::getUrl('index')),
        ];
    }
}
