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
    'auto_login' => (bool) env('HRIS_AUTO_LOGIN', true),
    'auto_login_email' => env('HRIS_AUTO_LOGIN_EMAIL', 'aprilennevargas09@gmail.com'),

    /*
    |--------------------------------------------------------------------------
    | Philippine Labor Defaults
    |--------------------------------------------------------------------------
    */
    'work_days_per_year' => (int) env('HRIS_WORK_DAYS_PER_YEAR', 261),
    'standard_daily_hours' => (float) env('HRIS_STANDARD_DAILY_HOURS', 8),
    'thirteenth_month_tax_exempt_cap' => (float) env('HRIS_13TH_MONTH_TAX_EXEMPT_CAP', 90000),
];
