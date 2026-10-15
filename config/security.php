<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy mode
    |--------------------------------------------------------------------------
    |
    | report-only — send Content-Security-Policy-Report-Only (default, safe)
    | enforce     — send Content-Security-Policy (blocks violations)
    | off         — do not send a CSP header
    |
    | Local APP_ENV skips CSP entirely so Vite HMR keeps working unless
    | SECURITY_CSP_FORCE_LOCAL=true.
    |
    */
    'csp_mode' => env('SECURITY_CSP_MODE', 'report-only'),

    'csp_force_local' => (bool) env('SECURITY_CSP_FORCE_LOCAL', false),

];
