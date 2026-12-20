<?php

namespace App\Filament\Resources\OvertimeRequests\Tables;

use App\Enums\RequestStatus;
use App\Enums\RoleName;
use App\Filament\Support\EntitySelect;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\EntityContextService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class OvertimeRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable(['first_name', 'last_name'])
                    ->weight('bold'),
                TextColumn::make('employee.entity.short_name')
                    ->label('Entity')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('overtime_date')
                    ->label('OT Date')
                    ->date('M d, Y')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Time Window')
                    ->formatStateUsing(function (OvertimeRequest $record): string {
                        return sprintf(
                            '%s – %s',
                            Carbon::parse($record->start_time)->format('g:i A'),
                            Carbon::parse($record->end_time)->format('g:i A'),
                        );
                    }),
                TextColumn::make('hours_requested')
                    ->label('Hours')
                    ->numeric(2)
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->limit(35)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
            ])
            ->defaultSort('overtime_date', 'desc')
            ->filters([
                EntitySelect::filter(relationship: 'employee')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                SelectFilter::make('status')
                    ->options(RequestStatus::class),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $approved = 0;

                            foreach ($records as $record) {
                                if (! $record instanceof OvertimeRequest || ! static::canProcessOvertime($record)) {
                                    continue;
                                }

                                $record->update([
                                    'status' => RequestStatus::Approved,
                                    'hr_id' => Auth::id(),
                                    'hr_action_at' => now(),
                                ]);
                                $approved++;
                            }

                            Notification::make()
                                ->title("Approved {$approved} overtime request(s)")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('rejectSelected')
                        ->label('Reject Selected')
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $rejected = 0;

                            foreach ($records as $record) {
                                if (! $record instanceof OvertimeRequest || ! static::canProcessOvertime($record)) {
                                    continue;
                                }

                                $record->update([
                                    'status' => RequestStatus::Rejected,
                                    'hr_id' => Auth::id(),
                                    'hr_action_at' => now(),
                                ]);
                                $rejected++;
                            }

                            Notification::make()
                                ->title("Rejected {$rejected} overtime request(s)")
                                ->danger()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->recordActions([
                Action::make('hrApprove')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (OvertimeRequest $record): bool => static::canProcessOvertime($record))
                    ->action(function (OvertimeRequest $record): void {
                        $record->update([
                            'status' => RequestStatus::Approved,
                            'hr_id' => Auth::id(),
                            'hr_action_at' => now(),
                        ]);
                        Notification::make()->title('Overtime Request Approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (OvertimeRequest $record): bool => static::canProcessOvertime($record))
                    ->action(function (OvertimeRequest $record): void {
                        $record->update([
                            'status' => RequestStatus::Rejected,
                            'hr_id' => Auth::id(),
                            'hr_action_at' => now(),
                        ]);
                        Notification::make()->title('Overtime Request Rejected')->danger()->send();
                    }),
            ]);
    }

    public static function canProcessOvertime(OvertimeRequest $record): bool
    {
        if (! in_array($record->status, [RequestStatus::Pending, RequestStatus::ApprovedByManager], true)) {
            return false;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if (! $user->hasAnyRole([RoleName::Owner->value, RoleName::HrAdmin->value])) {
            return false;
        }

        if (! $user->canAccessEntity($record->employee?->entity_id)) {
            return false;
        }

        // Prevent HR from approving/rejecting their own overtime; Owner must review it.
        if ($record->employee?->user_id === $user->id && ! $user->isOwner()) {
            return false;
        }

        return true;
    }
}
