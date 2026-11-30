<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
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

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $context = app(EntityContextService::class);
        $activeEntityId = $context->activeEntityId();
        $cacheKey = 'hris.widget.headcount_stats.'.($activeEntityId ?? 'all');

        /** @var array{entities: int, departments: int, positions: int, total: int, regular: int, scope: string} $metrics */
        $metrics = Cache::remember($cacheKey, 60, function () use ($context, $activeEntityId): array {
            $activeEntity = $context->activeEntity();

            $entityQuery = Entity::query()->where('is_active', true);
            if ($activeEntityId !== null && $activeEntityId > 0) {
                $entityQuery->whereKey($activeEntityId);
            }

            $employeeStats = Employee::query()
                ->when($activeEntityId !== null && $activeEntityId > 0, fn ($q) => $q->where('entity_id', $activeEntityId))
                ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN employment_status = 'regular' THEN 1 ELSE 0 END), 0) as regular_count")
                ->first();

            $entityCount = (int) $entityQuery->count();

            return [
                'entities' => $entityCount,
                'departments' => (int) Department::query()->where('is_active', true)->count(),
                'positions' => (int) Position::query()->where('is_active', true)->count(),
                'total' => (int) ($employeeStats?->total_count ?? 0),
                'regular' => (int) ($employeeStats?->regular_count ?? 0),
                'scope' => $activeEntity ? $activeEntity->short_name : "All {$entityCount} Active Entities",
            ];
        });

        return [
            Stat::make('Active Entities in Scope', number_format($metrics['entities']))
                ->description($metrics['scope'])
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2),
            Stat::make('Active Departments', number_format($metrics['departments']))
                ->description('Organizational units')
                ->descriptionIcon(Heroicon::OutlinedRectangleGroup),
            Stat::make('Active Positions', number_format($metrics['positions']))
                ->description('Job titles & grades')
                ->descriptionIcon(Heroicon::OutlinedBriefcase),
            Stat::make('Employee 201 Headcount', number_format($metrics['total']))
                ->description(number_format($metrics['regular']).' Regularized Employees')
                ->descriptionIcon(Heroicon::OutlinedIdentification),
        ];
    }
}
