<?php

namespace App\Filament\Employee\Pages;

use App\Models\Employee;
use App\Models\EmployeePerformanceRanking;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceEvaluation;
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

    public function mount(): void
    {
        $user = auth()->user();
        $this->employee = $user?->employee ?? Employee::withoutGlobalScopes()->where('email', $user?->email)->first();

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
    }
}
