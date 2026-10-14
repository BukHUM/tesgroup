<?php

declare(strict_types=1);

/*
| Project-wide conventions. Keep Laravel's own config files close to upstream
| and put project settings here instead (upgrade-safe).
*/

return [

    // Primary prefix for project tables (legacy WTMS schema). See docs/decisions/ADR-0001-table-prefixes.md
    'table_prefix' => env('APP_TABLE_PREFIX', 'tb_'),

    // Additional allowed business prefixes (corporate CMS).
    'allowed_table_prefixes' => ['tb_', 'corporate_'],

    // Tables owned by Laravel / first-party packages — they keep their default names.
    'framework_tables' => [
        'migrations', 'users', 'password_reset_tokens', 'sessions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'personal_access_tokens', 'notifications',
        'telescope_*', 'pulse_*',
    ],

    'pagination' => [
        'default' => 20,
        'options' => [20, 40, 50, 100],
    ],

    'query_monitor' => [
        // Logs duplicate and slow queries outside production.
        'enabled' => env('QUERY_MONITOR', env('APP_ENV') !== 'production'),
        'slow_ms' => (int) env('QUERY_MONITOR_SLOW_MS', 100),
    ],

];
