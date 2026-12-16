<?php

use App\Enums\RoleName;
use App\Http\Controllers\EmployeeIdCardController;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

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

    abort_unless($user->hasGroupWideAccess() || $isOwnBadge || $isEntityHr, 403);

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

Route::get('/portal/my-documents/{document}', function (Request $request, int $document) {
    $user = Auth::user();

    abort_unless($user instanceof User, 403);

    $doc = EmployeeDocument::with('employee')->find($document);

    abort_unless($doc instanceof EmployeeDocument, 404);

    $isOwn = $user->employeeProfile()?->id === $doc->employee_id;
    $isEntityHr = $user->hasRole(RoleName::HrAdmin->value)
        && $doc->employee?->entity_id === $user->entity_id;

    abort_unless($user->hasGroupWideAccess() || $isOwn || $isEntityHr, 403);

    $isDownload = $request->boolean('download');
    $disposition = $isDownload ? 'attachment' : 'inline';
    $cacheHeaders = [
        'Cache-Control' => 'private, max-age=86400, must-revalidate',
    ];

    $media = method_exists($doc, 'getFirstMedia') ? $doc->getFirstMedia('document') : null;
    if ($media) {
        $optimizedPath = ! $isDownload && $media->hasGeneratedConversion('optimized')
            ? $media->getPath('optimized')
            : null;
        $filePath = ($optimizedPath && file_exists($optimizedPath)) ? $optimizedPath : $media->getPath();

        if (file_exists($filePath)) {
            $filename = $media->file_name ?: ($doc->title ?: 'document');

            return response()->file($filePath, array_merge($cacheHeaders, [
                'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
            ]))->setEtag(md5($filePath.'|'.filemtime($filePath)));
        }
    }

    if (filled($doc->file_path)) {
        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($doc->file_path)) {
                $path = Storage::disk($disk)->path($doc->file_path);
                $filename = $doc->file_name ?: basename($doc->file_path);

                return response()->file($path, array_merge($cacheHeaders, [
                    'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
                ]))->setEtag(md5($path.'|'.filemtime($path)));
            }
        }
    }

    abort(404, 'Document file not found.');
})->middleware('auth')->name('employee.document.view');
