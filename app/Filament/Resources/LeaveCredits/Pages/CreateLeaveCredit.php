<?php

namespace App\Filament\Resources\LeaveCredits\Pages;

use App\Filament\Resources\LeaveCredits\LeaveCreditResource;
use App\Models\Employee;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateLeaveCredit extends CreateRecord
{
    protected static string $resource = LeaveCreditResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $employee = Employee::withoutEntityScope()->find($data['employee_id'] ?? null);
        $user = Auth::user();

        abort_unless(
            $employee !== null && $user instanceof User && $user->canAccessEntity($employee->entity_id),
            403
        );

        $allocated = (float) ($data['allocated_days'] ?? 0);

        $data['allocated_days'] = $allocated;
        $data['used_days'] = 0;
        $data['pending_days'] = 0;
        $data['remaining_days'] = $allocated;

        return $data;
    }
}
