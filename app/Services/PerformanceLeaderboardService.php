<?php

namespace App\Services;

use App\Models\EmployeePerformanceRanking;
use App\Models\Scopes\EntityScope;
use Illuminate\Database\Eloquent\Builder;

class PerformanceLeaderboardService
{
    private const TOP_LIMIT = 5;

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
    public function forRanking(?EmployeePerformanceRanking $ranking, string $scope = 'company'): array
    {
        if (! $ranking || $ranking->entity_id === null) {
            return $this->emptyPayload($scope);
        }

        $scope = $this->normalizeScope($ranking, $scope);
        $rows = $this->rankedRows($ranking, $scope);
        $ownIndex = collect($rows)->search(fn (array $row): bool => $row['is_self']);
        $ownRow = $ownIndex !== false ? $rows[$ownIndex] : null;

        return [
            'scope' => $scope,
            'top_rows' => array_slice($rows, 0, self::TOP_LIMIT),
            'own_row' => $ownRow,
            'own_in_top' => $ownIndex !== false && $ownIndex < self::TOP_LIMIT,
            'total_ranked' => count($rows),
            'gap_to_next' => $this->gapToNext($rows, $ownIndex),
            'is_top_rank' => $ownIndex === 0,
            'movement' => $this->movement($ranking, $scope, $ownRow),
        ];
    }

    /**
     * @return array{
     *     scope: string,
     *     top_rows: list<array{rank: int, name: string, score: float, is_self: bool}>,
     *     own_row: null,
     *     own_in_top: bool,
     *     total_ranked: int,
     *     gap_to_next: null,
     *     is_top_rank: bool,
     *     movement: null
     * }
     */
    private function emptyPayload(string $scope): array
    {
        return [
            'scope' => $scope,
            'top_rows' => [],
            'own_row' => null,
            'own_in_top' => false,
            'total_ranked' => 0,
            'gap_to_next' => null,
            'is_top_rank' => false,
            'movement' => null,
        ];
    }

    /**
     * @return list<array{rank: int, name: string, score: float, is_self: bool}>
     */
    private function rankedRows(EmployeePerformanceRanking $ranking, string $scope): array
    {
        return $this->peerQuery($ranking, $scope)
            ->orderByDesc('final_score')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn (EmployeePerformanceRanking $peer, int $index): array => [
                'rank' => $index + 1,
                'name' => $peer->employee?->full_name ?? 'Unavailable Employee',
                'score' => (float) $peer->final_score,
                'is_self' => (int) $peer->employee_id === (int) $ranking->employee_id,
            ])
            ->all();
    }

    private function peerQuery(EmployeePerformanceRanking $ranking, string $scope): Builder
    {
        return EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('evaluation_period_id', $ranking->evaluation_period_id)
            ->where('entity_id', $ranking->entity_id)
            ->when(
                $scope === 'department',
                fn (Builder $query): Builder => $query->where('department_id', $ranking->department_id)
            )
            ->when(
                $scope === 'position',
                fn (Builder $query): Builder => $query->where('position_id', $ranking->position_id)
            )
            ->whereHas('employee', function (Builder $query) use ($ranking): void {
                $query->withoutGlobalScope(EntityScope::class)
                    ->where(function (Builder $query) use ($ranking): void {
                        $query->whereKey($ranking->employee_id)
                            ->orWhere(function (Builder $query): void {
                                $query->where('employee_number', 'not like', 'BOT-%')
                                    ->active();
                            });
                    });
            })
            ->with(['employee' => function ($query): void {
                $query->withoutGlobalScope(EntityScope::class)
                    ->select(['id', 'first_name', 'middle_name', 'last_name', 'suffix', 'employee_number']);
            }]);
    }

    /**
     * @param  list<array{rank: int, name: string, score: float, is_self: bool}>  $rows
     * @return array{rank: int, points: float}|null
     */
    private function gapToNext(array $rows, int|false $ownIndex): ?array
    {
        if ($ownIndex === false || $ownIndex === 0) {
            return null;
        }

        return [
            'rank' => $rows[$ownIndex - 1]['rank'],
            'points' => round(max(0.0, $rows[$ownIndex - 1]['score'] - $rows[$ownIndex]['score']), 1),
        ];
    }

    /**
     * @param  array{rank: int, name: string, score: float, is_self: bool}|null  $ownRow
     * @return array{direction: string, delta: int, previous_rank: int, previous_period: string|null}|null
     */
    private function movement(EmployeePerformanceRanking $ranking, string $scope, ?array $ownRow): ?array
    {
        if ($ownRow === null) {
            return null;
        }

        $previousRanking = $this->previousRanking($ranking);
        $previousRank = $previousRanking?->getAttribute($this->rankColumn($scope));

        if ($previousRank === null) {
            return null;
        }

        $delta = (int) $previousRank - $ownRow['rank'];

        return [
            'direction' => match (true) {
                $delta > 0 => 'up',
                $delta < 0 => 'down',
                default => 'same',
            },
            'delta' => abs($delta),
            'previous_rank' => (int) $previousRank,
            'previous_period' => $previousRanking->evaluationPeriod?->name,
        ];
    }

    private function previousRanking(EmployeePerformanceRanking $ranking): ?EmployeePerformanceRanking
    {
        $currentPeriod = $ranking->evaluationPeriod;

        if (! $currentPeriod?->start_date) {
            return null;
        }

        return EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('employee_id', $ranking->employee_id)
            ->where('evaluation_period_id', '!=', $ranking->evaluation_period_id)
            ->with(['evaluationPeriod' => fn ($query) => $query->withoutGlobalScope(EntityScope::class)])
            ->get()
            ->filter(fn (EmployeePerformanceRanking $candidate): bool => (bool) $candidate->evaluationPeriod?->start_date?->lt($currentPeriod->start_date))
            ->sortByDesc(fn (EmployeePerformanceRanking $candidate): int => $candidate->evaluationPeriod->start_date->getTimestamp())
            ->first();
    }

    private function normalizeScope(EmployeePerformanceRanking $ranking, string $scope): string
    {
        return match (true) {
            $scope === 'department' && $ranking->department_id !== null => 'department',
            $scope === 'position' && $ranking->position_id !== null => 'position',
            default => 'company',
        };
    }

    private function rankColumn(string $scope): string
    {
        return match ($scope) {
            'department' => 'rank_department',
            'position' => 'rank_position',
            default => 'rank_overall',
        };
    }
}
