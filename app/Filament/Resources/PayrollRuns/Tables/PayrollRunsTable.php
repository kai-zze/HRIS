<?php

namespace App\Filament\Resources\PayrollRuns\Tables;

use App\Models\PayrollRun;
use App\Services\BankExportService;
use App\Services\EntityContextService;
use App\Services\PayrollComplianceService;
use App\Services\PayrollComputationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PayrollRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entity.short_name')
                    ->label('Entity')
                    ->sortable()
                    ->visible(fn (): bool => ! app(EntityContextService::class)->isScopedToSingleEntity()),
                TextColumn::make('name')
                    ->label('Run Name')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('cutoff_period')
                    ->label('Cutoff Period')
                    ->state(fn (PayrollRun $record): string => sprintf(
                        '%s — %s',
                        $record->cutoff_start->format('M d, Y'),
                        $record->cutoff_end->format('M d, Y')
                    )),
                TextColumn::make('payout_date')
                    ->label('Payout Date')
                    ->date('M d, Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'review' => 'warning',
                        'approved' => 'success',
                        'locked' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('total_employees')
                    ->label('Employees')
                    ->alignCenter(),
                TextColumn::make('total_gross')
                    ->label('Total Gross')
                    ->money('PHP')
                    ->alignRight(),
                TextColumn::make('total_deductions')
                    ->label('Deductions')
                    ->money('PHP')
                    ->alignRight(),
                TextColumn::make('total_net')
                    ->label('Total Net Pay')
                    ->money('PHP')
                    ->weight('bold')
                    ->color('success')
                    ->alignRight(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'review' => 'Under Review',
                        'approved' => 'Approved',
                        'locked' => 'Locked',
                    ]),
                SelectFilter::make('period_type')
                    ->options([
                        'first_half' => '1st Half',
                        'second_half' => '2nd Half',
                        'thirteenth_month' => '13th Month',
                        'special' => 'Special',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
                ActionGroup::make([
                    Action::make('compute')
                        ->label('Generate / Recalculate')
                        ->icon('heroicon-o-calculator')
                        ->color('warning')
                        ->visible(fn (PayrollRun $record) => in_array($record->status, ['draft', 'review'], true) && (Auth::user()?->can('update', $record) ?? false))
                        ->requiresConfirmation()
                        ->modalHeading('Compute Payroll Items')
                        ->modalDescription('This will calculate basic pay, DTR attendance deductions, overtime, statutory contributions (SSS, PhilHealth, Pag-IBIG), withholding tax, and active loans for all active employees in this entity.')
                        ->action(function (PayrollRun $record) {
                            try {
                                app(PayrollComputationService::class)->computePayrollRun($record);
                            } catch (\RuntimeException $exception) {
                                Notification::make()
                                    ->title('Unable to Compute Payroll')
                                    ->body($exception->getMessage())
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $record->refresh();

                            Notification::make()
                                ->title('Payroll Computed Successfully')
                                ->body("Processed {$record->total_employees} employees with Net Pay of ₱".number_format((float) $record->total_net, 2))
                                ->success()
                                ->send();
                        }),

                    Action::make('approve')
                        ->label('Approve Payroll')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn (PayrollRun $record) => in_array($record->status, ['draft', 'review']) && (Auth::user()?->can('update', $record) ?? false))
                        ->requiresConfirmation()
                        ->modalDescription(function (PayrollRun $record): string {
                            $issues = app(PayrollComplianceService::class)->governmentIdIssues($record);

                            if ($issues === []) {
                                return 'This will mark the payroll run as approved.';
                            }

                            $names = collect($issues)->pluck('employee_name')->take(3)->implode(', ');
                            $remaining = count($issues) - 3;

                            return sprintf(
                                'Approval is blocked: %d employee(s) have non-zero statutory deductions or withholding tax with missing government IDs (%s%s).',
                                count($issues),
                                $names,
                                $remaining > 0 ? ', and '.$remaining.' more' : '',
                            );
                        })
                        ->action(function (PayrollRun $record) {
                            $issues = app(PayrollComplianceService::class)->governmentIdIssues($record);

                            if ($issues !== []) {
                                $details = collect($issues)
                                    ->take(5)
                                    ->map(fn (array $issue): string => sprintf(
                                        '%s (%s): %s',
                                        $issue['employee_name'],
                                        $issue['employee_number'],
                                        implode(', ', $issue['missing_ids']),
                                    ))
                                    ->implode('; ');
                                $remaining = count($issues) - 5;

                                Notification::make()
                                    ->title('Payroll Approval Blocked')
                                    ->body('Missing government IDs: '.$details.($remaining > 0 ? "; and {$remaining} more employee(s)." : '.'))
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            $record->update([
                                'status' => 'approved',
                                'approved_by' => Auth::id(),
                                'approved_at' => now(),
                            ]);
                            Notification::make()
                                ->title('Payroll Approved')
                                ->success()
                                ->send();
                        }),

                    Action::make('lock')
                        ->label('Lock Run (Finalize)')
                        ->icon('heroicon-o-lock-closed')
                        ->color('danger')
                        ->visible(fn (PayrollRun $record) => $record->status === 'approved' && (Auth::user()?->can('update', $record) ?? false))
                        ->requiresConfirmation()
                        ->action(function (PayrollRun $record) {
                            $record->update(['status' => 'locked']);
                            Notification::make()
                                ->title('Payroll Run Locked')
                                ->body('No further edits or recalculations can be made.')
                                ->warning()
                                ->send();
                        }),

                    Action::make('export_bank')
                        ->label('Export Bank File (CSV)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->visible(fn (PayrollRun $record): bool => Auth::user()?->can('update', $record) ?? false)
                        ->action(fn (PayrollRun $record) => app(BankExportService::class)->exportPayrollRunCsv($record)),

                    EditAction::make()
                        ->visible(fn (PayrollRun $record) => $record->status !== 'locked'),
                ]),
            ])
            ->defaultSort('cutoff_start', 'desc')
            ->paginated([25, 50, 100]);
    }
}
