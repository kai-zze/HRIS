<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\EntityContextService;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReportsCenter extends Page
{
    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'System & Compliance';

    protected static ?string $navigationLabel = 'Reports Center';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports-center';

    public ?int $selectedEntityId = null;

    public bool $canFilterEntities = false;

    public string $attendanceStartDate = '';

    public string $attendanceEndDate = '';

    public int $statutoryYear = 0;

    public int $statutoryMonth = 1;

    public int $leaveYear = 0;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function mount(): void
    {
        $user = Auth::user();
        $this->canFilterEntities = $user instanceof User && $user->hasGroupWideAccess();
        $this->selectedEntityId = $this->canFilterEntities
            ? app(EntityContextService::class)->activeEntityId()
            : ($user?->entity_id ?? -1);

        $this->attendanceStartDate = now()->startOfMonth()->format('Y-m-d');
        $this->attendanceEndDate = now()->format('Y-m-d');
        $this->statutoryYear = (int) date('Y');
        $this->statutoryMonth = (int) date('n');
        $this->leaveYear = (int) date('Y');
    }

    public function downloadHeadcountReport(string $format = 'xlsx'): StreamedResponse|BinaryFileResponse
    {
        Notification::make()->title('Exporting Headcount Report ('.strtoupper($format).')')->info()->send();

        return app(ReportExportService::class)->exportHeadcountReport($this->effectiveEntityId(), $format);
    }

    public function downloadAttendanceReport(string $format = 'xlsx'): StreamedResponse|BinaryFileResponse
    {
        Notification::make()->title('Exporting Attendance Report ('.strtoupper($format).')')->info()->send();

        return app(ReportExportService::class)->exportAttendanceReport(
            $this->attendanceStartDate,
            $this->attendanceEndDate,
            $this->effectiveEntityId(),
            $format,
        );
    }

    public function downloadStatutoryReport(string $format = 'xlsx'): StreamedResponse|BinaryFileResponse
    {
        Notification::make()->title('Exporting Statutory Remittance Report ('.strtoupper($format).')')->info()->send();

        return app(ReportExportService::class)->exportStatutoryRemittanceReport(
            $this->statutoryYear,
            $this->statutoryMonth,
            $this->effectiveEntityId(),
            $format,
        );
    }

    public function downloadLeaveUtilizationReport(string $format = 'xlsx'): StreamedResponse|BinaryFileResponse
    {
        Notification::make()->title('Exporting Leave Utilization Report ('.strtoupper($format).')')->info()->send();

        return app(ReportExportService::class)->exportLeaveUtilizationReport(
            $this->leaveYear,
            $this->effectiveEntityId(),
            $format,
        );
    }

    private function effectiveEntityId(): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasGroupWideAccess()) {
            return $this->selectedEntityId ?: null;
        }

        return $user?->entity_id ?? -1;
    }
}
