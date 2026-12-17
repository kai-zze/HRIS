<?php

namespace App\Services;

use App\Enums\EntityCode;
use App\Enums\IdCardType;
use App\Enums\IdIssuanceStatus;
use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\EmployeeIdIssuance;
use App\Models\User;
use Barryvdh\DomPDF\PDF;
use Carbon\CarbonInterface;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeIdCardService
{
    /** @var array<string, ?Employee> */
    private array $authorizedHrCache = [];

    public function activeIssuance(Employee $employee): ?EmployeeIdIssuance
    {
        $issuance = EmployeeIdIssuance::query()
            ->where('employee_id', $employee->id)
            ->where('status', IdIssuanceStatus::Active->value)
            ->latest('id')
            ->first();

        if (! $issuance) {
            return null;
        }

        if ($issuance->isExpired()) {
            $issuance->forceFill(['status' => IdIssuanceStatus::Expired])->save();

            return null;
        }

        return $this->loadIssuanceRelations($issuance);
    }

    public function ensureIssuance(
        Employee $employee,
        User $issuer,
        ?CarbonInterface $expiresAt = null,
        ?string $notes = null,
        bool $reissue = false,
    ): EmployeeIdIssuance {
        return DB::transaction(function () use ($employee, $issuer, $expiresAt, $notes, $reissue): EmployeeIdIssuance {
            $lockedEmployee = Employee::withoutGlobalScopes()
                ->with('entity')
                ->lockForUpdate()
                ->findOrFail($employee->id);

            $active = EmployeeIdIssuance::query()
                ->where('employee_id', $lockedEmployee->id)
                ->where('status', IdIssuanceStatus::Active->value)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($active && $active->isExpired()) {
                $active->forceFill(['status' => IdIssuanceStatus::Expired])->save();
                $active = null;
            }

            if ($active && ! $reissue) {
                return $this->loadIssuanceRelations($active);
            }

            if ($active && $reissue) {
                $active->forceFill([
                    'status' => IdIssuanceStatus::Replaced,
                    'revoked_at' => now(),
                    'revocation_reason' => 'Replaced by a new ID issuance.',
                ])->save();
            }

            $issuance = EmployeeIdIssuance::query()->create([
                'employee_id' => $lockedEmployee->id,
                'issued_by_id' => $issuer->id,
                'card_type' => $this->cardTypeFor($lockedEmployee),
                'status' => IdIssuanceStatus::Active,
                'serial_number' => $this->generateSerial($lockedEmployee),
                'verification_token' => Str::random(48),
                'issued_at' => now(),
                'expires_at' => $expiresAt,
                'notes' => $notes,
            ]);

            return $this->loadIssuanceRelations($issuance);
        });
    }

    public function findByToken(string $token): ?EmployeeIdIssuance
    {
        $issuance = EmployeeIdIssuance::query()
            ->where('verification_token', $token)
            ->first();

        return $issuance ? $this->loadIssuanceRelations($issuance) : null;
    }

    public function resolveEmployeeFromScan(string $raw): ?Employee
    {
        $token = $this->extractVerificationToken($raw);

        if ($token === null) {
            return null;
        }

        $issuance = $this->findByToken($token);

        if (! $issuance || ! $issuance->isActive()) {
            return null;
        }

        return $issuance->employee;
    }

    public function cardTypeFor(Employee $employee): IdCardType
    {
        $employee->loadMissing('user');

        $user = $employee->user;

        if ($user instanceof User && $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ])) {
            return IdCardType::Hr;
        }

        return IdCardType::Employee;
    }

    /**
     * @return array<string, mixed>
     */
    public function theme(EmployeeIdIssuance $issuance): array
    {
        $issuance->loadMissing('employee.entity');

        $entityCode = EntityCode::tryFrom((string) $issuance->employee?->entity?->code);
        $isHr = $issuance->card_type === IdCardType::Hr;

        return [
            'is_hr' => $isHr,
            'header' => $isHr ? '#312E81' : '#18181B',
            'header_soft' => $isHr ? '#3730A3' : '#27272A',
            'accent' => $isHr ? '#F59E0B' : ($entityCode?->brandHex() ?? '#F2851D'),
            'accent_accessible' => $isHr ? '#B45309' : ($entityCode?->brandAccessibleHex() ?? '#C2620A'),
            'soft' => $isHr ? '#EEF2FF' : ($entityCode?->brandSoftHex() ?? '#F4F4F5'),
            'brand' => $entityCode?->brandHex() ?? '#F2851D',
            'code' => $entityCode?->value ?? (string) ($issuance->employee?->entity?->code ?? 'KM100'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pdfData(EmployeeIdIssuance $issuance): array
    {
        $issuance = $this->loadIssuanceRelations($issuance);
        $employee = $issuance->employee;
        $theme = $this->theme($issuance);

        return [
            'issuance' => $issuance,
            'employee' => $employee,
            'entity' => $employee->entity,
            'theme' => $theme,
            'isHr' => $theme['is_hr'],
            'logo' => $employee->entity?->logo_absolute_path,
            'photo' => $this->photoPath($employee),
            'signature' => $this->signaturePath($employee),
            'hrSignature' => $this->hrSignaturePath($issuance),
            'initials' => $this->initials($employee),
            'qrCode' => $this->qrDataUri($issuance->verificationUrl()),
            'verificationUrl' => $issuance->verificationUrl(),
            'verificationBaseUrl' => url('/verify/id'),
            'emergencyContact' => $employee->emergencyContacts->first(),
            'roleLabel' => $employee->position?->title
                ?? $employee->position?->name
                ?? $employee->user?->getRoleNames()->first()
                ?? 'Employee',
        ];
    }

    public function makePdf(EmployeeIdIssuance $issuance): PDF
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.employee-id-card', $this->pdfData($issuance));
        $pdf->setPaper('letter', 'portrait');

        return $pdf;
    }

    public function markPrinted(EmployeeIdIssuance $issuance, User $user): void
    {
        $issuance->loadMissing('employee');

        if (! $this->canManage($user, $issuance->employee)) {
            return;
        }

        $issuance->forceFill([
            'print_count' => ((int) $issuance->print_count) + 1,
            'last_printed_at' => now(),
        ])->save();
    }

    public function revoke(EmployeeIdIssuance $issuance, User $user, ?string $reason = null): void
    {
        $issuance->loadMissing('employee');

        abort_unless($this->canManage($user, $issuance->employee), 403);

        if (! $issuance->status->isActive()) {
            return;
        }

        $issuance->forceFill([
            'status' => IdIssuanceStatus::Revoked,
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ])->save();
    }

    public function canManage(User $user, Employee $employee): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasRole(RoleName::HrAdmin->value)
            && $user->canAccessEntity($employee->entity_id);
    }

    public function photoUrl(Employee $employee): ?string
    {
        if (method_exists($employee, 'getFirstMediaUrl')) {
            $url = $employee->getFirstMediaUrl('avatar');

            if (filled($url)) {
                return $url;
            }
        }

        if (filled($employee->photo_path)) {
            return asset('storage/'.ltrim((string) $employee->photo_path, '/'));
        }

        return null;
    }

    public function signatureUrl(Employee $employee): ?string
    {
        if (filled($employee->signature_path)) {
            return asset('storage/'.ltrim((string) $employee->signature_path, '/'));
        }

        return null;
    }

    public function hrSignatureUrl(EmployeeIdIssuance $issuance): ?string
    {
        $hrEmployee = $this->authorizedHrEmployee($issuance);

        return $hrEmployee ? $this->signatureUrl($hrEmployee) : null;
    }

    protected function hrSignaturePath(EmployeeIdIssuance $issuance): ?string
    {
        $hrEmployee = $this->authorizedHrEmployee($issuance);

        return $hrEmployee ? $this->signaturePath($hrEmployee) : null;
    }

    protected function authorizedHrEmployee(EmployeeIdIssuance $issuance): ?Employee
    {
        $issuance->loadMissing(['issuedBy', 'employee']);

        $cacheKey = ($issuance->issued_by_id ?? 0).':'.($issuance->employee?->entity_id ?? 0);
        if (array_key_exists($cacheKey, $this->authorizedHrCache)) {
            return $this->authorizedHrCache[$cacheKey];
        }

        $issuerProfile = $issuance->issuedBy?->employeeProfile();
        if ($issuerProfile && filled($issuerProfile->signature_path)) {
            return $this->authorizedHrCache[$cacheKey] = $issuerProfile;
        }

        $entityId = $issuance->employee?->entity_id;
        if (! $entityId) {
            return $this->authorizedHrCache[$cacheKey] = null;
        }

        $hrUsers = User::query()
            ->with('employee')
            ->where('entity_id', $entityId)
            ->where('is_active', true)
            ->role(RoleName::HrAdmin->value)
            ->get();

        foreach ($hrUsers as $hrUser) {
            $profile = $hrUser->employee;
            if ($profile && filled($profile->signature_path)) {
                return $this->authorizedHrCache[$cacheKey] = $profile;
            }
        }

        return $this->authorizedHrCache[$cacheKey] = null;
    }

    public function qrDataUri(string $payload): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 10,
            'outputBase64' => true,
        ])))->render($payload);
    }

    protected function loadIssuanceRelations(EmployeeIdIssuance $issuance): EmployeeIdIssuance
    {
        $issuance->loadMissing([
            'employee' => fn ($query) => $query->withoutGlobalScopes()->with([
                'entity',
                'department',
                'position',
                'emergencyContacts',
                'user',
            ]),
            'issuedBy',
        ]);

        return $issuance;
    }

    protected function generateSerial(Employee $employee): string
    {
        $entityCode = EntityCode::tryFrom((string) $employee->entity?->code)?->value ?? 'KM100';
        $prefix = 'ID-'.$entityCode.'-'.now()->format('Y').'-';

        do {
            $serial = $prefix.Str::upper(Str::random(6));
        } while (EmployeeIdIssuance::query()->where('serial_number', $serial)->exists());

        return $serial;
    }

    protected function extractVerificationToken(string $raw): ?string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        $path = filter_var($raw, FILTER_VALIDATE_URL)
            ? (string) parse_url($raw, PHP_URL_PATH)
            : $raw;

        if (preg_match('#/verify/id/([A-Za-z0-9]+)/?$#', $path, $matches)) {
            return $matches[1];
        }

        if (! str_contains($path, '/') && preg_match('/^[A-Za-z0-9]{32,}$/', $path)) {
            return $path;
        }

        return null;
    }

    protected function photoPath(Employee $employee): ?string
    {
        if (method_exists($employee, 'getFirstMediaPath')) {
            $path = $employee->getFirstMediaPath('avatar');

            if (is_string($path) && $path !== '' && file_exists($path)) {
                return $path;
            }
        }

        return $this->resolveStorageOrPublicPath($employee->photo_path);
    }

    protected function signaturePath(Employee $employee): ?string
    {
        return $this->resolveStorageOrPublicPath($employee->signature_path);
    }

    protected function resolveStorageOrPublicPath(?string $relativePath): ?string
    {
        if (! filled($relativePath)) {
            return null;
        }

        $trimmed = ltrim((string) $relativePath, '/');
        $storagePath = storage_path('app/public/'.$trimmed);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        $publicPath = public_path($trimmed);
        if (file_exists($publicPath)) {
            return $publicPath;
        }

        return null;
    }

    protected function initials(Employee $employee): string
    {
        $initials = strtoupper(
            substr((string) $employee->first_name, 0, 1).substr((string) $employee->last_name, 0, 1)
        );

        return $initials !== '' ? $initials : 'ID';
    }
}
