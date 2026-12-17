<?php

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Enums\RequestStatus;
use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\EntityContextService;
use App\Services\LeaveBalanceService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')->label('Employee')->searchable()->sortable()->weight('bold'),
                TextColumn::make('employee.entity.short_name')
                    ->label('Entity')
                    ->sortable()
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('leaveType.name')->label('Leave Type'),
                TextColumn::make('start_date')->label('From')->date('M d, Y')->sortable(),
                TextColumn::make('end_date')->label('To')->date('M d, Y')->sortable(),
                TextColumn::make('number_of_days')->label('Days')->formatStateUsing(fn ($state) => "{$state}d")->weight('bold'),
                TextColumn::make('status')->label('Status')->color(fn ($state) => match ($state?->value ?? $state) {
                    'Approved' => 'success',
                    'Pending' => 'warning',
                    'Rejected', 'Cancelled' => 'danger',
                    default => 'info',
                }),
                TextColumn::make('reason')->label('Reason')->limit(30),
            ])
            ->defaultSort('start_date', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('entity_id')
                    ->label('Entity')
                    ->options(fn (): array => Entity::query()
                        ->where('is_active', true)
                        ->orderBy('short_name')
                        ->pluck('short_name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('employee', fn (Builder $eq): Builder => $eq->where('entity_id', $data['value']))
                        : $query)
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                SelectFilter::make('status')->options(RequestStatus::class),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $balanceService = app(LeaveBalanceService::class);
                            $approved = 0;

                            foreach ($records as $record) {
                                if (! ($record instanceof LeaveRequest)) {
                                    continue;
                                }

                                if (! static::canProcessLeave($record)) {
                                    continue;
                                }

                                if (! in_array($record->status, [RequestStatus::Pending, RequestStatus::ApprovedByManager], true)) {
                                    continue;
                                }

                                $record->update([
                                    'status' => RequestStatus::Approved,
                                    'hr_id' => Auth::id(),
                                    'hr_action_at' => now(),
                                ]);
                                $balanceService->deductBalance($record);
                                $approved++;
                            }

                            Notification::make()
                                ->title("Approved {$approved} leave request(s)")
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
                            $balanceService = app(LeaveBalanceService::class);
                            $rejected = 0;

                            foreach ($records as $record) {
                                if (! ($record instanceof LeaveRequest)) {
                                    continue;
                                }

                                if (! static::canProcessLeave($record)) {
                                    continue;
                                }

                                if (! in_array($record->status, [RequestStatus::Pending, RequestStatus::ApprovedByManager], true)) {
                                    continue;
                                }

                                $record->update(['status' => RequestStatus::Rejected]);
                                $balanceService->releasePending($record);
                                $rejected++;
                            }

                            Notification::make()
                                ->title("Rejected {$rejected} leave request(s)")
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
                    ->visible(fn (LeaveRequest $record): bool => static::canProcessLeave($record))
                    ->action(function (LeaveRequest $record) {
                        $record->update([
                            'status' => RequestStatus::Approved,
                            'hr_id' => Auth::id(),
                            'hr_action_at' => now(),
                        ]);
                        app(LeaveBalanceService::class)->deductBalance($record);
                        Notification::make()->title('Leave Approved & Deducted from Credits')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (LeaveRequest $record): bool => static::canProcessLeave($record))
                    ->action(function (LeaveRequest $record) {
                        $record->update(['status' => RequestStatus::Rejected]);
                        app(LeaveBalanceService::class)->releasePending($record);
                        Notification::make()->title('Leave Request Rejected')->danger()->send();
                    }),
            ]);
    }

    public static function canProcessLeave(LeaveRequest $record): bool
    {
        if (! in_array($record->status, [RequestStatus::Pending, RequestStatus::ApprovedByManager], true)) {
            return false;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if (! $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::HrAdmin->value])) {
            return false;
        }

        if (! $user->canAccessEntity($record->employee?->entity_id)) {
            return false;
        }

        // Prevent HR from approving/rejecting their own leave; Super Admin must review it.
        if ($record->employee?->user_id === $user->id && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }
}
