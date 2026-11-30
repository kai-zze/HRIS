<?php

namespace App\Filament\Widgets;

use App\Models\EmployeePerformanceRanking;
use App\Models\EvaluationPeriod;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Cache;

class TopPerformersLeaderboardWidget extends BaseWidget
{
    protected static ?bool $isLazyLoaded = true;

    protected static bool $isLazy = true;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $cacheKey = 'hris.widget.top_performers';

        /** @var array<int, array{rank_overall: int, employee: array, entity: array, department: array, evaluation_score: float, attendance_score: float, final_score: float}> $cachedData */
        $cachedData = Cache::remember($cacheKey, 300, function (): array {
            $latestPeriodId = Cache::remember(
                'hris.widget.latest_eval_period_id',
                120,
                fn () => EvaluationPeriod::query()->latest('start_date')->value('id')
            );

            return EmployeePerformanceRanking::withoutGlobalScopes()
                ->when($latestPeriodId, fn ($q) => $q->where('evaluation_period_id', $latestPeriodId))
                ->with(['employee', 'entity', 'department'])
                ->orderBy('rank_overall')
                ->limit(5)
                ->get()
                ->toArray();
        });

        return $table
            ->heading('Group Top Performers Leaderboard')
            ->description('Top ranked employees across all operating companies based on the 5-factor weighted index.')
            ->query(fn () => EmployeePerformanceRanking::withoutGlobalScopes()->whereKey(array_column($cachedData, 'id'))->with(['employee', 'entity', 'department'])->orderBy('rank_overall'))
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
                    ->label('Company'),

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
