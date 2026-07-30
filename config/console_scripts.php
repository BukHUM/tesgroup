<?php

/**
 * รายการสคริปต์ CLI ที่เปิดใช้ผ่านหน้าเว็บ (ตั้งค่าระบบ → เครื่องมือสคริปต์)
 * เพิ่มสคริปต์ใหม่ที่นี่ แล้วสร้าง options view ถ้าต้องการฟอร์มเฉพาะ
 */
return [

    'groups' => [
        'equipment' => [
            'label' => 'อุปกรณ์และถัง',
            'icon' => 'fa-boxes',
            'description' => 'ถังขยะ เครื่องชั่ง ปริ๊นเตอร์ อินเวอร์เตอร์ และรถ',
            'accent' => 'teal',
        ],
        'operations' => [
            'label' => 'รายการเก็บขน',
            'icon' => 'fa-truck-loading',
            'description' => 'ล้าง/จัดการบันทึกรายการขนส่งและโรงกำจัด',
            'accent' => 'sky',
        ],
        'hospitals' => [
            'label' => 'โรงพยาบาล',
            'icon' => 'fa-hospital',
            'description' => 'สายงาน ภูมิภาค พิกัด และนำเข้าข้อมูล รพ.',
            'accent' => 'indigo',
        ],
        'factories' => [
            'label' => 'โรงกำจัด',
            'icon' => 'fa-industry',
            'description' => 'ภูมิภาคและข้อมูลโรงกำจัดมูลฝอย',
            'accent' => 'violet',
        ],
        'users' => [
            'label' => 'ผู้ใช้และพนักงาน',
            'icon' => 'fa-users-cog',
            'description' => 'จัดการข้อมูลผู้ใช้ในระบบ',
            'accent' => 'rose',
        ],
        'maintenance' => [
            'label' => 'บำรุงรักษาทั่วไป',
            'icon' => 'fa-tools',
            'description' => 'เครื่องมือดูแลระบบอื่น ๆ',
            'accent' => 'slate',
        ],
    ],

    'scripts' => [
        'reset-equipment-status' => [
            'group' => 'equipment',
            'title' => 'ล้างสถานะอุปกรณ์หลังทดสอบ',
            'description' => 'ปลดสถานะ “วางที่ลูกค้า / ถูกทีมถืออยู่” ของถังขยะ เครื่องชั่ง ปริ๊นเตอร์ อินเวอร์เตอร์ และรถเก็บขน — ให้พร้อมใช้งานและไม่ผูกโรงพยาบาล',
            'command' => 'equipment:reset-status',
            'danger_level' => 'high',
            'options_view' => 'reset-equipment-status',
            'cli_hint' => 'php artisan equipment:reset-status --execute',
        ],
        'create-tanks-bulk' => [
            'group' => 'equipment',
            'title' => 'สร้างถังขยะหลายรายการ',
            'description' => 'สร้างถังขยะพร้อมรหัสอัตโนมัติ (BIN-YYMMDDxxxx) — ระบุจำนวน และเลือกสายงาน/โรงพยาบาลได้หรือปล่อยว่าง',
            'command' => 'tanks:create-bulk',
            'danger_level' => 'medium',
            'options_view' => 'create-tanks-bulk',
            'cli_hint' => 'php artisan tanks:create-bulk --count=10 --execute',
        ],
        'clear-collection-transactions' => [
            'group' => 'operations',
            'title' => 'ล้างบันทึกรายการเก็บขนทั้งหมด',
            'description' => 'ลบรายการขนส่ง/เก็บรวบรวมทั้งหมด (tb_transaction และตารางที่เกี่ยวข้อง รวม archive, factory visit, ประเมินลูกค้า) — ใช้ก่อนรัน seeder ทดสอบใหม่',
            'command' => 'transactions:clear-all',
            'danger_level' => 'high',
            'options_view' => 'clear-collection-transactions',
            'cli_hint' => 'php scripts/clear-collection-transactions.php',
        ],
        'clear-factory-visit-workflow' => [
            'group' => 'operations',
            'title' => 'ล้างข้อมูลรถปฏิบัติงาน (Factory Visit)',
            'description' => 'ลบข้อมูล demo หรือ workflow รถที่โรงกำจัดของวันที่กำหนด — ไม่ลบรายการเก็บขนทั้งระบบ',
            'command' => 'factory-visits:clear-workflow',
            'danger_level' => 'high',
            'options_view' => 'clear-factory-visit-workflow',
            'cli_hint' => 'php scripts/clear-factory-visit-workflow.php',
        ],
        'clear-hospital-routes' => [
            'group' => 'hospitals',
            'title' => 'ล้างสายงานโรงพยาบาลทั้งหมด',
            'description' => 'ตั้งค่า “สายงาน/Route” ของโรงพยาบาลทั้งหมดให้ว่าง (parent_zone_id = NULL) — แนะนำให้ Dry run ตรวจสอบก่อนล้างจริง',
            'command' => 'hospitals:clear-routes',
            'danger_level' => 'high',
            'options_view' => 'clear-hospital-routes',
            'cli_hint' => 'php scripts/clear-hospital-routes.php',
        ],
        'assign-hospital-regions' => [
            'group' => 'hospitals',
            'title' => 'ระบุภูมิภาคโรงพยาบาลอัตโนมัติ',
            'description' => 'เทียบชื่อ/หมายเหตุ หรือแมปจากพิกัด (offline) กับรายการจังหวัด แล้วตั้งภูมิภาค 7 ภาค — รัน Dry run ก่อนบันทึก',
            'command' => 'hospitals:assign-regions',
            'danger_level' => 'medium',
            'options_view' => 'assign-hospital-regions',
            'cli_hint' => 'php scripts/assign-hospital-regions.php',
        ],
        'fill-hospital-coordinates' => [
            'group' => 'hospitals',
            'title' => 'เพิ่มพิกัดและที่อยู่โรงพยาบาลอัตโนมัติ',
            'description' => 'ค้นหาจาก Google Places (หรือ OSM) จากชื่อ/หมายเหตุ แล้วบันทึก latitude/longitude และที่อยู่ — ใช้ต่อกับการระบุภูมิภาค',
            'command' => 'hospitals:fill-coordinates',
            'danger_level' => 'medium',
            'options_view' => 'fill-hospital-coordinates',
            'cli_hint' => 'php scripts/fill-hospital-coordinates.php --limit=100',
        ],
        'sync-hospital-legacy-routes' => [
            'group' => 'hospitals',
            'title' => 'ผูกสายงานจาก zone_id เดิม (TES)',
            'description' => 'แมป zone_id ใน tb_hospital (เช่น 02, 13.1, คลินิก) ไปยังสายงานในระบบปัจจุบัน — รัน Dry run ก่อนบันทึก',
            'command' => 'hospitals:sync-legacy-routes',
            'danger_level' => 'medium',
            'cli_hint' => 'php artisan hospitals:sync-legacy-routes --execute',
        ],
        'import-hospital-legacy-sql' => [
            'group' => 'hospitals',
            'title' => 'อัปเดต รพ. จาก SQL dump (TES)',
            'description' => 'อัปเดตรหัสโรงพยาบาล ประเภท และกฎคิดเงิน (payment_type1) จากไฟล์ tb_hospital_*.sql',
            'command' => 'hospitals:import-legacy-sql',
            'danger_level' => 'medium',
            'cli_hint' => 'php artisan hospitals:import-legacy-sql --execute',
        ],
        'assign-factory-regions' => [
            'group' => 'factories',
            'title' => 'ระบุภูมิภาคโรงกำจัดมูลฝอยอัตโนมัติ',
            'description' => 'เทียบชื่อ/ที่อยู่/หมายเหตุ หรือแมปจากพิกัด (offline) แล้วตั้งภูมิภาค 7 ภาค — รัน Dry run ก่อนบันทึก',
            'command' => 'factories:assign-regions',
            'danger_level' => 'medium',
            'options_view' => 'assign-factory-regions',
            'cli_hint' => 'php scripts/assign-factory-regions.php',
        ],
        'delete-users-bulk' => [
            'group' => 'users',
            'title' => 'ลบพนักงานตามเงื่อนไข',
            'description' => 'ลบพนักงานจากฐานข้อมูลตามสถานะ (ใช้งาน/ระงับ) และตำแหน่ง/แผนก — รัน dry-run เพื่อดูรายการก่อนลบจริง',
            'command' => 'users:delete-bulk',
            'danger_level' => 'high',
            'options_view' => 'delete-users-bulk',
            'cli_hint' => 'php scripts/delete-users.php --status=inactive --department=*',
        ],
    ],

];
