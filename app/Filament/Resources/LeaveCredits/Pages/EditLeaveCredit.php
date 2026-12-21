<?php

namespace App\Filament\Resources\LeaveCredits\Pages;

use App\Filament\Resources\LeaveCredits\LeaveCreditResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLeaveCredit extends EditRecord
{
    protected static string $resource = LeaveCreditResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $allocated = (float) ($data['allocated_days'] ?? 0);
        $used = (float) $this->getRecord()->used_days;

        $data['allocated_days'] = $allocated;
        $data['remaining_days'] = max(0, $allocated - $used);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
