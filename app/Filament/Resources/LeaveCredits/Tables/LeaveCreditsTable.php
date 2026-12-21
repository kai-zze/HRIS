<?php

namespace App\Filament\Resources\LeaveCredits\Tables;

use App\Filament\Support\EntitySelect;
use App\Models\LeaveCredit;
use App\Models\LeaveType;
use App\Services\EntityContextService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeaveCreditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_name')->label('Employee')->searchable()->sortable()->weight('bold'),
                TextColumn::make('employee.employee_number')->label('Employee No.')->searchable()->toggleable(),
                TextColumn::make('employee.entity.short_name')
                    ->label('Entity')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('leaveType.name')->label('Leave Type'),
                TextColumn::make('year')->sortable(),
                TextColumn::make('allocated_days')->label('Allocated')->numeric(decimalPlaces: 1)->alignEnd(),
                TextColumn::make('used_days')->label('Used')->numeric(decimalPlaces: 1)->alignEnd(),
                TextColumn::make('pending_days')->label('Pending')->numeric(decimalPlaces: 1)->alignEnd(),
                TextColumn::make('remaining_days')
                    ->label('Remaining')
                    ->numeric(decimalPlaces: 1)
                    ->alignEnd()
                    ->weight('bold')
                    ->color(fn (LeaveCredit $record): string => (float) $record->remaining_days > 0 ? 'success' : 'danger'),
            ])
            ->defaultSort('year', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                EntitySelect::filter(relationship: 'employee')
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                SelectFilter::make('leave_type_id')
                    ->label('Leave Type')
                    ->options(fn (): array => LeaveType::withoutEntityScope()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('year')
                    ->options(fn (): array => LeaveCredit::query()
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('year', $data['value'])
                        : $query),
            ]);
    }
}
