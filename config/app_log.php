<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application log file retention (days)
    |--------------------------------------------------------------------------
    |
    | ไฟล์ .log ใน storage/logs ที่แก้ไขล่าสุดเก่ากว่านี้จะถูกลบอัตโนมัติ
    |
    */

    'retention_days_default' => (int) env('APP_LOG_RETENTION_DAYS', 30),

    'retention_days_options' => [7, 14, 30, 60, 90, 180, 365],

    'setting_key' => 'app_log_retention_days',

    'auto_prune_interval_hours' => 12,

];
