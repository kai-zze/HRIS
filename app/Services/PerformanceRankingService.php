<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\DailyTimeRecord;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\EmployeeCommendation;
use App\Models\EmployeePerformanceRanking;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceEvaluation;
use App\Models\TrainingParticipant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerformanceRankingService
{
    /**
     * Compute 5-factor weighted performance scores and rankings for an evaluation period.
     */
    public function computePeriodRankings(EvaluationPeriod $period): Collection
    {
        $employeeQuery = Employee::withoutGlobalScopes()
            ->select(['id', 'entity_id', 'department_id', 'position_id']);

        if ($period->entity_id) {
            $employeeQuery->where('entity_id', $period->entity_id);
        }

        $employees = $employeeQuery->get();
        $employeeIds = $employees->pluck('id');

        $evalScores = PerformanceEvaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('status', ['Submitted', 'Approved'])
            ->selectRaw('employee_id, AVG(score) as avg_score')
            ->groupBy('employee_id')
            ->pluck('avg_score', 'employee_id');

        $dtr = DailyTimeRecord::withoutGlobalScopes()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('record_date', [$period->start_date, $period->end_date])
            ->selectRaw(
                'employee_id, SUM(late_minutes) as late, SUM(undertime_minutes) as undertime, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as absent',
                [AttendanceStatus::Absent->value]
            )
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $trainingCounts = TrainingParticipant::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'Completed')
            ->whereHas('program', function ($q) use ($period) {
                $q->withoutEntityScope()
                    ->whereBetween('start_date', [$period->start_date, $period->end_date]);
            })
            ->selectRaw('employee_id, COUNT(*) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id');

        $disciplinaryPoints = DisciplinaryRecord::withoutGlobalScopes()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('incident_date', [$period->start_date, $period->end_date])
            ->whereNotIn('sanction', ['Exonerated'])
            ->selectRaw('employee_id, SUM(penalty_points) as points')
            ->groupBy('employee_id')
            ->pluck('points', 'employee_id');

        $commendationPoints = EmployeeCommendation::withoutGlobalScopes()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('awarded_at', [$period->start_date, $period->end_date])
            ->selectRaw('employee_id, SUM(score_points) as points')
            ->groupBy('employee_id')
            ->pluck('points', 'employee_id');

        $existing = EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('evaluation_period_id', $period->id)
            ->whereIn('employee_id', $employeeIds)
            ->get()
            ->keyBy('employee_id');

        $wEval = $period->weight_evaluation ?: 50;
        $wAtt = $period->weight_attendance ?: 20;
        $wTrain = $period->weight_training ?: 15;
        $wDisc = $period->weight_discipline ?: 10;
        $wComm = $period->weight_commendations ?: 5;
        $totalWeight = $wEval + $wAtt + $wTrain + $wDisc + $wComm;

        $computedRankings = collect();

        foreach ($employees as $employee) {
            $evalScore = $evalScores->has($employee->id)
                ? (float) $evalScores->get($employee->id)
                : 85.0;

            $employeeDtr = $dtr->get($employee->id);
            $attPenalty = ((float) ($employeeDtr->late ?? 0) * 0.1)
                + ((float) ($employeeDtr->undertime ?? 0) * 0.1)
                + ((int) ($employeeDtr->absent ?? 0) * 10);
            $attScore = (float) max(0, min(100, 100 - $attPenalty));

            $trainingCount = (int) ($trainingCounts->get($employee->id) ?? 0);
            $trainingScore = $trainingCount > 0
                ? (float) min(100, 70 + ($trainingCount * 15))
                : 75.0;

            $penaltyPoints = (float) ($disciplinaryPoints->get($employee->id) ?? 0);
            $discScore = (float) max(0, min(100, 100 - $penaltyPoints));

            $commScore = $commendationPoints->has($employee->id)
                ? (float) min(100, 60 + (float) $commendationPoints->get($employee->id))
                : 70.0;

            $rawWeighted = (
                ($evalScore * $wEval) +
                ($attScore * $wAtt) +
                ($trainingScore * $wTrain) +
                ($discScore * $wDisc) +
                ($commScore * $wComm)
            ) / ($totalWeight ?: 100);

            $calculatedTotal = round($rawWeighted, 2);

            $ranking = $existing->get($employee->id)
                ?? new EmployeePerformanceRanking([
                    'evaluation_period_id' => $period->id,
                    'employee_id' => $employee->id,
                ]);

            $manualAdj = (float) ($ranking->manual_adjustment_score ?? 0);
            $finalScore = max(0, min(100, round($calculatedTotal + $manualAdj, 2)));

            $ranking->fill([
                'entity_id' => $employee->entity_id,
                'department_id' => $employee->department_id,
                'position_id' => $employee->position_id,
                'evaluation_score' => $evalScore,
                'attendance_score' => $attScore,
                'training_score' => $trainingScore,
                'discipline_score' => $discScore,
                'commendation_score' => $commScore,
                'calculated_total_score' => $calculatedTotal,
                'manual_adjustment_score' => $manualAdj,
                'final_score' => $finalScore,
            ]);
            $computedRankings->push($ranking);
        }

        $this->recalculateRanks($period, $computedRankings);

        return EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('evaluation_period_id', $period->id)
            ->orderBy('rank_overall')
            ->get();
    }

    /**
     * Recalculate peer-group ranks (overall entity, department, position).
     */
    public function recalculateRanks(EvaluationPeriod $period, ?Collection $rankings = null): void
    {
        $rankings ??= EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('evaluation_period_id', $period->id)
            ->get();

        if ($rankings->isEmpty()) {
            return;
        }

        $assignRanks = function (Collection $group, string $column): void {
            $group->sortByDesc('final_score')
                ->values()
                ->each(function (EmployeePerformanceRanking $item, int $index) use ($column): void {
                    $item->setAttribute($column, $index + 1);
                });
        };

        foreach ($rankings->groupBy('entity_id') as $entityGroup) {
            $assignRanks($entityGroup, 'rank_overall');

            foreach ($entityGroup->whereNotNull('department_id')->groupBy('department_id') as $deptGroup) {
                $assignRanks($deptGroup, 'rank_department');
            }

            foreach ($entityGroup->whereNotNull('position_id')->groupBy('position_id') as $posGroup) {
                $assignRanks($posGroup, 'rank_position');
            }
        }

        DB::transaction(function () use ($rankings): void {
            foreach ($rankings as $ranking) {
                if ($ranking->isDirty()) {
                    $ranking->save();
                }
            }
        });
    }

    /**
     * Apply HR manual adjustment with an audit justification.
     */
    public function applyManualAdjustment(EmployeePerformanceRanking $ranking, float $adjustment, string $reason): void
    {
        $calculated = (float) $ranking->calculated_total_score;
        $finalScore = max(0, min(100, round($calculated + $adjustment, 2)));

        $ranking->update([
            'manual_adjustment_score' => $adjustment,
            'manual_adjustment_reason' => $reason,
            'final_score' => $finalScore,
        ]);

        $this->recalculateRanks($ranking->evaluationPeriod);
    }

    /**
     * Finalize the evaluation period and freeze rankings.
     */
    public function finalizePeriod(EvaluationPeriod $period, int $userId): void
    {
        $period->update([
            'status' => 'Finalized',
            'finalized_at' => now(),
            'finalized_by' => $userId,
        ]);

        EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('evaluation_period_id', $period->id)
            ->update(['is_finalized' => true]);
    }
}
