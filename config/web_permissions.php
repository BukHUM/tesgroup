<?php

/**
 * คีย์สิทธิ์เมนู/โมดูลเว็บ (เก็บใน tb_roles.web_permissions เป็น associative array)
 * ชื่อคีย์ต้องตรงกับที่ใช้ใน middleware และเมนู
 */
return [
    'definitions' => [
        'dashboard' => ['label' => 'แดชบอร์ด'],
        'transactions' => ['label' => 'บันทึกรายการ'],
        'users' => ['label' => 'พนักงาน'],
        'users_assign_roles' => ['label' => 'พนักงาน — กำหนด/เปลี่ยนบทบาท (Role)'],
        'roles' => ['label' => 'บทบาท (Role)'],
        'suppliers' => ['label' => 'ตัวแทนจำหน่าย'],
        'hospitals' => ['label' => 'โรงพยาบาล'],
        'factories' => ['label' => 'โรงกำจัดมูลฝอย'],
        'waste_types' => ['label' => 'ประเภทมูลฝอย'],
        'parent_zones' => ['label' => 'ภูมิภาคและสายงาน'],
        'qr_codes' => ['label' => 'รายการ QR Code'],
        'cars' => ['label' => 'ข้อมูลรถเก็บขน'],
        'tanks' => ['label' => 'ข้อมูลถังขยะ'],
        'printers' => ['label' => 'ข้อมูลปริ๊นเตอร์'],
        'scales' => ['label' => 'ข้อมูลเครื่องชั่งน้ำหนัก'],
        'inverters' => ['label' => 'ข้อมูลเครื่องแปลงไฟ'],
        'reports' => ['label' => 'รายงาน'],
        'help' => ['label' => 'ช่วยเหลือ'],
        'settings' => ['label' => 'ตั้งค่าระบบ'],
        'system_health' => ['label' => 'ตรวจสอบระบบ'],
        'feedback' => ['label' => 'แจ้งปัญหา / ขอฟีเจอร์ (ผู้ใช้ทั่วไป)'],
        'feedback_tickets' => ['label' => 'จัดการคำขอ Feedback (แอดมิน)'],
    ],
];
