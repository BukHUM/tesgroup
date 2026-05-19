<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit log retention (days)
    |--------------------------------------------------------------------------
    |
    | จำนวนวันที่เก็บประวัติใน tb_audit_logs — รายการที่เก่ากว่านี้จะถูกลบอัตโนมัติ
    |
    */

    'retention_days_default' => (int) env('AUDIT_LOG_RETENTION_DAYS', 7),

    'retention_days_options' => [7, 14, 30, 60, 90, 180, 365],

    'setting_key' => 'audit_log_retention_days',

    /** ช่วงเวลาขั้นต่ำระหว่างการล้างอัตโนมัติเมื่อเปิดหน้า Audit Log (ชั่วโมง) */
    'auto_prune_interval_hours' => 12,

];
