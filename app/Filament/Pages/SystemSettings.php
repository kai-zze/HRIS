<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SystemSettings extends Page
{
    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'System & Compliance';

    protected static ?string $navigationLabel = 'System Settings';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.system-settings';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public string $companyName = '';

    public string $timezone = 'Asia/Manila';

    public string $currency = 'PHP (₱)';

    public int $workDaysPerYear = 261;

    public float $standardDailyHours = 8.0;

    public bool $trainLawExemptionActive = true;

    public float $thirteenthMonthCap = 90000.00;

    public bool $dataPrivacyEncryptionActive = true;

    public function mount(): void
    {
        $settings = Setting::allKeyed();

        $this->companyName = (string) ($settings['company_name'] ?? config('app.name', 'HRIS'));
        $this->timezone = (string) ($settings['timezone'] ?? config('app.timezone', 'Asia/Manila'));
        $this->currency = (string) ($settings['currency'] ?? $this->currency);
        $this->workDaysPerYear = (int) ($settings['work_days_per_year'] ?? config('hris.work_days_per_year', 261));
        $this->standardDailyHours = (float) ($settings['standard_daily_hours'] ?? config('hris.standard_daily_hours', 8.0));
        $this->trainLawExemptionActive = filter_var($settings['train_law_exemption_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->thirteenthMonthCap = (float) ($settings['thirteenth_month_tax_exempt_cap'] ?? config('hris.thirteenth_month_tax_exempt_cap', 90000.00));
        $this->dataPrivacyEncryptionActive = filter_var($settings['data_privacy_encryption_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    public function saveSettings(): void
    {
        Setting::set('company_name', $this->companyName);
        Setting::set('timezone', $this->timezone);
        Setting::set('currency', $this->currency);
        Setting::set('work_days_per_year', $this->workDaysPerYear, 'int');
        Setting::set('standard_daily_hours', $this->standardDailyHours, 'float');
        Setting::set('train_law_exemption_active', $this->trainLawExemptionActive, 'bool');
        Setting::set('thirteenth_month_tax_exempt_cap', $this->thirteenthMonthCap, 'float');
        Setting::set('data_privacy_encryption_active', $this->dataPrivacyEncryptionActive, 'bool');

        config([
            'hris.work_days_per_year' => $this->workDaysPerYear,
            'hris.standard_daily_hours' => $this->standardDailyHours,
            'hris.thirteenth_month_tax_exempt_cap' => $this->thirteenthMonthCap,
        ]);

        Notification::make()
            ->title('Settings Saved')
            ->body('KM100 Group operational parameters updated successfully.')
            ->success()
            ->send();
    }
}
