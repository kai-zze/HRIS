<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Enums\EmploymentStatus;
use App\Enums\RoleName;
use App\Exports\EmployeesExport;
use App\Filament\Actions\EmployeeQrBadgeAction;
use App\Filament\Actions\IssueEmployeeIdCardAction;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use App\Services\EntityContextService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
                TextColumn::make('employment_status')
                    ->label('Status')
                    ->sortable(),
                TextColumn::make('date_hired')
                    ->label('Date Hired')
                    ->date('F d, Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('entity_id')
                    ->label('Entity')
                    ->options(fn () => Entity::cachedOptions())
                    ->visible(fn () => Auth::user() instanceof User && Auth::user()->isSuperAdmin()),
                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn () => Department::query()->pluck('name', 'id')),
                SelectFilter::make('employment_status')
                    ->label('Employment Status')
                    ->options(EmploymentStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    IssueEmployeeIdCardAction::make(),
                    EmployeeQrBadgeAction::make(),
                    Action::make('createPortalAccount')
                        ->label('Create Portal Account')
                        ->icon('heroicon-o-user-plus')
                        ->color('gray')
                        ->visible(fn (Employee $record): bool => $record->user_id === null
                            && Auth::user() instanceof User
                            && (Auth::user()->isSuperAdmin() || Auth::user()->hasRole(RoleName::HrAdmin->value)))
                        ->schema([
                            TextInput::make('email')
                                ->label('Login Email')
                                ->email()
                                ->required()
                                ->default(fn (Employee $record): ?string => $record->email)
                                ->unique('users', 'email'),
                            TextInput::make('password')
                                ->label('Temporary Password')
                                ->required()
                                ->minLength(8)
                                ->default('Password123!'),
                        ])
                        ->action(function (Employee $record, array $data): void {
                            $user = $record->provisionPortalAccount($data['email'], $data['password']);

                            Notification::make()
                                ->title('Portal Account Created')
                                ->body("{$record->full_name} can now sign in at /portal/login using {$user->email}.")
                                ->success()
                                ->send();
                        }),
                    Action::make('print201')
                        ->label('Download 201 File (PDF)')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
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
