<?php

namespace App\Filament\Resources\LeaveCredits\Schemas;

use App\Models\Employee;
use App\Models\LeaveType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class LeaveCreditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leave Credit Details')
                    ->columns(2)
                    ->schema([
                        Select::make('employee_id')
                            ->label('Employee')
                            ->options(fn (): array => Employee::query()
                                ->orderBy('last_name')
                                ->orderBy('first_name')
                                ->get()
                                ->mapWithKeys(fn (Employee $employee): array => [
                                    $employee->id => "{$employee->full_name} ({$employee->employee_number})",
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(),
                        Select::make('leave_type_id')
                            ->label('Leave Type')
                            ->options(fn (): array => LeaveType::withoutEntityScope()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $defaultDays = LeaveType::withoutEntityScope()->find($state)?->default_credit_days;

                                if ($defaultDays !== null) {
                                    $set('allocated_days', $defaultDays);
                                }
                            })
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(),
                        TextInput::make('year')
                            ->numeric()
                            ->default((int) now()->year)
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated()
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('employee_id', $get('employee_id'))
                                    ->where('leave_type_id', $get('leave_type_id')),
                            ),
                        TextInput::make('allocated_days')
                            ->label('Allocated Days')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.5)
                            ->default(15)
                            ->required()
                            ->helperText('Remaining days are recalculated from allocated days minus used days.'),
                    ]),
            ]);
    }
}
