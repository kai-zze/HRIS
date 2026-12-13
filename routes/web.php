<?php

use App\Enums\RoleName;
use App\Http\Controllers\EmployeeIdCardController;
use App\Models\Employee;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/portal/attendance-badge/pdf/{employeeId}', function (int $employeeId) {
    $user = Auth::user();

    abort_unless($user instanceof User, 403);

    $employee = Employee::withoutGlobalScopes()
        ->with(['entity', 'department', 'position', 'user'])
        ->find($employeeId);

    abort_unless($employee instanceof Employee, 404);

    $isOwnBadge = $user->employeeProfile()?->id === $employee->id;
    $isEntityHr = $user->hasRole(RoleName::HrAdmin->value)
        && $employee->entity_id === $user->entity_id;

    abort_unless($user->isSuperAdmin() || $isOwnBadge || $isEntityHr, 403);

    $avatarPath = method_exists($employee, 'getFirstMediaPath')
        ? $employee->getFirstMediaPath('avatar')
        : null;

    if (! $avatarPath && $employee->photo_path) {
        $storageCandidate = storage_path('app/public/'.ltrim($employee->photo_path, '/'));
        $publicCandidate = public_path(ltrim($employee->photo_path, '/'));
        $avatarPath = file_exists($storageCandidate)
            ? $storageCandidate
            : (file_exists($publicCandidate) ? $publicCandidate : null);
    }

    $pdf = Pdf::loadView('pdf.employee-attendance-badge', [
        'employee' => $employee,
        'qrCode' => (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 10,
            'outputBase64' => true,
        ])))->render($employee->getQrPayload()),
        'logo' => $employee->entity?->logo_absolute_path,
        'photo' => $avatarPath,
        'initials' => strtoupper(substr($employee->first_name ?? '', 0, 1).substr($employee->last_name ?? '', 0, 1)),
        'roleLabel' => $employee->position?->name ?? $employee->user?->getRoleNames()->first() ?? 'Employee',
    ]);

    $pdf->setPaper([0, 0, 153.07, 242.65], 'portrait');

    return $pdf->stream('Attendance-Badge-'.$employee->employee_number.'.pdf');
})->middleware('auth')->name('employee.attendance-badge.pdf');

Route::get('/verify/id/{token}', [EmployeeIdCardController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:30,1')
    ->name('public.id.verify');

Route::get('/id-cards/{issuance}/pdf', [EmployeeIdCardController::class, 'download'])
    ->middleware('auth')
    ->name('employee.id-card.pdf');
