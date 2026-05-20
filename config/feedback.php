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

    'attachments' => [
        'max_per_ticket' => 5,
        'max_image_bytes' => 5 * 1024 * 1024,
        'max_document_bytes' => 15 * 1024 * 1024,
        'image_max_side' => 1920,
        'image_jpeg_quality' => 85,
        'image_target_max_bytes' => 2 * 1024 * 1024,
    ],
];
