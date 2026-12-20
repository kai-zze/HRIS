<?php

namespace App\Filament\Resources\DailyTimeRecords\Tables;

use App\Enums\AttendanceStatus;
use App\Exports\MonthlyAttendanceSummaryExport;
use App\Filament\Pages\Attendance;
use App\Models\Employee;
use App\Models\User;
use App\Services\AttendanceService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Maatwebsite\Excel\Facades\Excel;

class DailyTimeRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('record_date')
                    ->label('Date')
                    ->date('M d, Y (D)')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('employee.employee_number')
                    ->label('ID')
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),
                TextColumn::make('employee.entity.short_name')
                    ->label('Entity'),
                TextColumn::make('time_in')
                    ->label('Time In')
                    ->time('g:i A')
                    ->placeholder('—'),
                TextColumn::make('time_out')
                    ->label('Time Out')
                    ->time('g:i A')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status'),
                TextColumn::make('late_minutes')
                    ->label('Late')
                    ->formatStateUsing(fn ($state) => $state > 0 ? "{$state}m" : '—')
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('undertime_minutes')
                    ->label('UT')
                    ->formatStateUsing(fn ($state) => $state > 0 ? "{$state}m" : '—')
                    ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('overtime_hours')
                    ->label('OT (Hrs)')
                    ->formatStateUsing(fn ($state) => $state > 0 ? "{$state}h" : '—')
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match (strtolower((string) ($state ?? ''))) {
                        'qr' => 'QR Scan',
                        'biometric' => 'QR / Biometric',
                        'web' => 'Web Portal',
                        default => 'Manual',
                    })
                    ->color(fn ($state) => match (strtolower((string) ($state ?? ''))) {
                        'qr' => 'success',
                        'biometric' => 'warning',
                        'web' => 'info',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('record_date', 'desc')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('status')
                    ->options(AttendanceStatus::class),
                SelectFilter::make('employee_id')
                    ->label('Employee')
                    ->relationship('employee', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Employee $record): string => $record->full_name)
                    ->searchable()
                    ->preload(false),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                Action::make('exportMonthlySummary')
                    ->label('Monthly Summary (Excel)')
                    ->icon('heroicon-o-document-chart-bar')
                    ->color('success')
                    ->action(function () {
                        return Excel::download(
                            new MonthlyAttendanceSummaryExport,
                            'KM100-Monthly-Attendance-Summary-'.date('Y-m').'.xlsx'
                        );
                    }),
                Action::make('scanQrAttendance')
                    ->label('Open QR Attendance Scanner')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->modalHeading('QR ID Attendance Terminal')
                    ->modalDescription('Scan employee QR IDs at the live Attendance & QR Scan terminal, or import an offline CSV backup.')
                    ->modalSubmitActionLabel('Import CSV')
                    ->form([
                        Placeholder::make('qr_status')
                            ->label('')
                            ->content(new HtmlString('
                                <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-5 dark:border-amber-900/60 dark:bg-amber-950/20">
                                    <div class="flex items-start gap-4">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:bg-amber-400/10 dark:text-amber-400">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM14.625 3.75c-.621 0-1.125.504-1.125 1.125v4.5c0 .621.504 1.125 1.125 1.125h4.5c.621 0 1.125-.504 1.125-1.125v-4.5c0-.621-.504-1.125-1.125-1.125h-4.5ZM17.25 14.625v2.25m0 0v2.25m0-2.25h2.25m-2.25 0h-2.25M14.625 17.25h-2.25m4.5-4.5v-2.25" />
                                            </svg>
                                        </div>
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <h4 class="font-bold text-sm text-zinc-900 dark:text-zinc-100">Contactless QR ID Timeclock</h4>
                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Live Terminal</span>
                                            </div>
                                            <p class="text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed">
                                                Employees scan their digital or printed company QR ID at the <strong>Attendance &amp; QR Scan</strong> terminal for instant Time In and Time Out.
                                                <a href="'.e(Attendance::getUrl()).'" class="font-semibold underline">Open the QR Scanner terminal</a>,
                                                or use the CSV import below to backfill offline punches.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            ')),
                        Section::make('Offline / Backup CSV Punch Import')
                            ->description('Upload a CSV file of employee punches to backfill or import offline attendance records.')
                            ->collapsed()
                            ->schema([
                                FileUpload::make('csv_file')
                                    ->label('Select Attendance CSV')
                                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                                    ->helperText('CSV Format: employee_number, YYYY-MM-DD, HH:MM, HH:MM'),
                            ]),
                    ])
                    ->action(function (array $data) {
                        if (empty($data['csv_file'])) {
                            Notification::make()
                                ->title('No CSV File Uploaded')
                                ->body('Select an attendance CSV file to import, or open the Attendance & QR Scan terminal for live QR scanning.')
                                ->info()
                                ->send();

                            return;
                        }

                        $filePath = Storage::path($data['csv_file']);
                        if (! file_exists($filePath)) {
                            return;
                        }

                        $attendanceService = app(AttendanceService::class);
                        $user = Auth::user();
                        $scopedEntityId = ($user instanceof User && ! $user->hasGroupWideAccess())
                            ? ($user->entity_id ?? -1)
                            : null;
                        $imported = 0;

                        if (($handle = fopen($filePath, 'r')) !== false) {
                            fgetcsv($handle); // employee_number, date, time_in, time_out
                            while (($row = fgetcsv($handle)) !== false) {
                                if (count($row) >= 4) {
                                    $empNumber = trim($row[0]);
                                    $date = trim($row[1]);
                                    $timeIn = trim($row[2]) ?: null;
                                    $timeOut = trim($row[3]) ?: null;

                                    $employee = Employee::query()
                                        ->when($scopedEntityId !== null, fn ($q) => $q->where('entity_id', $scopedEntityId))
                                        ->where('employee_number', $empNumber)
                                        ->first();
                                    if ($employee) {
                                        $attendanceService->computeAttendance(
                                            $employee,
                                            $date,
                                            $timeIn,
                                            $timeOut,
                                            'qr',
                                            'Imported from QR/Offline Timeclock'
                                        );
                                        $imported++;
                                    }
                                }
                            }
                            fclose($handle);
                        }

                        Notification::make()
                            ->title('Attendance Import Complete')
                            ->body("Processed {$imported} attendance punch records successfully.")
                            ->success()
                            ->send();
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
