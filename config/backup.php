<?php

return [

    /*
    |--------------------------------------------------------------------------
    | mysqldump binary
    |--------------------------------------------------------------------------
    |
    | Absolute path to mysqldump, or null to auto-detect (PATH / common installs).
    |
    */
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Structure-only tables
    |--------------------------------------------------------------------------
    |
    | Comma-separated table names that dump schema only (no row data).
    |
    */
    'structure_only_tables' => env('BACKUP_STRUCTURE_ONLY_TABLES', 'tb_audit_logs'),

];
