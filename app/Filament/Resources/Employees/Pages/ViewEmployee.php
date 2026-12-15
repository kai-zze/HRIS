<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Actions\CreatePortalAccountAction;
use App\Filament\Actions\EmployeeQrBadgeAction;
use App\Filament\Actions\IssueEmployeeIdCardAction;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreatePortalAccountAction::make(),
            IssueEmployeeIdCardAction::make(),
            EmployeeQrBadgeAction::make(),
            EditAction::make(),
        ];
    }
}
