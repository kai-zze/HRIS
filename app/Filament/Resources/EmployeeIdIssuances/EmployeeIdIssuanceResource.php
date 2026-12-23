<?php

namespace App\Filament\Resources\EmployeeIdIssuances;

use App\Enums\IdCardType;
use App\Enums\IdIssuanceStatus;
use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\EmployeeIdIssuances\Pages\ListEmployeeIdIssuances;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\EmployeeIdIssuance;
use App\Models\Entity;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EmployeeIdIssuanceResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = EmployeeIdIssuance::class;

    protected static ?string $navigationLabel = 'Issued IDs';

    protected static ?string $modelLabel = 'Issued ID';

    protected static ?string $pluralModelLabel = 'Issued IDs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Core HR';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'issued-ids';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with([
                'employee:id,entity_id,employee_number,first_name,middle_name,last_name,suffix',
                'employee.entity:id,short_name',
                'issuedBy:id,name',
            ]);

        $user = Auth::user();

        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            return $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->where('entity_id', $user->entity_id ?? -1));
        }

        $activeEntityId = app(EntityContextService::class)->activeEntityId();

        if ($activeEntityId && $activeEntityId > 0) {
            return $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->where('entity_id', $activeEntityId));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('serial_number')
                    ->label('Serial')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('employee.employee_number')
                    ->label('Emp #')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable(['first_name', 'last_name'])
                    ->url(fn (EmployeeIdIssuance $record): ?string => $record->employee_id
                        ? EmployeeResource::getUrl('view', ['record' => $record->employee_id])
                        : null)
                    ->weight('medium'),
                TextColumn::make('employee.entity.short_name')
                    ->label('Entity')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('card_type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('issued_at')
                    ->label('Issued')
                    ->dateTime('M d, Y g:i A')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Valid Until')
                    ->date('M d, Y')
                    ->placeholder('No expiry')
                    ->color(fn ($state) => $state && now()->diffInDays($state, false) <= 60 ? 'danger' : 'gray'),
                TextColumn::make('print_count')
                    ->label('Prints')
                    ->alignCenter(),
                TextColumn::make('issuedBy.name')
                    ->label('Issued By')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(IdIssuanceStatus::class),
                SelectFilter::make('card_type')
                    ->label('Card Type')
                    ->options(IdCardType::class),
                SelectFilter::make('entity_id')
                    ->label('Entity')
                    ->options(fn () => Entity::cachedOptions())
                    ->visible(fn (): bool => Auth::user() instanceof User && Auth::user()->hasGroupWideAccess())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->where('entity_id', (int) $data['value']));
                    }),
            ])
            ->recordActions([
                Action::make('print')
                    ->label('Print PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn (EmployeeIdIssuance $record): bool => $record->isActive())
                    ->url(fn (EmployeeIdIssuance $record): string => route('employee.id-card.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-qr-code')
                    ->color('gray')
                    ->url(fn (EmployeeIdIssuance $record): string => route('public.id.verify', ['token' => $record->verification_token]))
                    ->openUrlInNewTab(),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (EmployeeIdIssuance $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('revocation_reason')
                            ->label('Reason for revocation')
                            ->required()
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->action(function (EmployeeIdIssuance $record, array $data): void {
                        $user = Auth::user();

                        abort_unless($user instanceof User, 403);

                        app(EmployeeIdCardService::class)->revoke(
                            $record,
                            $user,
                            $data['revocation_reason'] ?? null,
                        );

                        Notification::make()
                            ->title('ID card revoked')
                            ->body("Serial {$record->serial_number} is no longer valid.")
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('No ID cards issued yet')
            ->emptyStateDescription('Click Issue ID Card above to generate an employee ID card.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeIdIssuances::route('/'),
        ];
    }
}
