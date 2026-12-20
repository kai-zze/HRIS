<?php

namespace App\Services;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Scopes\EntityScope;
use Illuminate\Database\Eloquent\Builder;

class PayrollComplianceService
{
    /**
     * @return list<array{employee_id: int, employee_number: string, employee_name: string, missing_ids: list<string>}>
     */
    public function governmentIdIssues(PayrollRun $run): array
    {
        return $run->items()
            ->where(function (Builder $query): void {
                $query->where('sss_ee', '>', 0)
                    ->orWhere('sss_wisp_ee', '>', 0)
                    ->orWhere('philhealth_ee', '>', 0)
                    ->orWhere('pagibig_ee', '>', 0)
                    ->orWhere('withholding_tax', '>', 0);
            })
            ->with(['employee' => fn ($query) => $query->withoutGlobalScope(EntityScope::class)])
            ->get()
            ->map(function (PayrollItem $item): ?array {
                $employee = $item->employee;

                if (! $employee) {
                    return null;
                }

                $missingIds = [];

                if (blank($employee->tin)) {
                    $missingIds[] = 'TIN';
                }

                if (blank($employee->sss_number)) {
                    $missingIds[] = 'SSS';
                }

                if (blank($employee->philhealth_number)) {
                    $missingIds[] = 'PhilHealth';
                }

                if (blank($employee->pagibig_number)) {
                    $missingIds[] = 'Pag-IBIG';
                }

                if ($missingIds === []) {
                    return null;
                }

                return [
                    'employee_id' => $employee->id,
                    'employee_number' => (string) $employee->employee_number,
                    'employee_name' => $employee->full_name,
                    'missing_ids' => $missingIds,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
