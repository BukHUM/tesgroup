<?php

use App\Http\Middleware\EnsureMobileMaintenanceMode;

/**
 * Remote config keys for WTMS mobile app (stored in tb_app_settings).
 *
 * @see docs/MOBILE_REMOTE_CONFIG_PLAN.md
 */
return [

    'config_version_key' => 'mobile_config_version',

    'defaults' => [
        // Demo / training (global)
        'mobile_demo_mode_enabled' => '0',
        'mobile_demo_bypass_gps' => '1',
        'mobile_demo_bypass_proximity' => '1',
        'mobile_demo_bypass_checkin_gate' => '1',
        'mobile_demo_bypass_backlog_gate' => '0',
        'mobile_demo_bypass_scheduled_due_gate' => '0',
        'mobile_demo_bypass_work_route_scope' => '0',
        'mobile_demo_bypass_hardware_scan' => '1',
        'mobile_demo_bypass_manual_weight' => '1',
        'mobile_demo_bypass_departure_prereqs' => '1',
        'mobile_demo_bypass_tank_qr' => '1',
        'mobile_demo_force_sign_modes_none' => '0',
        'mobile_demo_bypass_end_day_equipment' => '0',
        'mobile_show_environment_banner' => '0',
        'mobile_environment_banner_text' => 'โหมดทดสอบ',

        // Field rules
        'mobile_require_gps' => '1',
        'mobile_hospital_checkin_radius_km' => '1.0',
        'mobile_factory_checkin_radius_km' => '1.0',
        'mobile_checkin_gate_mode' => 'last_active_hours',
        'mobile_checkin_stale_hours' => '15',
        'mobile_factory_ops_require_employee_checkin' => '0',
        'mobile_allow_outside_factory_checkin' => '0',
        'mobile_allow_outside_hospital_checkin' => '0',
        'mobile_show_all_start_work_factories' => '0',
        'mobile_checkin_prepare_factory_selector_enabled' => '1',
        'mobile_block_today_when_backlog_pending' => '1',
        'mobile_block_today_when_scheduled_due_pending' => '1',
        'mobile_skip_hospital_tank_qr_check' => '0',
        'mobile_require_prev_day_tank_on_truck' => '0',
        'mobile_allow_cross_route_equipment' => '0',
        'mobile_require_equipment_return_before_end_day' => '0',
        'mobile_require_employee_before_departure' => '1',
        'mobile_require_car_before_departure' => '1',
        'mobile_require_equipment_before_departure' => '0',
        'mobile_require_tank_on_truck_before_departure' => '0',
        // แสดงข้อความในแอปว่าส่ง/จะส่ง LINE ถึงลูกค้า (เริ่มงาน/เช็คอิน/เช็คเอาท์)
        'mobile_show_line_customer_notices' => '0',

        // Sign / confirm modes: signature | pin (customer only) | none
        'mobile_sign_mode_tes' => 'signature',
        'mobile_sign_mode_customer' => 'pin',
        'mobile_sign_mode_fac' => 'signature',

        // Maintenance
        'mobile_maintenance_enabled' => '0',
        'mobile_maintenance_message' => 'ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง',

        // Client logging → Laravel storage/logs/mobile-app-*.log
        'mobile_client_logging_enabled' => '1',

        // Menu feature flags
        'mobile_menu_collection_enabled' => '1',
        'mobile_menu_factory_enabled' => '1',
        'mobile_menu_checkin_prepare_enabled' => '1',
        'mobile_menu_tank_change_enabled' => '1',
        'mobile_menu_first_weight_enabled' => '1',
        'mobile_menu_factory_visit_enabled' => '1',
        'mobile_menu_transfer_hub_enabled' => '1',
        'mobile_menu_transfer_haul_enabled' => '1',
        'mobile_menu_end_of_day_enabled' => '1',
        'mobile_home_employee_profile_enabled' => '1',

        // Login screen (pre-auth public config)
        'mobile_login_emergency_enabled' => '1',
    ],

    'sign_modes' => [
        'all' => ['signature', 'pin', 'none'],
        'tes' => ['signature', 'none'],
        'customer' => ['signature', 'pin', 'none'],
        'fac' => ['signature', 'none'],
    ],

    /**
     * รหัสแผนก (tb_department.dep_id) ที่ถือเป็นพนักงานฝ่ายปฏิบัติการโรงกำจัด
     *
     * @var list<string>
     */
    'factory_ops_department_ids' => ['201'],

    'limits' => [
        'mobile_hospital_checkin_radius_km' => ['min' => 0.1, 'max' => 50.0],
        'mobile_factory_checkin_radius_km' => ['min' => 0.1, 'max' => 50.0],
        'mobile_checkin_stale_hours' => ['min' => 1, 'max' => 168],
        'mobile_environment_banner_text' => ['max' => 120],
        'mobile_maintenance_message' => ['max' => 500],
    ],

    /**
     * Web admin tabs for /settings/mobile (add new tabs here as config grows).
     *
     * Legacy tab keys (field, maintenance, menus, home_roles) redirect to rules/home.
     */
    'settings_tabs' => [
        'overview' => [
            'label' => 'ภาพรวม',
            'icon' => 'fa-chart-pie',
            'icon_color' => 'text-indigo-600',
            'form' => false,
        ],
        'rules' => [
            'label' => 'กฎการใช้งาน',
            'icon' => 'fa-location-crosshairs',
            'icon_color' => 'text-emerald-600',
            'form' => true,
        ],
        'home' => [
            'label' => 'หน้าแรก & เมนู',
            'icon' => 'fa-table-cells-large',
            'icon_color' => 'text-sky-600',
            'form' => true,
        ],
        'demo' => [
            'label' => 'ทดสอบ & ขั้นสูง',
            'icon' => 'fa-flask',
            'icon_color' => 'text-amber-600',
            'form' => true,
        ],
    ],

    'settings_tab_aliases' => [
        'field' => 'rules',
        'maintenance' => 'rules',
        'menus' => 'home',
        'home_roles' => 'home',
    ],

    'settings_labels' => [
        'mobile_demo_mode_enabled' => 'โหมดทดสอบ global',
        'mobile_require_gps' => 'บังคับเปิด GPS',
        'mobile_checkin_gate_mode' => 'โหมดล็อกเมนูหน้าแรก',
        'mobile_checkin_stale_hours' => 'ชั่วโมงล็อกเมนู (ตามการใช้งานล่าสุด)',
        'mobile_factory_ops_require_employee_checkin' => 'ฝ่ายปฏิบัติการโรงกำจัด — บังคับสแกนบัตรพนักงาน',
        'mobile_block_today_when_backlog_pending' => 'เคลียร์งานค้างก่อนวันนี้',
        'mobile_block_today_when_scheduled_due_pending' => 'เคลียร์งานตามกำหนดก่อนอื่น',
        'mobile_skip_hospital_tank_qr_check' => 'สแกนถังที่ไม่ได้วางไว้ที่โรงพยาบาลนี้ได้',
        'mobile_require_prev_day_tank_on_truck' => 'วันนี้ขึ้นรถได้เฉพาะถังที่รถคันนี้ใช้เมื่อวาน',
        'mobile_allow_cross_route_equipment' => 'อนุญาตใช้อุปกรณ์/รถ/ถังข้ามสายงาน',
        'mobile_allow_outside_factory_checkin' => 'เช็คอินนอกพื้นที่โรงกำจัด',
        'mobile_allow_outside_hospital_checkin' => 'อนุญาตให้เช็คอินนอกรัศมีโรงพยาบาล',
        'mobile_show_all_start_work_factories' => 'แสดงโรงกำจัดทั้งหมด',
        'mobile_checkin_prepare_factory_selector_enabled' => 'กล่องเลือกโรงกำจัดหน้าเช็คอิน',
        'mobile_require_employee_before_departure' => 'บังคับสแกนพนักงานก่อนเดินทาง',
        'mobile_require_car_before_departure' => 'บังคับสแกนรถก่อนเดินทาง',
        'mobile_require_equipment_before_departure' => 'บังคับสแกนอุปกรณ์ก่อนเดินทาง',
        'mobile_require_tank_on_truck_before_departure' => 'บังคับสแกนถังขึ้นรถก่อนเดินทาง',
        'mobile_show_line_customer_notices' => 'แจ้งพนักงานในแอปเมื่อส่ง LINE ถึงลูกค้า',
        'mobile_maintenance_enabled' => 'ปิดปรับปรุงแอป',
        'mobile_login_emergency_enabled' => 'เมนูทำรายการฉุกเฉินบนหน้า login',
        'mobile_client_logging_enabled' => 'ส่ง log แอปขึ้นเซิร์ฟเวอร์',
        'mobile_hospital_checkin_radius_km' => 'รัศมีเช็คอิน รพ.',
        'mobile_factory_checkin_radius_km' => 'รัศมีเช็คอินโรงกำจัด',
        'mobile_sign_mode_tes' => 'วิธียืนยันพนักงานเก็บขน (TES)',
        'mobile_sign_mode_customer' => 'วิธียืนยันลูกค้า/โรงพยาบาล',
        'mobile_sign_mode_fac' => 'วิธียืนยันเจ้าหน้าที่โรงกำจัด',
    ],

    'sign_mode_labels' => [
        'signature' => 'ลงลายเซ็นบนหน้าจอ',
        'pin' => 'กรอก PIN ลูกค้า',
        'none' => 'ไม่ต้องลงชื่อ (บันทึกผู้ใช้ที่ login)',
    ],

    'home_layout' => [
        'menu_labels' => [
            'collection' => 'รวมรายการเก็บขนมูลฝอย',
            'factory' => 'รายการส่งมูลฝอยโรงงานเผา',
            'factory_visit' => 'รายการที่โรงกำจัด',
            'transfer_hub' => 'คิวศูนย์พัก / ถ่ายขึ้นทบ.',
            'transfer_haul' => 'เที่ยวส่งต่อ (ทีมลาก)',
            'checkin_prepare' => 'สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ',
            'tank_change' => 'ร้องขอเปลี่ยนข้อมูลถัง',
            'first_weight' => 'เก็บน้ำหนักถังครั้งแรก',
            'end_of_day' => 'ปิดงาน / คืนอุปกรณ์',
        ],
        'widget_labels' => [
            'server_clock' => 'นาฬิกา / วันที่ server',
            'employee_profile' => 'การ์ดโปรไฟล์พนักงาน',
            'collection_stats' => 'สถิติเก็บขน (KPI)',
            'factory_ops_stats' => 'สถิติฝ่ายปฏิบัติการโรง (รออนุมัติ)',
            'executive_overview' => 'ภาพรวมผู้บริหาร (กราฟ / BI)',
            'menu_tiles' => 'ปุ่มเมนูหลัก',
        ],
    ],

    'menu_api_patterns' => [
        'checkin_prepare' => [
            'api/checkin',
            'api/checkin/pending-shift',
            'api/data/prepare',
            'api/localstorage/data/save',
            'api/mobiletransaction/allfacAndCheckin',
            'api/mobiletransection/allfacAndCheckin',
        ],
        'collection' => [
            'api/mobiletransaction/hos',
            'api/mobiletransection/hos',
            'api/mobile/transaction/*',
            'api/mobiletransaction/start-departure',
            'api/mobiletransaction/report-location',
            'api/mobiletransaction/check-in',
            'api/mobiletransaction/check-out',
        ],
        'factory' => [
            'api/mobiletransaction/fac',
            'api/mobiletransection/fac',
        ],
        'factory_visit' => [
            'api/mobile/factory-visit/list',
            'api/mobile/factory-visit/eligible',
            'api/mobile/factory-visit/open',
            'api/mobile/factory-visit',
            'api/mobile/factory-visit/*',
            'api/mobile/collection-cancel-requests',
            'api/mobile/collection-cancel-requests/*',
        ],
        'transfer_hub' => [
            'api/mobile/transfer-hub/yard-queue',
            'api/mobile/transfer-hub/receive',
            'api/mobile/transfer-hub/loads',
            'api/mobile/transfer-hub/shipments',
        ],
        'transfer_haul' => [
            'api/mobile/transfer-hub/shipments',
            'api/mobile/transfer-hub/shipments/*',
        ],
        'first_weight' => [
            'api/firstweight/*',
        ],
        'tank_change' => [
            'api/requestchange/*',
        ],
        'end_of_day' => [
            'api/checkin/checkout',
            'api/checkin/end-day-status',
            'api/checkin/end-day',
        ],
    ],

    /**
     * API paths still allowed for authenticated users during maintenance shutdown.
     *
     * @see EnsureMobileMaintenanceMode
     */
    'maintenance_exempt_api_patterns' => [
        'api/mobile/config',
        'api/mobile/config/public',
        'api/auth/logout',
        'api/mobile/logs',
        'api/getdatetime',
    ],

    /**
     * Offline emergency cutover — legacy manual blob sync.
     *
     * @see docs/PLAN_OFFLINE_EMERGENCY_TRANSACTION.md §10
     */
    'offline_emergency' => [
        // When false, POST api/localstorage/data/save rejects new writes.
        'legacy_localstorage_save_enabled' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Public privacy policy page (/mobile/privacy — Google Play / in-app link)
    |--------------------------------------------------------------------------
    */
    'privacy' => [
        'version' => env('MOBILE_PRIVACY_VERSION', '2026-07-01'),
        'contact_email' => env('MOBILE_PRIVACY_CONTACT_EMAIL', ''),
        'contact_phone' => env('MOBILE_PRIVACY_CONTACT_PHONE', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Section previews on /settings/mobile (screenshot + caption per section)
    | Images live under public/ — see docs/MOBILE_SETTINGS_PREVIEWS.md
    |--------------------------------------------------------------------------
    */
    'settings_previews' => [
        'rules-checkin-gate' => [
            'image' => 'images/mobile-settings/previews/rules-checkin-gate.jpg',
            'alt' => 'หน้า Home ถูกล็อก / สแกนบัตรเข้างาน',
            'caption' => 'แสดงที่หน้า Home และหน้าสแกนบัตรเข้างาน',
            'impacts' => [
                'โหมดล็อกเมนู / ชั่วโมงค้าง → ล็อกเมนูเหลือแค่สแกนบัตร',
                'รัศมี รพ. / โรงกำจัด → ข้อความระยะตอนเช็คอิน',
            ],
        ],
        'rules-collection' => [
            'image' => 'images/mobile-settings/previews/rules-collection.jpg',
            'alt' => 'หน้ารายการเก็บขนมูลฝอย',
            'caption' => 'แสดงที่เมนูรวมรายการเก็บขน และขั้นตอนยืนยันตัวตน',
            'impacts' => [
                'บังคับเคลียร์งานค้าง / ตามกำหนด → ซ่อนรายการวันนี้จนกว่าจะเคลียร์',
                'ทดสอบสแกนถังที่ รพ. → ชั่ง/ขึ้นรถได้แม้ถังไม่ได้วางที่ รพ. นี้',
                'วิธียืนยัน TES / ลูกค้า / โรงกำจัด → หน้าลายเซ็นหรือ PIN',
            ],
        ],
        'rules-start-work' => [
            'image' => 'images/mobile-settings/previews/rules-start-work.jpg',
            'alt' => 'หน้ารายการโรงกำจัด / เช็คอินเริ่มงาน',
            'caption' => 'แสดงที่เมนูโรงกำจัด และหน้าเช็คอินเริ่มงาน',
            'impacts' => [
                'บังคับ GPS → ขอเปิด GPS ก่อนเข้าเมนู',
                'เช็คอินนอกพื้นที่ / แสดงโรงทั้งหมด → รายการและระยะเช็คอิน',
                'กล่องเลือกโรงกำจัด → หน้าสแกนเข้างาน',
            ],
        ],
        'rules-departure' => [
            'image' => 'images/mobile-settings/previews/rules-departure.jpg',
            'alt' => 'เงื่อนไขก่อนกดเดินทาง',
            'caption' => 'แสดงข้อความบล็อกก่อนกด「เดินทาง」ที่หน้าเช็คอินเตรียมงาน',
            'impacts' => [
                'บังคับสแกนพนักงาน / รถ / อุปกรณ์ / ถัง → เงื่อนไขก่อนเดินทาง (ถังยกเว้นถ้างานวันนี้เป็นห้ามขนย้ายหรือขนย้ายบางส่วนทั้งหมด)',
            ],
        ],
        'rules-logging' => [
            'image' => 'images/mobile-settings/previews/rules-logging.jpg',
            'alt' => 'หน้า Debug log ในแอป',
            'caption' => 'Log ส่งขึ้นเซิร์ฟเวอร์เบื้องหลัง — ดูไฟล์ในแอปได้จากหน้า Debug log',
            'impacts' => [
                'ส่ง log ขึ้นเซิร์ฟเวอร์ → POST api/mobile/logs (ไม่มี UI หลักบน Home)',
            ],
        ],
        'rules-maintenance' => [
            'image' => 'images/mobile-settings/previews/rules-maintenance.jpg',
            'alt' => 'ข้อความปิดปรับปรุงบนหน้า login',
            'caption' => 'แสดงบนหน้า login และบังคับออกจากระบบเมื่อเปิดโหมด',
            'impacts' => [
                'ปิดปรับปรุง + ข้อความ → บล็อก login / บังคับ logout',
                'เมนูทำรายการฉุกเฉิน → ปุ่มบนหน้า login',
            ],
        ],
        'home-global-menus' => [
            'image' => 'images/mobile-settings/previews/home-global-menus.jpg',
            'alt' => 'หน้า Home พร้อมปุ่มเมนูทั้งหมด',
            'caption' => 'แสดง/ซ่อนปุ่มเมนูบนหน้าแรกของแอป',
            'impacts' => [
                'เมนู master แต่ละปุ่ม → เปิด/ปิดไทล์บน Home ทั้งองค์กร',
                'รายละเอียดพนักงาน → การ์ดโปรไฟล์บน Home',
            ],
        ],
        'home-by-role' => [
            'image' => 'images/mobile-settings/previews/home-by-role.jpg',
            'alt' => 'หน้า Home ตามบทบาทพร้อม widget',
            'caption' => 'แสดง widget และเมนูตามบทบาทบนหน้าแรก',
            'impacts' => [
                'Widget / เมนูต่อบทบาท → แผงและปุ่มบน Home ของบทบาทนั้น',
            ],
        ],
        'demo-mode' => [
            'image' => 'images/mobile-settings/previews/demo-mode.jpg',
            'alt' => 'แอปในโหมดทดสอบ',
            'caption' => 'โหมดทดสอบทั้งระบบ — เปิดใช้ bypass และ banner',
            'impacts' => [
                'เปิดโหมดทดสอบ → ใช้ตัวเลือก bypass และ banner ด้านล่าง',
            ],
        ],
        'demo-bypass-device' => [
            'image' => 'images/mobile-settings/previews/demo-bypass.jpg',
            'alt' => 'ข้าม GPS / ระยะ / สแกนกล้อง / ชั่งมือ',
            'caption' => 'Advanced — อุปกรณ์และตำแหน่ง (สำคัญบน emulator)',
            'impacts' => [
                'GPS / ระยะ → เช็คอินนอกสถานที่ได้',
                'สแกนกล้อง / น้ำหนักมือ → ไม่ต้องมีกล้องและตาชั่ง',
            ],
        ],
        'demo-bypass-workflow' => [
            'image' => 'images/mobile-settings/previews/demo-bypass.jpg',
            'alt' => 'ข้ามล็อกเมนูและลำดับงาน',
            'caption' => 'Advanced — ลำดับงานและรายการเก็บขน',
            'impacts' => [
                'ล็อกเมนู / งานค้าง / ตามกำหนด',
            ],
        ],
        'demo-bypass-ops' => [
            'image' => 'images/mobile-settings/previews/demo-bypass.jpg',
            'alt' => 'ข้ามเงื่อนไขก่อนเดินทาง ยืนยัน และจบวัน',
            'caption' => 'Advanced — สแกนเตรียมงาน / ยืนยัน / จบวัน',
            'impacts' => [
                'ก่อนเดินทาง / QR ถัง / auto-sign / คืนอุปกรณ์ก่อนจบวัน',
            ],
        ],
        'demo-banner' => [
            'image' => 'images/mobile-settings/previews/demo-banner.jpg',
            'alt' => 'Banner โหมดทดสอบบนแอป',
            'caption' => 'แถบข้อความเตือนด้านบนของแอปเมื่อโหมดทดสอบเปิด',
            'impacts' => [
                'แสดง banner + ข้อความ → แถบบนหน้าจอแอป',
            ],
        ],
    ],

];
