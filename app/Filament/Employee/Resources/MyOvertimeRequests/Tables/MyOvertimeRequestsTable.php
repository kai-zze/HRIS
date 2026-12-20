<?php

namespace App\Filament\Employee\Resources\MyOvertimeRequests\Tables;

use App\Enums\RequestStatus;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MyOvertimeRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('overtime_date')
                    ->label('OT Date')
                    ->date('M d, Y')
                    ->weight('bold')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Time Window')
                    ->formatStateUsing(fn (OvertimeRequest $record): string => sprintf(
                        '%s – %s',
                        Carbon::parse($record->start_time)->format('g:i A'),
                        Carbon::parse($record->end_time)->format('g:i A'),
                    )),
                TextColumn::make('hours_requested')
                    ->label('Hours')
                    ->numeric(2)
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (RequestStatus $state): string => match ($state) {
                        RequestStatus::Pending => 'warning',
                        RequestStatus::ApprovedByManager => 'info',
                        RequestStatus::Approved => 'success',
                        RequestStatus::Rejected, RequestStatus::Cancelled => 'danger',
                    }),
                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->limit(40)
                    ->wrap(),
            ])
            ->defaultSort('overtime_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(RequestStatus::class),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Cancel')
                    ->visible(fn (OvertimeRequest $record): bool => $record->status === RequestStatus::Pending),
            ]);
    }
}
