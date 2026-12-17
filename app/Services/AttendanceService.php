<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\DailyTimeRecord;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Compute and create or update DTR row based on time in/out and schedule.
     */
    public function computeAttendance(
        Employee $employee,
        string|Carbon $date,
        ?string $timeIn = null,
        ?string $timeOut = null,
        string $source = 'manual',
        ?string $remarks = null
    ): DailyTimeRecord {
        $recordDate = Carbon::parse($date)->startOfDay();

        // Check if day is holiday
        $holiday = Holiday::withoutEntityScope()
            ->where('holiday_date', $recordDate->toDateString())
            ->where(function ($q) use ($employee) {
                $q->whereNull('entity_id')->orWhere('entity_id', $employee->entity_id);
            })->first();

        // Check approved leave
        $approvedLeave = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $recordDate)
            ->whereDate('end_date', '>=', $recordDate)
            ->first();

        // Get applicable schedule (date-effective assignment -> base schedule -> entity default)
        $schedule = $employee->resolveScheduleForDate($recordDate);

        $schedIn = $schedule ? Carbon::parse($recordDate->toDateString().' '.$schedule->time_in) : Carbon::parse($recordDate->toDateString().' 08:00:00');
        $schedOut = $schedule ? Carbon::parse($recordDate->toDateString().' '.$schedule->time_out) : Carbon::parse($recordDate->toDateString().' 17:00:00');

        // Overnight shift support: schedule end before start means next day.
        $isOvernightSchedule = $schedOut->lte($schedIn);
        if ($isOvernightSchedule) {
            $schedOut->addDay();
        }

        $graceMinutes = $schedule ? $schedule->grace_period_minutes : 15;
        $breakMinutes = $schedule ? $schedule->break_minutes : 60;
        $standardHours = (float) config('hris.standard_daily_hours', 8.0);

        $lateMinutes = 0;
        $undertimeMinutes = 0;
        $regularHours = 0;
        $status = AttendanceStatus::Present;
        $isHalfDayLeave = (bool) ($approvedLeave && $approvedLeave->is_half_day);

        if ($approvedLeave && ! $isHalfDayLeave) {
            $status = AttendanceStatus::OnLeave;
        } elseif (! $timeIn && ! $timeOut) {
            $status = $approvedLeave
                ? AttendanceStatus::OnLeave
                : ($holiday ? AttendanceStatus::Holiday : AttendanceStatus::Absent);
        } else {
            $inTime = $timeIn ? Carbon::parse($recordDate->toDateString().' '.$timeIn) : null;
            $outTime = $timeOut ? Carbon::parse($recordDate->toDateString().' '.$timeOut) : null;

            // Overnight shift support: post-midnight clock-in belongs to next calendar day.
            if ($isOvernightSchedule && $inTime && $inTime->lt($schedIn->copy()->subHours(6))) {
                $inTime->addDay();
            }

            // Overnight shift support: time-out before time-in means next day.
            if ($inTime && $outTime && $outTime->lte($inTime)) {
                $outTime->addDay();
            } elseif ($isOvernightSchedule && ! $inTime && $outTime && $outTime->lt($schedIn->copy()->subHours(6))) {
                $outTime->addDay();
            }

            // Late computation
            if ($inTime && $inTime->gt($schedIn->copy()->addMinutes($graceMinutes))) {
                $lateMinutes = (int) abs($schedIn->diffInMinutes($inTime));
                $status = AttendanceStatus::Late;
            }

            // Undertime computation (only when both punches exist)
            if ($inTime && $outTime && $outTime->lt($schedOut)) {
                $undertimeMinutes = (int) abs($schedOut->diffInMinutes($outTime));
                $status = ($status === AttendanceStatus::Late)
                    ? AttendanceStatus::LateAndUndertime
                    : AttendanceStatus::Undertime;
            }

            // Regular working hours (skip full break deduction on short/half-day shifts <= 4h)
            if ($inTime && $outTime) {
                $rawMinutes = (int) abs($inTime->diffInMinutes($outTime));
                $appliedBreak = $rawMinutes > 240 ? $breakMinutes : 0;
                $totalMinutes = max(0, $rawMinutes - $appliedBreak);
                $regularHours = min($standardHours, round($totalMinutes / 60, 2));
            }

            if ($isHalfDayLeave) {
                $status = AttendanceStatus::OnLeave;
            }
        }

        // Check approved overtime for that date (require actual clock-in/out on non-absent day)
        $otRequest = OvertimeRequest::where('employee_id', $employee->id)
            ->where('overtime_date', $recordDate->toDateString())
            ->where('status', 'approved')
            ->first();

        $hasWorked = $timeIn && $timeOut && $status !== AttendanceStatus::Absent;
        $overtimeHours = ($otRequest && $hasWorked) ? (float) $otRequest->hours_requested : 0.0;

        $attributes = [
            'entity_id' => $employee->entity_id,
            'time_in' => $timeIn,
            'time_out' => $timeOut,
            'late_minutes' => $lateMinutes,
            'undertime_minutes' => $undertimeMinutes,
            'regular_hours' => $regularHours,
            'overtime_hours' => $overtimeHours,
            'status' => $status,
            'is_holiday' => (bool) $holiday,
            'holiday_id' => $holiday?->id,
            'leave_request_id' => $approvedLeave?->id,
            'overtime_request_id' => $otRequest?->id,
            'source' => $source,
            'remarks' => $remarks,
        ];

        $existing = DailyTimeRecord::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('record_date', $recordDate->toDateString())
            ->first();

        if ($existing) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return DailyTimeRecord::withoutGlobalScopes()->create([
            'employee_id' => $employee->id,
            'record_date' => $recordDate->toDateString(),
            ...$attributes,
        ]);
    }
}
