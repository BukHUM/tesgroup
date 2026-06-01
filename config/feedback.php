<?php

return [
    /*
    | บทบาทที่แสดงในรายการ "มอบหมายให้" (ชื่อตรงกับ tb_roles.name)
    | ตั้งใน .env: FEEDBACK_ASSIGNABLE_ROLES="System Admin,helpdesk"
    | เมื่อสร้างบทบาท helpdesk แล้ว เพิ่มชื่อใน env หรือในอาร์เรย์นี้
    */
    'assignable_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FEEDBACK_ASSIGNABLE_ROLES', 'System Admin'))
    ))),

    /*
    | บังคับแจ้งเตือน user เหล่านี้เสมอ (กรณี legacy admin ไม่มีบทบาทใน tb_user_roles)
    | FEEDBACK_ALWAYS_NOTIFY_USER_IDS=670409
    | FEEDBACK_ALWAYS_NOTIFY_EMAILS=pairor@gmail.com
    */
    'always_notify_user_ids' => array_values(array_filter(array_map(
        'intval',
        explode(',', (string) env('FEEDBACK_ALWAYS_NOTIFY_USER_IDS', ''))
    ), fn (int $id) => $id > 0)),
    'always_notify_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('FEEDBACK_ALWAYS_NOTIFY_EMAILS', ''))
    ))),

    /*
    | ปิดเคสอัตโนมัติ: สถานะ "แก้ไขแล้ว" หากผู้แจ้งไม่ตอบกลับภายใน X ชั่วโมง
    */
    'auto_close' => [
        'enabled' => filter_var(env('FEEDBACK_AUTO_CLOSE_ENABLED', true), FILTER_VALIDATE_BOOL),
        'resolved_hours' => max(1, (int) env('FEEDBACK_AUTO_CLOSE_RESOLVED_HOURS', 24)),
    ],

    /*
    | เปิดเคส Feedback อัตโนมัติจาก log แอป (error ขึ้นไป) — รันด้วย logs:auto-feedback-tickets
    */
    'log_auto_ticket' => [
        'enabled' => filter_var(env('FEEDBACK_LOG_AUTO_TICKET_ENABLED', false), FILTER_VALIDATE_BOOL),
        'min_level' => env('FEEDBACK_LOG_AUTO_MIN_LEVEL', 'error'),
        'dedupe_hours' => max(1, (int) env('FEEDBACK_LOG_AUTO_DEDUPE_HOURS', 24)),
        'min_occurrences' => max(1, (int) env('FEEDBACK_LOG_AUTO_MIN_OCCURRENCES', 1)),
        'max_per_run' => max(1, (int) env('FEEDBACK_LOG_AUTO_MAX_PER_RUN', 5)),
        'scan_limit' => max(10, (int) env('FEEDBACK_LOG_AUTO_SCAN_LIMIT', 100)),
        'system_user_id' => (int) env('FEEDBACK_LOG_AUTO_USER_ID', 0) ?: null,
        'reporter_label' => env('FEEDBACK_LOG_AUTO_REPORTER_LABEL', 'ระบบ (อัตโนมัติจาก log)'),
    ],

    /*
    | เปิดเคส Feedback อัตโนมัติเมื่อลูกค้าประเมินคะแนน ≤2
    */
    'customer_satisfaction_auto_ticket' => [
        'reporter_label' => env('FEEDBACK_CSAT_AUTO_REPORTER_LABEL', 'ระบบ (อัตโนมัติจากแบบประเมิน)'),
    ],

    /*
    | ป้องกันเคสซ้ำเมื่อผู้ใช้กดส่งซ้ำ / double-submit
    */
    'submission' => [
        'dedupe_seconds' => max(30, (int) env('FEEDBACK_SUBMISSION_DEDUPE_SECONDS', 120)),
        'lock_seconds' => max(5, (int) env('FEEDBACK_SUBMISSION_LOCK_SECONDS', 15)),
    ],

    /*
    | ตอบกลับ feedback แบบเร็ว — ไม่ render HTML ใน JSON (ให้ client reload หน้า)
    | ลดเวลา request บน server ที่ timeout เร็ว (502) — ตั้ง false ถ้าต้องการอัปเดต timeline แบบ AJAX
    */
    'reply' => [
        'fast_json_reload' => filter_var(env('FEEDBACK_REPLY_FAST_JSON_RELOAD', true), FILTER_VALIDATE_BOOL),
        // sync + afterResponse = ส่งอีเมลหลังตอบ HTTP (ไม่ช้า/502) โดยไม่ต้องมี queue worker
        'notification_connection' => env('FEEDBACK_REPLY_NOTIFICATION_QUEUE', 'sync'),
    ],

    /*
    | ส่งคำขอ feedback — แจ้งเตือนหลังตอบ HTTP (ลด 502 / false error บน staging)
    */
    'store' => [
        'notification_connection' => env('FEEDBACK_STORE_NOTIFICATION_QUEUE', 'sync'),
    ],

    'attachments' => [
        'max_per_ticket' => 5,
        'max_image_bytes' => 5 * 1024 * 1024,
        'max_document_bytes' => 15 * 1024 * 1024,
        'image_max_side' => 1920,
        'image_jpeg_quality' => 85,
        'image_target_max_bytes' => 2 * 1024 * 1024,
    ],
];
