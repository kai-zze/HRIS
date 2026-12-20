<?php

namespace App\Filament\Employee\Pages;

use App\Models\Employee;
use App\Models\EmployeePerformanceRanking;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceEvaluation;
use App\Services\PerformanceLeaderboardService;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class MyPerformance extends Page
{
    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'My Self-Service';

    protected static ?string $navigationLabel = 'My Performance & Ranking';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.employee.pages.my-performance';

    public ?Employee $employee = null;

    public ?EmployeePerformanceRanking $ranking = null;

    public ?PerformanceEvaluation $evaluation = null;

    public string $leaderboardScope = 'company';

    public function mount(): void
    {
        $user = auth()->user();
        $this->employee = $user?->employeeProfile();

        if ($this->employee) {
            $this->ranking = EmployeePerformanceRanking::withoutGlobalScopes()
                ->where('employee_id', $this->employee->id)
                ->with('evaluationPeriod')
                ->latest('id')
                ->first();

            $periodId = $this->ranking?->evaluation_period_id
                ?? EvaluationPeriod::withoutGlobalScopes()
                    ->where(function ($query) {
                        $query->whereNull('entity_id')
                            ->orWhere('entity_id', $this->employee->entity_id);
                    })
                    ->latest('start_date')
                    ->value('id');

            if ($periodId) {
                $this->evaluation = PerformanceEvaluation::query()
                    ->where('employee_id', $this->employee->id)
                    ->where('evaluation_period_id', $periodId)
                    ->with('criteria')
                    ->latest()
                    ->first();
            }
        }

        $this->leaderboardScope = array_key_first($this->availableLeaderboardScopes()) ?? 'company';
    }

    public function setLeaderboardScope(string $scope): void
    {
        if (array_key_exists($scope, $this->availableLeaderboardScopes())) {
            $this->leaderboardScope = $scope;
        }
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableLeaderboardScopesProperty(): array
    {
        return $this->availableLeaderboardScopes();
    }

    /**
     * @return array{
     *     scope: string,
     *     top_rows: list<array{rank: int, name: string, score: float, is_self: bool}>,
     *     own_row: array{rank: int, name: string, score: float, is_self: bool}|null,
     *     own_in_top: bool,
     *     total_ranked: int,
     *     gap_to_next: array{rank: int, points: float}|null,
     *     is_top_rank: bool,
     *     movement: array{direction: string, delta: int, previous_rank: int, previous_period: string|null}|null
     * }
     */
    public function getLeaderboardProperty(): array
    {
        $availableScopes = $this->availableLeaderboardScopes();
        $scope = array_key_exists($this->leaderboardScope, $availableScopes)
            ? $this->leaderboardScope
            : (array_key_first($availableScopes) ?? 'company');

        return app(PerformanceLeaderboardService::class)->forRanking($this->ranking, $scope);
    }

    /**
     * @return array<string, string>
     */
    protected function availableLeaderboardScopes(): array
    {
        if (! $this->ranking) {
            return [];
        }

        $scopes = [];

        if ($this->ranking->department_id) {
            $scopes['department'] = 'Department';
        }

        if ($this->ranking->position_id) {
            $scopes['position'] = 'Position';
        }

        $scopes['company'] = 'Company';

        return $scopes;
    }
}
