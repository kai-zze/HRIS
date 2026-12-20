<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use App\Services\EmployeeIdCardService;
use Carbon\Carbon;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('201 File Profile')
                    ->tabs([
                        Tab::make('Profile Overview')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make('Employee Identification')
                                    ->columns(4)
                                    ->schema([
                                        ImageEntry::make('photo_path')
                                            ->label('Photo')
                                            ->disk('public')
                                            ->state(fn (Employee $record): ?string => app(EmployeeIdCardService::class)->photoUrl($record))
                                            ->circular()
                                            ->extraImgAttributes(fn (Employee $record): array => ($url = app(EmployeeIdCardService::class)->photoUrl($record))
                                                ? [
                                                    'data-km-doc-url' => $url,
                                                    'data-km-doc-title' => $record->full_name,
                                                    'data-km-doc-pdf' => '0',
                                                    'class' => 'cursor-zoom-in',
                                                ]
                                                : []),
                                        TextEntry::make('employee_number')
                                            ->label('Employee ID')
                                            ->fontFamily('mono'),
                                        TextEntry::make('full_name')
                                            ->label('Full Name')
                                            ->weight('bold'),
                                        TextEntry::make('employment_status')
                                            ->label('Status'),
                                        TextEntry::make('entity.name')
                                            ->label('Entity'),
                                        TextEntry::make('department.name')
                                            ->label('Department')
                                            ->placeholder('—'),
                                        TextEntry::make('position.title')
                                            ->label('Position')
                                            ->placeholder('—'),
                                        TextEntry::make('supervisor.full_name')
                                            ->label('Supervisor')
                                            ->placeholder('—'),
                                        TextEntry::make('work_schedule')
                                            ->label('Work Schedule')
                                            ->state(function (Employee $record): string {
                                                if ($record->work_schedule_id && $record->workSchedule?->exists) {
                                                    return sprintf(
                                                        '%s (%s - %s)',
                                                        $record->workSchedule->name,
                                                        Carbon::parse($record->workSchedule->time_in)->format('g:i A'),
                                                        Carbon::parse($record->workSchedule->time_out)->format('g:i A'),
                                                    );
                                                }

                                                return $record->work_schedule ?: 'Entity Default';
                                            }),
                                    ]),

                                Section::make('Personal & Contact Info')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('birthdate')->date('F d, Y'),
                                        TextEntry::make('sex'),
                                        TextEntry::make('civil_status'),
                                        TextEntry::make('contact_number')->placeholder('—'),
                                        TextEntry::make('email')->placeholder('—'),
                                        TextEntry::make('residential_address')->columnSpanFull()->placeholder('—'),
                                    ]),

                                Section::make('Statutory Registrations (RA 10173 Masked)')
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('masked_tin')->label('BIR TIN'),
                                        TextEntry::make('masked_sss')->label('SSS Number'),
                                        TextEntry::make('masked_philhealth')->label('PhilHealth'),
                                        TextEntry::make('masked_pagibig')->label('Pag-IBIG MID'),
                                        TextEntry::make('bank_name')->label('Payroll Bank')->placeholder('—'),
                                        TextEntry::make('masked_bank_account')->label('Bank Account No.'),
                                        TextEntry::make('basic_salary')
                                            ->label('Basic Pay')
                                            ->money('PHP'),
                                    ]),
                            ]),

                        Tab::make('Movements & History')
                            ->icon('heroicon-o-arrows-right-left')
                            ->schema([
                                RepeatableEntry::make('movements')
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('effective_date')->date('F d, Y'),
                                        TextEntry::make('movement_type'),
                                        TextEntry::make('toEntity.short_name')->label('Destination Entity')->placeholder('—'),
                                        TextEntry::make('toPosition.title')->label('New Position')->placeholder('—'),
                                        TextEntry::make('new_salary')->label('Adjusted Salary')->money('PHP')->placeholder('—'),
                                        TextEntry::make('remarks')->columnSpanFull()->placeholder('—'),
                                    ]),
                            ]),

                        Tab::make('Uploaded Documents')
                            ->icon('heroicon-o-document-duplicate')
                            ->schema([
                                RepeatableEntry::make('documents')
                                    ->hiddenLabel()
                                    ->extraAttributes(['class' => 'km-flat-table'])
                                    ->table([
                                        TableColumn::make('Document Title'),
                                        TableColumn::make('Type'),
                                        TableColumn::make('Issue Date'),
                                        TableColumn::make('Expiry Date'),
                                        TableColumn::make('')->alignment('end'),
                                    ])
                                    ->schema([
                                        TextEntry::make('title')->weight('bold'),
                                        TextEntry::make('document_type'),
                                        TextEntry::make('issue_date')->date('M d, Y')->placeholder('—'),
                                        TextEntry::make('expiry_date')
                                            ->date('M d, Y')
                                            ->color(fn ($state) => $state && now()->parse($state)->isPast() ? 'danger' : 'warning')
                                            ->placeholder('No Expiration'),
                                        ViewEntry::make('file_path')
                                            ->alignEnd()
                                            ->view('filament.components.employee-document-actions'),
                                    ]),
                            ]),

                        Tab::make('Work Schedule')
                            ->icon('heroicon-o-calendar-days')
                            ->schema([
                                ViewEntry::make('schedule_calendar')
                                    ->hiddenLabel()
                                    ->view('filament.components.employee-schedule-tab')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
