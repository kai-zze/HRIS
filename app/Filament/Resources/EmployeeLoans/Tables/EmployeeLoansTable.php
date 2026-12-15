<?php

namespace App\Filament\Resources\EmployeeLoans\Tables;

use App\Models\EmployeeLoan;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeeLoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.employee_number')
                    ->label('Emp #')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('employee.last_name')
                    ->label('Employee')
                    ->state(fn (EmployeeLoan $record): string => $record->employee
                        ? "{$record->employee->last_name}, {$record->employee->first_name}"
                        : '—')
                    ->searchable(),
                TextColumn::make('loan_type')
                    ->label('Loan Type')
                    ->sortable(),
                TextColumn::make('principal_amount')
                    ->label('Principal')
                    ->money('PHP')
                    ->alignRight(),
                TextColumn::make('amortization_per_cutoff')
                    ->label('Cutoff Deduction')
                    ->money('PHP')
                    ->color('warning')
                    ->alignRight(),
                TextColumn::make('balance_remaining')
                    ->label('Balance Remaining')
                    ->money('PHP')
                    ->weight('bold')
                    ->color(fn (EmployeeLoan $record) => $record->balance_remaining <= 0 ? 'success' : 'danger')
                    ->alignRight(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'active' => 'success',
                        'paid' => 'info',
                        'suspended', 'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pending Approval',
                        'paid' => 'Fully Paid',
                        default => ucfirst($state),
                    }),
                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->date('M d, Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending Approval',
                        'active' => 'Active',
                        'paid' => 'Fully Paid',
                        'suspended' => 'Suspended',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('loan_type')
                    ->options([
                        'SSS Salary Loan' => 'SSS Salary Loan',
                        'Pag-IBIG Multi-Purpose' => 'Pag-IBIG Multi-Purpose',
                        'Company Cash Advance' => 'Company Cash Advance',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (EmployeeLoan $record): bool => $record->status === 'pending')
                    ->action(function (EmployeeLoan $record): void {
                        $record->update(['status' => 'active']);
                        Notification::make()->title('Loan Approved & Activated')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (EmployeeLoan $record): bool => $record->status === 'pending')
                    ->action(function (EmployeeLoan $record): void {
                        $record->update(['status' => 'rejected']);
                        Notification::make()->title('Loan Request Rejected')->danger()->send();
                    }),
            ])
            ->defaultSort('start_date', 'desc');
    }
}
