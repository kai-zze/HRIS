<?php

namespace App\Filament\Employee\Pages;

use App\Models\EmergencyContact;
use App\Models\Employee;
use App\Models\EmployeeIdIssuance;
use App\Services\EmployeeIdCardService;
use BackedEnum;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class MyDigitalId extends Page
{
    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'My Self-Service';

    protected static ?string $navigationLabel = 'My Digital ID';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.employee.pages.my-digital-id';

    #[Locked]
    public ?Employee $employee = null;

    #[Locked]
    public ?EmployeeIdIssuance $issuance = null;

    #[Locked]
    public ?string $qrCode = null;

    #[Locked]
    public ?string $photoUrl = null;

    #[Locked]
    public ?EmergencyContact $emergencyContact = null;

    /** @var array<string, mixed> */
    #[Locked]
    public array $theme = [];

    public function mount(): void
    {
        $this->employee = auth()->user()?->employeeProfile();

        if (! $this->employee) {
            return;
        }

        $this->employee->loadMissing('emergencyContacts');
        $this->emergencyContact = $this->employee->emergencyContacts->first();

        $service = app(EmployeeIdCardService::class);
        $this->issuance = $service->activeIssuance($this->employee);

        if (! $this->issuance) {
            return;
        }

        $this->qrCode = $service->qrDataUri($this->issuance->verificationUrl());
        $this->photoUrl = $service->photoUrl($this->employee);
        $this->theme = $service->theme($this->issuance);
    }

    public function download(): StreamedResponse
    {
        $employee = auth()->user()?->employeeProfile();

        abort_unless($employee instanceof Employee, 404);

        $service = app(EmployeeIdCardService::class);
        $issuance = $service->activeIssuance($employee);

        abort_unless($issuance instanceof EmployeeIdIssuance, 404);

        $pdf = $service->makePdf($issuance);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'ID-Card-'.$issuance->serial_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
