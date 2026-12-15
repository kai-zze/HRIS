<?php

namespace App\Filament\Actions;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\User;
use chillerlan\QRCode\QRCode;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;

class EmployeeQrBadgeAction
{
    public static function make(): Action
    {
        return Action::make('qrBadge')
            ->label('Attendance QR Badge')
            ->icon('heroicon-o-qr-code')
            ->color('gray')
            ->visible(fn (): bool => Auth::user() instanceof User
                && (Auth::user()->isSuperAdmin() || Auth::user()->hasRole(RoleName::HrAdmin->value)))
            ->modalHeading(fn (Employee $record): string => "Attendance QR ID — {$record->full_name}")
            ->modalDescription('Scan this QR code at the Attendance Scanner station or download/print it for the employee ID badge.')
            ->modalWidth('md')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->modalContent(function (Employee $record) {
                $record->loadMissing(['entity', 'department', 'position']);
                $qrCode = (new QRCode)->render($record->getQrPayload());

                return view('filament.components.employee-attendance-qr', [
                    'employee' => $record,
                    'qrCode' => $qrCode,
                ]);
            });
    }
}
