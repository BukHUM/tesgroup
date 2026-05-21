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
    | ปิดเคสอัตโนมัติ: สถานะ "แก้ไขแล้ว" หากผู้แจ้งไม่ตอบกลับภายใน X ชั่วโมง
    */
    'auto_close' => [
        'enabled' => filter_var(env('FEEDBACK_AUTO_CLOSE_ENABLED', true), FILTER_VALIDATE_BOOL),
        'resolved_hours' => max(1, (int) env('FEEDBACK_AUTO_CLOSE_RESOLVED_HOURS', 24)),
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
