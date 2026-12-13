<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use App\Models\Employee;
use App\Models\EmployeeIdIssuance;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EmployeeIdIssuancesRelationManager extends RelationManager
{
    protected static string $relationship = 'idIssuances';

    protected static ?string $title = 'ID Card Issuance History';

    protected static ?string $recordTitleAttribute = 'serial_number';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = Auth::user();

        if (! $ownerRecord instanceof Employee || ! $user instanceof User) {
            return false;
        }

        return app(EmployeeIdCardService::class)->canManage($user, $ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('issuedBy'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('serial_number')
                    ->label('Serial')
                    ->fontFamily('mono')
                    ->searchable()
                    ->weight('bold'),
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
                TextColumn::make('issuedBy.name')
                    ->label('Issued By')
                    ->placeholder('System')
                    ->toggleable(),
                TextColumn::make('print_count')
                    ->label('Prints')
                    ->alignCenter(),
                TextColumn::make('last_printed_at')
                    ->label('Last Printed')
                    ->dateTime('M d, Y g:i A')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('revocation_reason')
                    ->label('Revocation Reason')
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Action::make('download')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn (EmployeeIdIssuance $record): bool => $record->isActive())
                    ->url(fn (EmployeeIdIssuance $record): string => route('employee.id-card.pdf', $record))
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
            ->emptyStateDescription('Use the ID Card action on the employee record to issue the first card.');
    }
}
