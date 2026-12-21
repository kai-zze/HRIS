<?php

namespace App\Filament\Resources\LeaveCredits\Pages;

use App\Filament\Resources\LeaveCredits\LeaveCreditResource;
use App\Filament\Support\EntitySelect;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListLeaveCredits extends ListRecords
{
    protected static string $resource = LeaveCreditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateYearlyCredits')
                ->label('Generate Yearly Credits')
                ->color('success')
                ->modalHeading('Generate Yearly Leave Credits')
                ->modalDescription('Create missing leave credits for each employee, based on active leave type defaults. Existing credits are kept.')
                ->form([
                    TextInput::make('year')
                        ->label('Calendar Year')
                        ->numeric()
                        ->default((int) now()->year)
                        ->minValue(2000)
                        ->maxValue(2100)
                        ->required(),
                    EntitySelect::field('entity_id', required: false)
                        ->placeholder('All accessible entities'),
                ])
                ->action(function (array $data): void {
                    $user = Auth::user();
                    $entityId = ($user instanceof User && ! $user->hasGroupWideAccess())
                        ? (int) ($user->entity_id ?? -1)
                        : (filled($data['entity_id'] ?? null) ? (int) $data['entity_id'] : null);

                    $created = app(LeaveBalanceService::class)->allocateYearlyCreditsForYear(
                        (int) $data['year'],
                        $entityId
                    );

                    Notification::make()
                        ->title('Leave Credits Generated')
                        ->body("{$created} new leave credit row(s) created.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
