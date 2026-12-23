<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Enums\EmploymentStatus;
use App\Exports\EmployeesExport;
use App\Filament\Actions\CreatePortalAccountAction;
use App\Filament\Actions\EmployeeQrBadgeAction;
use App\Filament\Actions\IssueEmployeeIdCardAction;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\EntityContextService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_number')
                    ->label('ID')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                ImageColumn::make('photo_path')
                    ->label('Photo')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('full_name')
                    ->label('Full Name')
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('entity.short_name')
                    ->label('Entity')
                    ->sortable()
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder('Unassigned')
                    ->sortable(),
                TextColumn::make('position.title')
                    ->label('Position')
                    ->placeholder('Unassigned')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('workSchedule.name')
                    ->label('Schedule')
                    ->state(function (Employee $record): string {
                        if ($record->work_schedule_id && $record->workSchedule?->exists) {
                            return sprintf(
                                '%s (%s – %s)',
                                $record->workSchedule->name,
                                Carbon::parse($record->workSchedule->time_in)->format('g:i A'),
                                Carbon::parse($record->workSchedule->time_out)->format('g:i A'),
                            );
                        }

                        return $record->work_schedule ?: 'Entity Default';
                    })
                    ->wrap()
                    ->sortable(),
                TextColumn::make('employment_status')
                    ->label('Status')
                    ->sortable(),
                TextColumn::make('date_hired')
                    ->label('Date Hired')
                    ->date('F d, Y')
                    ->sortable(),
                IconColumn::make('user_id')
                    ->label('Portal')
                    ->state(fn (Employee $record): bool => $record->user_id !== null)
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-minus-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn (Employee $record): string => $record->user_id ? 'Portal account active' : 'No portal account yet')
                    ->alignCenter(),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('entity_id')
                    ->label('Entity')
                    ->options(fn () => Entity::cachedOptions())
                    ->visible(fn () => Auth::user() instanceof User && Auth::user()->hasGroupWideAccess()),
                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn () => Department::query()->pluck('name', 'id')),
                SelectFilter::make('work_schedule_id')
                    ->label('Work Schedule')
                    ->options(fn () => WorkSchedule::query()
                        ->with('entity')
                        ->where('is_active', true)
                        ->get()
                        ->mapWithKeys(fn (WorkSchedule $ws): array => [
                            $ws->id => trim(sprintf(
                                '%s%s (%s – %s)',
                                $ws->entity?->short_name ? "[{$ws->entity->short_name}] " : '',
                                $ws->name,
                                Carbon::parse($ws->time_in)->format('g:i A'),
                                Carbon::parse($ws->time_out)->format('g:i A'),
                            )),
                        ])),
                SelectFilter::make('employment_status')
                    ->label('Employment Status')
                    ->options(EmploymentStatus::class),
                TernaryFilter::make('has_portal_account')
                    ->label('Portal Account')
                    ->placeholder('All employees')
                    ->trueLabel('With Portal Account')
                    ->falseLabel('Without Portal Account')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('user_id'),
                        false: fn ($query) => $query->whereNull('user_id'),
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                IssueEmployeeIdCardAction::make()
                    ->label('ID Card'),
                ActionGroup::make([
                    EmployeeQrBadgeAction::make(),
                    CreatePortalAccountAction::make(),
                    Action::make('print201')
                        ->label('Download 201 File (PDF)')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->visible(fn (Employee $record): bool => Auth::user()?->can('update', $record) ?? false)
                        ->action(function (Employee $record) {
                            $pdf = Pdf::loadView('pdf.employee-201', ['employee' => $record]);

                            return response()->streamDownload(
                                fn () => print ($pdf->output()),
                                "201-File-{$record->employee_number}.pdf"
                            );
                        }),
                ])
                    ->label('More actions')
                    ->icon('heroicon-m-ellipsis-horizontal')
                    ->color('gray')
                    ->tooltip('More actions'),
            ])
            ->toolbarActions([
                Action::make('exportExcel')
                    ->label('Export to Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function () {
                        return Excel::download(new EmployeesExport(EmployeeResource::getEloquentQuery()), 'KM100-Employees-'.date('Y-m-d').'.xlsx');
                    }),
                BulkActionGroup::make([
                    BulkAction::make('assignWorkSchedule')
                        ->label('Assign Work Schedule')
                        ->icon('heroicon-o-calendar-days')
                        ->visible(fn (): bool => EmployeeResource::canEdit(new Employee))
                        ->form([
                            Select::make('work_schedule_id')
                                ->label('Work Schedule')
                                ->options(fn () => WorkSchedule::query()
                                    ->with('entity')
                                    ->where('is_active', true)
                                    ->orderByDesc('is_default')
                                    ->get()
                                    ->mapWithKeys(fn (WorkSchedule $ws): array => [
                                        $ws->id => trim(sprintf(
                                            '%s%s (%s – %s)',
                                            $ws->entity?->short_name ? "[{$ws->entity->short_name}] " : '',
                                            $ws->name,
                                            Carbon::parse($ws->time_in)->format('g:i A'),
                                            Carbon::parse($ws->time_out)->format('g:i A'),
                                        )),
                                    ]))
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $schedule = WorkSchedule::withoutGlobalScopes()->findOrFail((int) $data['work_schedule_id']);
                            $label = sprintf(
                                '%s (%s - %s)',
                                $schedule->name,
                                Carbon::parse($schedule->time_in)->format('g:i A'),
                                Carbon::parse($schedule->time_out)->format('g:i A'),
                            );

                            foreach ($records as $employee) {
                                $employee->update([
                                    'work_schedule_id' => $schedule->id,
                                    'work_schedule' => $label,
                                ]);
                            }

                            Notification::make()
                                ->title('Work Schedule Assigned')
                                ->body("Assigned {$schedule->name} to {$records->count()} employee(s).")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('exportBulkExcel')
                        ->label('Export Selected to Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function (Collection $records) {
                            return Excel::download(
                                new EmployeesExport(Employee::query()->whereIn('id', $records->pluck('id'))),
                                'KM100-Employees-Selected.xlsx'
                            );
                        }),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No employees found in current scope')
            ->emptyStateDescription('Click New Employee to enroll a 201 file record.');
    }
}
