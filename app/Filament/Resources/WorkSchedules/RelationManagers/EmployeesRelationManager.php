<?php

namespace App\Filament\Resources\WorkSchedules\RelationManagers;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesRelationManager extends RelationManager
{
    protected static string $relationship = 'employees';

    protected static ?string $title = 'Assigned Employees';

    protected static ?string $recordTitleAttribute = 'full_name';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['department', 'position']))
            ->columns([
                TextColumn::make('employee_number')
                    ->label('ID')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label('Full Name')
                    ->searchable(['first_name', 'last_name'])
                    ->weight('bold'),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder('Unassigned')
                    ->sortable(),
                TextColumn::make('position.title')
                    ->label('Position')
                    ->placeholder('Unassigned')
                    ->sortable(),
                TextColumn::make('employment_status')
                    ->label('Status')
                    ->sortable(),
            ])
            ->headerActions([
                Action::make('assignEmployee')
                    ->label('Assign Employee')
                    ->icon('heroicon-o-user-plus')
                    ->form([
                        Select::make('employee_ids')
                            ->label('Employees')
                            ->multiple()
                            ->searchable()
                            ->options(function (): array {
                                /** @var WorkSchedule $schedule */
                                $schedule = $this->getOwnerRecord();

                                return Employee::withoutGlobalScopes()
                                    ->where('entity_id', $schedule->entity_id)
                                    ->where(function ($query) use ($schedule): void {
                                        $query->whereNull('work_schedule_id')
                                            ->orWhere('work_schedule_id', '!=', $schedule->id);
                                    })
                                    ->orderBy('last_name')
                                    ->get()
                                    ->mapWithKeys(fn (Employee $employee): array => [
                                        $employee->id => "{$employee->employee_number} — {$employee->full_name}",
                                    ])
                                    ->all();
                            })
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var WorkSchedule $schedule */
                        $schedule = $this->getOwnerRecord();
                        $label = sprintf(
                            '%s (%s - %s)',
                            $schedule->name,
                            Carbon::parse($schedule->time_in)->format('g:i A'),
                            Carbon::parse($schedule->time_out)->format('g:i A'),
                        );

                        $employees = Employee::withoutGlobalScopes()
                            ->whereIn('id', $data['employee_ids'])
                            ->get();

                        foreach ($employees as $employee) {
                            $employee->update([
                                'work_schedule_id' => $schedule->id,
                                'work_schedule' => $label,
                            ]);
                        }

                        Notification::make()
                            ->title('Employees Assigned')
                            ->body("Assigned {$employees->count()} employee(s) to {$schedule->name}.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('viewEmployee')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Employee $record): string => EmployeeResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('No employees assigned to this schedule yet')
            ->emptyStateDescription('Employees without a specific schedule fall back to the entity default schedule.');
    }
}
