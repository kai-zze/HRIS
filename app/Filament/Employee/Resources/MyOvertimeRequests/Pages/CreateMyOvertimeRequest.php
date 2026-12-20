<?php

namespace App\Filament\Employee\Resources\MyOvertimeRequests\Pages;

use App\Enums\RequestStatus;
use App\Filament\Employee\Resources\MyOvertimeRequests\MyOvertimeRequestResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateMyOvertimeRequest extends CreateRecord
{
    protected static string $resource = MyOvertimeRequestResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $employee = auth()->user()?->employeeProfile();

        if (! $employee) {
            Notification::make()
                ->title('No Employee Profile Linked')
                ->body('Unable to file overtime: your account is not associated with an active employee record.')
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'overtime_date' => 'No active employee profile linked to user.',
            ]);
        }

        $data['employee_id'] = $employee->id;
        $data['status'] = RequestStatus::Pending;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
