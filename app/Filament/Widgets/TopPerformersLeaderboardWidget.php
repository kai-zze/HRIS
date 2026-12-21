<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Widgets\Concerns\HasSkeletonPlaceholder;
use App\Models\EmployeePerformanceRanking;
use App\Models\Entity;
use App\Models\EvaluationPeriod;
use App\Services\EntityContextService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Cache;

class TopPerformersLeaderboardWidget extends BaseWidget
{
    use HasSkeletonPlaceholder;

    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $placeholderHeight = '24rem';

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return [
            'rows' => 5,
            'showRank' => true,
        ];
    }

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $context = app(EntityContextService::class);
        $entityId = $context->activeEntityId();
        $isGroupView = ! $context->isScopedToSingleEntity();

        // Build a per-entity cache key so each entity gets its own cached result
        $cacheKey = 'hris.widget.top_performers.v4'.($entityId ? ".entity_{$entityId}" : '');

        /** @var array<int, array{id: int, entity_id: int}> $cachedData */
        $cachedData = Cache::remember($cacheKey, 300, function () use ($entityId): array {
            $entityIds = ($entityId && $entityId > 0)
                ? [$entityId]
                : Entity::query()->where('is_active', true)->orderBy('id')->pluck('id')->all();

            if ($entityIds === []) {
                return [];
            }

            $latestPeriodIds = EvaluationPeriod::withoutGlobalScopes()
                ->whereIn('entity_id', $entityIds)
                ->orderByDesc('start_date')
                ->get(['id', 'entity_id'])
                ->unique('entity_id')
                ->pluck('id', 'entity_id')
                ->all();

            $candidates = EmployeePerformanceRanking::withoutGlobalScopes()
                ->whereIn('entity_id', $entityIds)
                ->when($latestPeriodIds !== [], fn ($q) => $q->whereIn('evaluation_period_id', array_values($latestPeriodIds)))
                ->whereHas('employee', fn ($q) => $q->where('employee_number', 'not like', 'BOT-%'))
                ->orderByDesc('final_score')
                ->orderByDesc('evaluation_score')
                ->orderByDesc('attendance_score')
                ->orderBy('rank_overall')
                ->get(['id', 'entity_id']);

            return $candidates
                ->groupBy('entity_id')
                ->flatMap(fn ($group) => $group->take(3))
                ->map(fn (EmployeePerformanceRanking $row): array => [
                    'id' => $row->id,
                    'entity_id' => $row->entity_id,
                ])
                ->values()
                ->all();
        });

        $displayRanks = [];
        $perEntityCounter = [];
        foreach ($cachedData as $row) {
            $eid = (int) $row['entity_id'];
            $perEntityCounter[$eid] = ($perEntityCounter[$eid] ?? 0) + 1;
            $displayRanks[(int) $row['id']] = $perEntityCounter[$eid];
        }

        // Sort so all #1 Gold appear first, then #2 Silver, then #3 Bronze (grouped by entity within each rank)
        usort($cachedData, function (array $a, array $b) use ($displayRanks): int {
            $rankCmp = ($displayRanks[(int) $a['id']] ?? 99) <=> ($displayRanks[(int) $b['id']] ?? 99);

            return $rankCmp !== 0 ? $rankCmp : ((int) $a['entity_id'] <=> (int) $b['entity_id']);
        });

        $orderedIds = array_map(fn (array $row): int => (int) $row['id'], $cachedData);

        return $table
            ->heading($isGroupView ? 'Group Top Performers Leaderboard' : 'Top Performers Leaderboard')
            ->description($isGroupView
                ? 'Top 3 ranked employees per operating company based on the 5-factor weighted index.'
                : 'Top 3 ranked employees within your company based on the 5-factor weighted index.')
            ->query(function () use ($orderedIds) {
                if ($orderedIds === []) {
                    return EmployeePerformanceRanking::withoutGlobalScopes()->whereRaw('1 = 0');
                }

                $cases = collect($orderedIds)
                    ->map(fn (int $id, int $pos): string => "WHEN {$id} THEN {$pos}")
                    ->implode(' ');

                return EmployeePerformanceRanking::withoutGlobalScopes()
                    ->whereKey($orderedIds)
                    ->with(['employee', 'entity', 'department'])
                    ->orderByRaw("CASE id {$cases} ELSE 999 END");
            })
            ->extraAttributes(['class' => 'km-leaderboard-scroll'])
            ->paginated(false)
            ->columns([
                TextColumn::make('rank_overall')
                    ->label('Rank')
                    ->state(fn ($record): int => $displayRanks[$record->id] ?? (int) $record->rank_overall)
                    ->badge()
                    ->color(fn ($state): string => match ((int) $state) {
                        1 => 'warning',
                        2 => 'gray',
                        3 => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state): string => match ((int) $state) {
                        1 => '🥇 #1 Gold',
                        2 => '🥈 #2 Silver',
                        3 => '🥉 #3 Bronze',
                        default => $state ? "#{$state}" : '—',
                    })
                    ->extraCellAttributes(['class' => 'whitespace-nowrap']),

                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->weight('bold')
                    ->url(fn ($record): ?string => $record->employee
                        ? EmployeeResource::getUrl('view', ['record' => $record->employee])
                        : null)
                    ->description(fn ($record): ?string => $record->employee?->employee_number)
                    ->extraCellAttributes(['class' => 'whitespace-nowrap']),

                TextColumn::make('entity.short_name')
                    ->label('Company')
                    ->badge()
                    ->color('gray')
                    ->extraAttributes(['class' => 'whitespace-nowrap'])
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),

                TextColumn::make('department.name')
                    ->label('Department')
                    ->wrap(),

                TextColumn::make('evaluation_score')
                    ->label('Eval')
                    ->numeric(1)
                    ->alignEnd()
                    ->extraCellAttributes(['class' => 'tabular-nums']),

                TextColumn::make('attendance_score')
                    ->label('Att')
                    ->numeric(1)
                    ->alignEnd()
                    ->extraCellAttributes(['class' => 'tabular-nums']),

                TextColumn::make('final_score')
                    ->label('Total Score')
                    ->numeric(1)
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->alignEnd()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
            ]);
    }
}
