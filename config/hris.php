<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo Auto Login
    |--------------------------------------------------------------------------
    |
    | When enabled (local environment only), unauthenticated requests are
    | signed in as the configured demo super admin. This MUST remain disabled
    | in production and is disabled during automated tests.
    |
    */
    'auto_login' => (bool) env('HRIS_AUTO_LOGIN', false),
    'auto_login_email' => env('HRIS_AUTO_LOGIN_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Public HR Admin Registration
    |--------------------------------------------------------------------------
    |
    | Disabled by default. When enabled, users with a valid company passkey
    | can self-register as HR Admins at /admin/register.
    |
    */
    'registration_enabled' => (bool) env('HRIS_REGISTRATION_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Philippine Labor Defaults
    |--------------------------------------------------------------------------
    */
    'work_days_per_year' => (int) env('HRIS_WORK_DAYS_PER_YEAR', 261),
    'standard_daily_hours' => (float) env('HRIS_STANDARD_DAILY_HOURS', 8),
    'thirteenth_month_tax_exempt_cap' => (float) env('HRIS_13TH_MONTH_TAX_EXEMPT_CAP', 90000),
    'mysqldump_path' => env('HRIS_MYSQLDUMP_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Production Bootstrap Accounts
    |--------------------------------------------------------------------------
    */
    'initial_owner_name' => env('INITIAL_OWNER_NAME', 'Super Admin'),
    'initial_owner_email' => env('INITIAL_OWNER_EMAIL'),
    'initial_owner_password' => env('INITIAL_OWNER_PASSWORD'),
    'initial_hr_name' => env('INITIAL_HR_NAME', 'Human Resource'),
    'initial_hr_email' => env('INITIAL_HR_EMAIL'),
    'initial_hr_password' => env('INITIAL_HR_PASSWORD'),
];
