<?php

namespace App\Filament\Employee\Resources\MyDailyTimeRecords\Tables;

use App\Enums\AttendanceStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MyDailyTimeRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('record_date')
                    ->label('Date')
                    ->date('M d, Y')
                    ->description(fn ($record) => $record->record_date?->format('l'))
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('time_in')
                    ->label('Time In')
                    ->time('h:i A')
                    ->placeholder('—'),
                TextColumn::make('time_out')
                    ->label('Time Out')
                    ->time('h:i A')
                    ->placeholder('—'),
                TextColumn::make('late_minutes')
                    ->label('Late (mins)')
                    ->numeric()
                    ->alignCenter()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('undertime_minutes')
                    ->label('Undertime')
                    ->numeric()
                    ->alignCenter()
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('overtime_hours')
                    ->label('OT (hrs)')
                    ->numeric(1)
                    ->alignCenter()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
                TextColumn::make('regular_hours')
                    ->label('Rendered')
                    ->formatStateUsing(fn ($state) => sprintf('%.1f hrs', $state))
                    ->alignCenter()
                    ->weight('medium'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->defaultSort('record_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(AttendanceStatus::class),
            ]);
    }
}
