<?php

namespace App\Filament\Widgets;

use App\Models\EmployeePerformanceRanking;
use App\Models\EvaluationPeriod;
use App\Services\EntityContextService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Cache;

class TopPerformersLeaderboardWidget extends BaseWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $context = app(EntityContextService::class);
        $entityId = $context->activeEntityId();
        $isGroupView = ! $context->isScopedToSingleEntity();

        // Build a per-entity cache key so each entity gets its own cached result
        $cacheKey = 'hris.widget.top_performers'.($entityId ? ".entity_{$entityId}" : '');

        /** @var array<int, array{rank_overall: int, employee: array, entity: array, department: array, evaluation_score: float, attendance_score: float, final_score: float}> $cachedData */
        $cachedData = Cache::remember($cacheKey, 300, function () use ($entityId): array {
            $latestPeriodId = Cache::remember(
                'hris.widget.latest_eval_period_id'.($entityId ? ".entity_{$entityId}" : ''),
                120,
                fn () => EvaluationPeriod::withoutGlobalScopes()
                    ->when($entityId && $entityId > 0, fn ($q) => $q->where('entity_id', $entityId))
                    ->latest('start_date')
                    ->value('id')
            );

            return EmployeePerformanceRanking::withoutGlobalScopes()
                ->when($entityId && $entityId > 0, fn ($q) => $q->where('entity_id', $entityId))
                ->when($latestPeriodId, fn ($q) => $q->where('evaluation_period_id', $latestPeriodId))
                ->with(['employee', 'entity', 'department'])
                ->orderBy('rank_overall')
                ->limit(5)
                ->get()
                ->toArray();
        });

        return $table
            ->heading($isGroupView ? 'Group Top Performers Leaderboard' : 'Top Performers Leaderboard')
            ->description($isGroupView
                ? 'Top ranked employees across all operating companies based on the 5-factor weighted index.'
                : 'Top ranked employees within your company based on the 5-factor weighted index.')
            ->query(fn () => EmployeePerformanceRanking::withoutGlobalScopes()
                ->whereKey(array_column($cachedData, 'id'))
                ->with(['employee', 'entity', 'department'])
                ->orderBy('rank_overall'))
            ->paginated(false)
            ->columns([
                TextColumn::make('rank_overall')
                    ->label('Rank')
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            1 => '🥇 #1 Gold',
                            2 => '🥈 #2 Silver',
                            3 => '🥉 #3 Bronze',
                            null => '—',
                            default => "#{$state}",
                        };
                    })
                    ->weight('bold')
                    ->alignCenter(),

                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->weight('bold')
                    ->description(fn ($record) => $record->employee?->employee_number),

                TextColumn::make('entity.name')
                    ->label('Company')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),

                TextColumn::make('department.name')
                    ->label('Department'),

                TextColumn::make('evaluation_score')
                    ->label('Eval')
                    ->numeric(1)
                    ->alignCenter(),

                TextColumn::make('attendance_score')
                    ->label('Att')
                    ->numeric(1)
                    ->alignCenter(),

                TextColumn::make('final_score')
                    ->label('Total Score')
                    ->numeric(1)
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->alignCenter(),
            ]);
    }
}
