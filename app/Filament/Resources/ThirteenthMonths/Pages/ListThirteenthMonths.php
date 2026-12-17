<?php

namespace App\Filament\Resources\ThirteenthMonths\Pages;

use App\Filament\Resources\ThirteenthMonths\ThirteenthMonthResource;
use App\Models\Entity;
use App\Models\User;
use App\Services\EntityContextService;
use App\Services\ThirteenthMonthService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListThirteenthMonths extends ListRecords
{
    protected static string $resource = ThirteenthMonthResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('compute_13th')
                ->label('Compute 13th Month Pay')
                ->icon('heroicon-o-calculator')
                ->color('primary')
                ->form([
                    Select::make('entity_id')
                        ->label('Entity')
                        ->options(function (): array {
                            $user = Auth::user();
                            $query = Entity::query()->where('is_active', true)->orderBy('name');
                            if ($user instanceof User && ! $user->hasGroupWideAccess()) {
                                $query->whereKey($user->entity_id ?? -1);
                            }

                            return $query->pluck('name', 'id')->all();
                        })
                        ->default(function (): ?int {
                            $user = Auth::user();
                            if ($user instanceof User && ! $user->hasGroupWideAccess()) {
                                return $user->entity_id;
                            }

                            return app(EntityContextService::class)->activeEntityId()
                                ?? Entity::query()->where('is_active', true)->value('id');
                        })
                        ->disabled(fn (): bool => Auth::user() instanceof User && ! Auth::user()->hasGroupWideAccess())
                        ->dehydrated()
                        ->required(),
                    TextInput::make('year')
                        ->label('Calendar Year')
                        ->numeric()
                        ->default((int) date('Y'))
                        ->required(),
                ])
                ->action(function (array $data) {
                    $user = Auth::user();
                    $entityId = ($user instanceof User && ! $user->hasGroupWideAccess())
                        ? (int) ($user->entity_id ?? -1)
                        : (int) $data['entity_id'];

                    $records = app(ThirteenthMonthService::class)->computeEntityThirteenthMonth(
                        $entityId,
                        (int) $data['year']
                    );

                    Notification::make()
                        ->title('13th Month Pay Computed')
                        ->body('Successfully generated 13th month records for '.count($records).' employees.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
