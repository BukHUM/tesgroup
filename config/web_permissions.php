<?php

/**
 * คีย์สิทธิ์เมนู/โมดูลเว็บ (เก็บใน tb_roles.web_permissions เป็น associative array)
 * ชื่อคีย์ต้องตรงกับ middleware และเมนู sidebar
 *
 * groups — จัดกลุ่มตามเมนูหลัก (หน้าสร้าง/แก้ไขบทบาท)
 * definitions — รายละเอียดแต่ละคีย์ (label, hint)
 */
return [

    'groups' => [
        'work' => [
            'label' => 'งานหลัก',
            'permissions' => ['dashboard', 'transactions', 'backlog_resolve'],
        ],
        'organization' => [
            'label' => 'ข้อมูลองค์กร',
            'permissions' => [
                'users',
                'users_assign_roles',
                'roles',
                'suppliers',
                'hospitals',
                'factories',
                'waste_types',
                'parent_zones',
            ],
        ],
        'devices' => [
            'label' => 'อุปกรณ์ & QR',
            'permissions' => ['cars', 'tanks', 'printers', 'scales', 'inverters'],
        ],
        'reports' => [
            'label' => 'รายงาน',
            'permissions' => ['reports'],
        ],
        'settings' => [
            'label' => 'ตั้งค่าระบบ',
            'description' => 'นโยบายและช่องทาง — การแจ้งเตือน สำรองข้อมูล แอปมือถือ',
            'permissions' => ['settings', 'mobile_settings'],
        ],
        'system_tools' => [
            'label' => 'เครื่องมือระบบ',
            'description' => 'ติดตาม บันทึก และดูแลรายวัน',
            'permissions' => ['system_health', 'audit_log', 'maintenance', 'scripts'],
        ],
        'feedback' => [
            'label' => 'แจ้งปัญหา / ขอฟีเจอร์',
            'permissions' => ['feedback', 'feedback_tickets', 'feedback_tickets_delete'],
        ],
        'corporate_cms' => [
            'label' => 'เว็บไซต์บริษัท (CMS)',
            'description' => 'Filament — ข่าว FAQ พันธมิตร และใบติดต่อ',
            'permissions' => [
                'cms_access',
                'cms_news',
                'cms_faq',
                'cms_partners',
                'cms_leads',
                'cms_publish',
                'cms_settings',
            ],
        ],
    ],

    'definitions' => [
        'dashboard' => [
            'label' => 'แดชบอร์ด',
            'hint' => 'เมนูงานหลัก — ภาพรวมระบบ',
        ],
        'transactions' => [
            'label' => 'รายการเก็บขน',
            'hint' => 'รายการทั้งหมด / เพิ่มรายการ',
        ],
        'backlog_resolve' => [
            'label' => 'รายการเก็บขน — จัดการงานค้าง',
            'hint' => 'ยกเลิก/รวมวันงานเก็บขนค้าง (เว็บและแอปมือถือ) — ค่าเริ่มต้นให้เฉพาะเจ้าหน้าที่โรงกำจัด/สำนักงาน',
        ],
        'users' => [
            'label' => 'พนักงาน',
            'hint' => 'เมนูผู้ใช้และสิทธิ์ — จัดการบัญชีพนักงาน',
        ],
        'users_assign_roles' => [
            'label' => 'พนักงาน — กำหนด/เปลี่ยนบทบาท',
            'hint' => 'มอบหรือเปลี่ยน Role ให้ผู้อื่นในฟอร์มพนักงาน',
        ],
        'roles' => [
            'label' => 'บทบาท (Role)',
            'hint' => 'เมนูผู้ใช้และสิทธิ์ — สร้าง/แก้ไขบทบาทและสิทธิ์เมนู',
        ],
        'suppliers' => ['label' => 'ตัวแทนจำหน่าย'],
        'hospitals' => ['label' => 'โรงพยาบาล', 'hint' => 'รายการและประเภทโรงพยาบาล'],
        'factories' => ['label' => 'โรงกำจัดมูลฝอย'],
        'waste_types' => ['label' => 'ประเภทมูลฝอย'],
        'parent_zones' => ['label' => 'ภูมิภาคและสายงาน', 'hint' => 'ภูมิภาค / สาย'],
        'cars' => ['label' => 'ข้อมูลรถเก็บขน', 'hint' => 'เมนู QR Code'],
        'tanks' => ['label' => 'ข้อมูลถังขยะ', 'hint' => 'เมนู QR Code'],
        'printers' => ['label' => 'ข้อมูลปริ๊นเตอร์', 'hint' => 'เมนู QR Code'],
        'scales' => ['label' => 'ข้อมูลเครื่องชั่งน้ำหนัก', 'hint' => 'เมนู QR Code'],
        'inverters' => ['label' => 'ข้อมูลเครื่องแปลงไฟ', 'hint' => 'เมนู QR Code'],
        'reports' => ['label' => 'รายงาน'],
        'settings' => [
            'label' => 'ตั้งค่าระบบ — การแจ้งเตือนและสำรองข้อมูล',
            'hint' => 'LINE/อีเมล/กฎเหตุการณ์, ไฟล์สำรอง',
        ],
        'mobile_settings' => [
            'label' => 'ตั้งค่าระบบ — แอปมือถือ',
            'hint' => 'โหมดทดสอบ, GPS, ปิดปรับปรุงแอป, เปิด/ปิดเมนูหน้าแรก',
        ],
        'system_health' => [
            'label' => 'เครื่องมือระบบ — ตรวจสอบระบบ',
            'hint' => 'สถานะ ประสิทธิภาพ ข้อมูลสภาพแวดล้อม',
        ],
        'audit_log' => [
            'label' => 'เครื่องมือระบบ — Audit Log',
            'hint' => 'ประวัติใช้งานและ log แอป',
        ],
        'maintenance' => [
            'label' => 'เครื่องมือระบบ — บำรุงรักษา',
            'hint' => 'ล้าง cache, queue, archive',
        ],
        'scripts' => [
            'label' => 'เครื่องมือระบบ — เครื่องมือสคริปต์',
            'hint' => 'รันสคริปต์ CLI (dry-run ก่อนเสมอ)',
        ],
        'feedback' => [
            'label' => 'แจ้งปัญหา / ขอฟีเจอร์ — คำขอของฉัน',
            'hint' => 'ผู้ใช้ทั่วไปส่งคำขอ',
        ],
        'feedback_tickets' => [
            'label' => 'แจ้งปัญหา / ขอฟีเจอร์ — จัดการคำขอ',
            'hint' => 'รายการแอดมิน ตอบกลับ รวมเคส',
        ],
        'feedback_tickets_delete' => [
            'label' => 'แจ้งปัญหา / ขอฟีเจอร์ — ลบคำขอถาวร',
            'hint' => 'ลบทั้งเคส (ข้อความ ไฟล์แนบ ประวัติ) — ควรจำกัดผู้ดูแลระบบ',
        ],
        'cms_access' => [
            'label' => 'CMS — เข้าแผงจัดการ',
            'hint' => 'เข้า Filament /cms ได้',
        ],
        'cms_news' => [
            'label' => 'CMS — ข่าวสาร',
            'hint' => 'สร้าง/แก้ไขข่าว',
        ],
        'cms_faq' => [
            'label' => 'CMS — FAQ',
        ],
        'cms_partners' => [
            'label' => 'CMS — พันธมิตร / โลโก้',
        ],
        'cms_leads' => [
            'label' => 'CMS — ใบติดต่อ / ขอใบเสนอราคา',
        ],
        'cms_publish' => [
            'label' => 'CMS — เผยแพร่เนื้อหา',
            'hint' => 'เปลี่ยนสถานะเป็น published',
        ],
        'cms_settings' => [
            'label' => 'CMS — ตั้งค่าเว็บไซต์',
            'hint' => 'เบอร์ติดต่อ / override สถิติ',
        ],
    ],
];
