<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected bool $shouldProvisionPortalAccount = false;

    protected ?string $portalPassword = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->shouldProvisionPortalAccount = (bool) ($data['create_portal_account'] ?? false);
        $this->portalPassword = $data['portal_password'] ?? null;

        unset($data['create_portal_account'], $data['portal_password']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (
            $this->shouldProvisionPortalAccount
            && $this->record instanceof Employee
            && filled($this->record->email)
            && filled($this->portalPassword)
        ) {
            $user = $this->record->provisionPortalAccount($this->record->email, $this->portalPassword);

            Notification::make()
                ->title('Portal Account Created')
                ->body("{$this->record->full_name} can now sign in at /portal/login using {$user->email}.")
                ->success()
                ->send();
        }
    }
}
