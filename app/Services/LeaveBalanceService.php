<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Support\Facades\DB;

class LeaveBalanceService
{
    /**
     * Allocate default credits to an employee for a specific year.
     *
     * @return int Number of credit rows created. Existing rows are kept.
     */
    public function allocateYearlyCredits(Employee $employee, int $year): int
    {
        $leaveTypes = LeaveType::withoutEntityScope()
            ->where('is_active', true)
            ->where(function ($q) use ($employee) {
                $q->whereNull('entity_id')->orWhere('entity_id', $employee->entity_id);
            })->get();

        $created = 0;

        foreach ($leaveTypes as $type) {
            $credit = LeaveCredit::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'leave_type_id' => $type->id,
                    'year' => $year,
                ],
                [
                    'allocated_days' => $type->default_credit_days,
                    'used_days' => 0,
                    'pending_days' => 0,
                    'remaining_days' => $type->default_credit_days,
                ]
            );

            if ($credit->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Allocate default credits for all active employees in a year.
     *
     * @return int Number of credit rows created. Existing rows are kept.
     */
    public function allocateYearlyCreditsForYear(int $year, ?int $entityId = null): int
    {
        $leaveTypes = LeaveType::withoutEntityScope()
            ->where('is_active', true)
            ->when($entityId !== null, fn ($q) => $q->where(function ($sub) use ($entityId): void {
                $sub->whereNull('entity_id')->orWhere('entity_id', $entityId);
            }))
            ->get(['id', 'entity_id', 'default_credit_days']);

        if ($leaveTypes->isEmpty()) {
            return 0;
        }

        $query = Employee::withoutEntityScope()
            ->whereNotIn('employment_status', [
                EmploymentStatus::Resigned->value,
                EmploymentStatus::Terminated->value,
            ])
            ->select(['id', 'entity_id']);

        if ($entityId !== null) {
            $query->where('entity_id', $entityId);
        }

        $created = 0;
        $now = now();

        $query->chunkById(200, function ($employees) use ($leaveTypes, $year, $now, &$created): void {
            $employeeIds = $employees->pluck('id')->all();

            $existingPairs = LeaveCredit::query()
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->get(['employee_id', 'leave_type_id'])
                ->mapWithKeys(fn (LeaveCredit $credit): array => [
                    "{$credit->employee_id}:{$credit->leave_type_id}" => true,
                ])
                ->all();

            $rowsToInsert = [];

            foreach ($employees as $employee) {
                foreach ($leaveTypes as $type) {
                    if ($type->entity_id !== null && (int) $type->entity_id !== (int) $employee->entity_id) {
                        continue;
                    }

                    $pairKey = "{$employee->id}:{$type->id}";
                    if (isset($existingPairs[$pairKey])) {
                        continue;
                    }

                    $existingPairs[$pairKey] = true;
                    $rowsToInsert[] = [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                        'allocated_days' => $type->default_credit_days,
                        'used_days' => 0,
                        'pending_days' => 0,
                        'remaining_days' => $type->default_credit_days,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rowsToInsert !== []) {
                LeaveCredit::insert($rowsToInsert);
                $created += count($rowsToInsert);
            }
        });

        return $created;
    }

    /**
     * Get available balance for an employee.
     */
    public function getAvailableBalance(Employee $employee, int $leaveTypeId, int $year): float
    {
        $credit = LeaveCredit::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        if (! $credit) {
            return 0.0;
        }

        $remaining = (float) max(0, $credit->allocated_days - $credit->used_days);

        return (float) max(0, $remaining - $credit->pending_days);
    }

    /**
     * Check if employee has sufficient balance.
     */
    public function hasSufficientBalance(Employee $employee, int $leaveTypeId, float $days, int $year): bool
    {
        $credit = LeaveCredit::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        if (! $credit) {
            return false;
        }

        return ($credit->remaining_days - $credit->pending_days) >= $days;
    }

    /**
     * Reserve credits when a request is filed (pending approval).
     */
    public function addPending(LeaveRequest $request): void
    {
        if (! $this->isPaidLeave($request)) {
            return;
        }

        DB::transaction(function () use ($request): void {
            $credit = $this->creditFor($request);
            $days = (float) $request->number_of_days;

            $credit->pending_days = (float) $credit->pending_days + $days;
            $credit->remaining_days = max(0, (float) $credit->allocated_days - (float) $credit->used_days);
            $credit->save();
        });
    }

    /**
     * Release reserved credits when a request is rejected or cancelled.
     */
    public function releasePending(LeaveRequest $request): void
    {
        if (! $this->isPaidLeave($request)) {
            return;
        }

        DB::transaction(function () use ($request): void {
            $credit = $this->creditFor($request);
            $days = (float) $request->number_of_days;

            $credit->pending_days = max(0, (float) $credit->pending_days - $days);
            $credit->save();
        });
    }

    /**
     * Deduct from balance upon approval.
     */
    public function deductBalance(LeaveRequest $request): void
    {
        if (! $this->isPaidLeave($request)) {
            return;
        }

        DB::transaction(function () use ($request): void {
            $credit = $this->creditFor($request);
            $days = (float) $request->number_of_days;

            $credit->used_days = (float) $credit->used_days + $days;
            $credit->pending_days = max(0, (float) $credit->pending_days - $days);
            $credit->remaining_days = max(0, (float) $credit->allocated_days - (float) $credit->used_days);
            $credit->save();
        });
    }

    private function isPaidLeave(LeaveRequest $request): bool
    {
        $request->loadMissing('leaveType');

        return $request->leaveType ? (bool) $request->leaveType->is_paid : true;
    }

    private function creditFor(LeaveRequest $request): LeaveCredit
    {
        $year = (int) $request->start_date->format('Y');

        $credit = LeaveCredit::where('employee_id', $request->employee_id)
            ->where('leave_type_id', $request->leave_type_id)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($credit) {
            return $credit;
        }

        $request->loadMissing('leaveType');
        $defaultDays = $request->leaveType?->default_credit_days ?? 15;

        return LeaveCredit::create([
            'employee_id' => $request->employee_id,
            'leave_type_id' => $request->leave_type_id,
            'year' => $year,
            'allocated_days' => $defaultDays,
            'used_days' => 0,
            'pending_days' => 0,
            'remaining_days' => $defaultDays,
        ]);
    }
}
