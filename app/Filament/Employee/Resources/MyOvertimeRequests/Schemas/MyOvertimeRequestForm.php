<?php

namespace App\Filament\Employee\Resources\MyOvertimeRequests\Schemas;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MyOvertimeRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        $recalculateHours = function (Get $get, Set $set): void {
            $start = $get('start_time');
            $end = $get('end_time');

            if (blank($start) || blank($end)) {
                return;
            }

            $startTime = Carbon::parse($start);
            $endTime = Carbon::parse($end);
            if ($endTime->lte($startTime)) {
                $endTime->addDay();
            }

            $set('hours_requested', round($startTime->diffInMinutes($endTime) / 60, 2));
        };

        return $schema->components([
            Section::make('File Overtime Request')
                ->description('Submit an overtime request for HR review and approval.')
                ->schema([
                    Grid::make(2)->schema([
                        DatePicker::make('overtime_date')
                            ->label('Overtime Date')
                            ->native(false)
                            ->displayFormat('M d, Y')
                            ->default(now())
                            ->required(),
                        TextInput::make('hours_requested')
                            ->label('Hours Requested')
                            ->numeric()
                            ->step('0.25')
                            ->minValue(0.25)
                            ->maxValue(24)
                            ->default(2.00)
                            ->required(),
                        TimePicker::make('start_time')
                            ->label('Start Time')
                            ->seconds(false)
                            ->default('17:00:00')
                            ->live()
                            ->afterStateUpdated($recalculateHours)
                            ->required(),
                        TimePicker::make('end_time')
                            ->label('End Time')
                            ->seconds(false)
                            ->default('19:00:00')
                            ->live()
                            ->afterStateUpdated($recalculateHours)
                            ->required(),
                    ]),
                    Textarea::make('purpose')
                        ->label('Purpose / Tasks Completed')
                        ->rows(3)
                        ->required()
                        ->placeholder('Describe the overtime work or deliverable.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
