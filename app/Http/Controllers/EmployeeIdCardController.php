<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeIdIssuance;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeIdCardController extends Controller
{
    public function download(
        Request $request,
        EmployeeIdIssuance $issuance,
        EmployeeIdCardService $service,
    ): StreamedResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $issuance = $service->findByToken($issuance->verification_token);
        abort_unless($issuance instanceof EmployeeIdIssuance, 404);

        $employee = $issuance->employee;
        abort_unless($employee instanceof Employee, 404);

        $isOwnCard = $user->employeeProfile()?->id === $employee->id;
        $isEntityHr = $service->canManage($user, $employee);

        abort_unless($isOwnCard || $isEntityHr, 403);
        abort_unless($issuance->isActive(), 403);

        if ($isEntityHr) {
            $service->markPrinted($issuance, $user);
        }

        $pdf = $service->makePdf($issuance);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'ID-Card-'.$issuance->serial_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function verify(string $token, EmployeeIdCardService $service)
    {
        $issuance = $service->findByToken($token);

        return response()
            ->view('public.id-verification', [
                'issuance' => $issuance,
                'photo' => $issuance?->employee ? $service->photoUrl($issuance->employee) : null,
                'theme' => $issuance ? $service->theme($issuance) : null,
            ])
            ->header('Cache-Control', 'no-store, max-age=0');
    }
}
