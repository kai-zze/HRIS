<?php

namespace App\Filament\Employee\Resources\MyLeaveRequests\Pages;

use App\Enums\RequestStatus;
use App\Filament\Employee\Resources\MyLeaveRequests\MyLeaveRequestResource;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateMyLeaveRequest extends CreateRecord
{
    protected static string $resource = MyLeaveRequestResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $employee = auth()->user()?->employeeProfile();

        if (! $employee) {
            Notification::make()
                ->title('No Employee Profile Linked')
                ->body('Unable to file leave: your account is not associated with an active employee record.')
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'leave_type_id' => 'No active employee profile linked to user.',
            ]);
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'data.end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        if (! empty($data['is_half_day'])) {
            $days = 0.5;
        } else {
            $days = $startDate->diffInDaysFiltered(fn (Carbon $date) => ! $date->isWeekend(), $endDate) + 1;
        }

        // Validate credit balance only for paid leave types
        $leaveType = LeaveType::withoutGlobalScopes()->find($data['leave_type_id']);
        $isPaidLeave = $leaveType ? (bool) $leaveType->is_paid : true;

        if ($isPaidLeave) {
            $leaveBalanceService = app(LeaveBalanceService::class);
            $available = $leaveBalanceService->getAvailableBalance($employee, $data['leave_type_id'], (int) $startDate->year);

            if ($available < $days) {
                Notification::make()
                    ->title('Insufficient Leave Balance')
                    ->body(sprintf('You only have %.1f day(s) remaining for this leave type, but requested %.1f day(s).', $available, $days))
                    ->danger()
                    ->send();

                throw ValidationException::withMessages([
                    'data.leave_type_id' => sprintf('Insufficient leave credits. Remaining: %.1f, Requested: %.1f', $available, $days),
                ]);
            }
        }

        $data['employee_id'] = $employee->id;
        $data['manager_id'] = $employee->supervisor?->user_id;
        $data['number_of_days'] = $days;
        $data['status'] = RequestStatus::Pending;

        return $data;
    }

    protected function afterCreate(): void
    {
        app(LeaveBalanceService::class)->addPending($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
