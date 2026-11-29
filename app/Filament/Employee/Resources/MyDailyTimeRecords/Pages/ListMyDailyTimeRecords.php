<?php

namespace App\Filament\Employee\Resources\MyDailyTimeRecords\Pages;

use App\Filament\Employee\Resources\MyDailyTimeRecords\MyDailyTimeRecordResource;
use App\Models\Employee;
use chillerlan\QRCode\QRCode;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListMyDailyTimeRecords extends ListRecords
{
    protected static string $resource = MyDailyTimeRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('myQrBadge')
                ->label('My Attendance QR ID')
                ->icon('heroicon-o-qr-code')
                ->color('primary')
                ->modalHeading('Employee Attendance QR ID Badge')
                ->modalDescription('Present this QR code at any KM100 terminal or optical QR scanner station.')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(function () {
                    $user = auth()->user();
                    $employee = $user?->employee ?? Employee::withoutGlobalScopes()->where('email', $user?->email)->first();
                    if (! $employee) {
                        return view('filament.components.empty-qr');
                    }
                    $qrCode = (new QRCode)->render($employee->employee_number);

                    return view('filament.components.employee-attendance-qr', [
                        'employee' => $employee,
                        'qrCode' => $qrCode,
                    ]);
                }),
        ];
    }
}
