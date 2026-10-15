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
    'allowed_table_prefixes' => ['tb_'],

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

    // Explicit flags only — do not gate on APP_DEBUG (avoids triple DB::listen on every local request).
    'perf_logging' => [
        'enabled' => (bool) env('PERF_LOGGING_ENABLED', false),
    ],

    'db_query_logging' => [
        'enabled' => (bool) env('DB_QUERY_LOGGING_ENABLED', false),
    ],

    'query_monitor' => [
        // Opt-in: duplicate/slow query logging via App\Support\QueryMonitor.
        'enabled' => (bool) env('QUERY_MONITOR', false),
        'slow_ms' => (int) env('QUERY_MONITOR_SLOW_MS', 100),
        // Align with DatabaseQueryLogging::DUPLICATE_WARN_MIN_COUNT — skip twin COUNT noise.
        'duplicate_min_count' => (int) env('QUERY_MONITOR_DUPLICATE_MIN_COUNT', 3),
    ],

];
