<?php

/**
 * รายการสคริปต์ CLI ที่เปิดใช้ผ่านหน้าเว็บ (ตั้งค่าระบบ → เครื่องมือสคริปต์)
 * เพิ่มสคริปต์ใหม่ที่นี่ แล้วสร้าง options view ถ้าต้องการฟอร์มเฉพาะ
 */
return [

    'groups' => [
        'users' => [
            'label' => 'ผู้ใช้และพนักงาน',
            'icon' => 'fa-users-cog',
            'description' => 'จัดการข้อมูลผู้ใช้ในระบบ',
        ],
        'maintenance' => [
            'label' => 'บำรุงรักษา',
            'icon' => 'fa-tools',
            'description' => 'เครื่องมือดูแลระบบและข้อมูล',
        ],
    ],

    'scripts' => [
        'delete-users-bulk' => [
            'group' => 'users',
            'title' => 'ลบพนักงานตามเงื่อนไข',
            'description' => 'ลบพนักงานจากฐานข้อมูลตามสถานะ (ใช้งาน/ระงับ) และตำแหน่ง/แผนก — รัน dry-run เพื่อดูรายการก่อนลบจริง',
            'command' => 'users:delete-bulk',
            'danger_level' => 'high',
            'options_view' => 'delete-users-bulk',
            'cli_hint' => 'php scripts/delete-users.php --status=inactive --department=*',
        ],
        'clear-hospital-routes' => [
            'group' => 'maintenance',
            'title' => 'ล้างสายงานโรงพยาบาลทั้งหมด',
            'description' => 'ตั้งค่า “สายงาน/Route” ของโรงพยาบาลทั้งหมดให้ว่าง (parent_zone_id = NULL) — แนะนำให้ Dry run ตรวจสอบก่อนล้างจริง',
            'command' => 'hospitals:clear-routes',
            'danger_level' => 'high',
            'options_view' => 'clear-hospital-routes',
            'cli_hint' => 'php scripts/clear-hospital-routes.php',
        ],
    ],

];
