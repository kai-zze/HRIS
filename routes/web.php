<?php

use App\Http\Controllers\EmployeeIdCardController;
use App\Http\Controllers\EmployeePortalAssetController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/portal/attendance-badge/pdf/{employeeId}', [EmployeePortalAssetController::class, 'attendanceBadge'])
    ->middleware('auth')
    ->name('employee.attendance-badge.pdf');

Route::get('/verify/id/{token}', [EmployeeIdCardController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:30,1')
    ->name('public.id.verify');

Route::get('/id-cards/{issuance}/pdf', [EmployeeIdCardController::class, 'download'])
    ->middleware('auth')
    ->name('employee.id-card.pdf');

Route::get('/portal/my-documents/{document}', [EmployeePortalAssetController::class, 'document'])
    ->middleware('auth')
    ->name('employee.document.view');
