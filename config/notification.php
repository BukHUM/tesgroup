<?php

return [

    /*
  |--------------------------------------------------------------------------
  | Notification events (ระดับระบบ — web bell / email)
  |--------------------------------------------------------------------------
  */
    'events' => [
        'transaction_created' => [
            'label' => 'สร้างรายการขนส่งใหม่',
            'group' => 'transactions',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'none', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['transactions']]],
            ],
        ],
        'transaction_checkin' => [
            'label' => 'เช็คอินเก็บขนส่ง',
            'group' => 'transactions',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'none', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'none', 'recipient_payload' => null],
            ],
        ],
        'transaction_completed' => [
            'label' => 'เช็คเอาท์ / จบจุดเก็บขน',
            'group' => 'transactions',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'none', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['transactions']]],
            ],
        ],
        'feedback_ticket_created' => [
            'label' => 'คำขอ feedback ใหม่',
            'group' => 'feedback',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'feedback_managers', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'feedback_managers', 'recipient_payload' => null],
            ],
        ],
        'feedback_ticket_status' => [
            'label' => 'เปลี่ยนสถานะคำขอ feedback',
            'group' => 'feedback',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'reporter', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'reporter', 'recipient_payload' => null],
            ],
        ],
        'feedback_ticket_reply' => [
            'label' => 'ตอบกลับในคำขอ feedback',
            'group' => 'feedback',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'none', 'recipient_payload' => null],
                'email' => ['enabled' => false, 'recipient_mode' => 'none', 'recipient_payload' => null],
            ],
        ],
        'mobile_device_registration_request' => [
            'label' => 'คำขอลงทะเบียนเครื่องมือถือ',
            'group' => 'system',
            'channels' => ['web', 'email'],
            'default' => [
                'web' => ['enabled' => true, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['users']]],
                'email' => ['enabled' => false, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['users']]],
            ],
        ],
        'backup_completed' => [
            'label' => 'สำรองข้อมูลสำเร็จ',
            'group' => 'system',
            'channels' => ['email'],
            'default' => [
                'email' => ['enabled' => false, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['settings']]],
            ],
        ],
        'backup_failed' => [
            'label' => 'สำรองข้อมูลล้มเหลว',
            'group' => 'system',
            'channels' => ['email'],
            'default' => [
                'email' => ['enabled' => true, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['settings']]],
            ],
        ],
        'line_push_failed' => [
            'label' => 'ส่ง LINE ไม่สำเร็จ (แจ้งแอดมิน)',
            'group' => 'system',
            'channels' => ['email'],
            'default' => [
                'email' => ['enabled' => true, 'recipient_mode' => 'permission', 'recipient_payload' => ['permissions' => ['settings']]],
            ],
        ],
    ],

    'event_groups' => [
        'transactions' => 'การขนส่ง',
        'feedback' => 'Feedback',
        'system' => 'ระบบ',
    ],

    'recipient_modes' => [
        'none' => 'ค่าเริ่มต้น (ตามกลุ่มเหตุการณ์)',
        'roles' => 'ตาม Role',
        'users' => 'ระบุผู้ใช้',
        'permission' => 'ตามสิทธิ์เมนู',
        'external_emails' => 'อีเมลภายนอก (เฉพาะช่องทางอีเมล)',
        'feedback_managers' => 'ทีมจัดการ Feedback',
        'reporter' => 'ผู้แจ้ง (ในเคส)',
    ],

    /*
  |--------------------------------------------------------------------------
  | Channel config keys (DB + env fallback)
  |--------------------------------------------------------------------------
  */
    'channels' => [
        'line' => [
            'enabled' => ['secret' => false, 'env' => null, 'default' => true, 'type' => 'bool'],
            'channel_secret' => ['secret' => true, 'env' => 'LINE_CHANNEL_SECRET', 'default' => null, 'type' => 'string'],
            'channel_access_token' => ['secret' => true, 'env' => 'LINE_CHANNEL_ACCESS_TOKEN', 'default' => null, 'type' => 'string'],
            'near_distance_km' => ['secret' => false, 'env' => 'LINE_NEAR_DISTANCE_KM', 'default' => 3, 'type' => 'float'],
            'webhook_enabled' => ['secret' => false, 'env' => 'LINE_WEBHOOK_ENABLED', 'default' => true, 'type' => 'bool'],
            'webhook_skip_signature_verify' => ['secret' => false, 'env' => 'LINE_WEBHOOK_SKIP_SIGNATURE_VERIFY', 'default' => false, 'type' => 'bool'],
            'web_test_driver_lat' => ['secret' => false, 'env' => 'LINE_WEB_TEST_DRIVER_LAT', 'default' => null, 'type' => 'string'],
            'web_test_driver_lng' => ['secret' => false, 'env' => 'LINE_WEB_TEST_DRIVER_LNG', 'default' => null, 'type' => 'string'],
        ],
        /** พอร์ทัลลูกค้า /portal — LINE Login + LIFF (แยกจาก Messaging API) */
        'portal' => [
            'login_channel_id' => ['secret' => false, 'env' => 'LINE_LOGIN_CHANNEL_ID', 'default' => null, 'type' => 'string'],
            'login_channel_secret' => ['secret' => true, 'env' => 'LINE_LOGIN_CHANNEL_SECRET', 'default' => null, 'type' => 'string'],
            'liff_id' => ['secret' => false, 'env' => 'LINE_LIFF_ID', 'default' => null, 'type' => 'string'],
        ],
        'email' => [
            'enabled' => ['secret' => false, 'env' => null, 'default' => false, 'type' => 'bool'],
            'mailer' => ['secret' => false, 'env' => 'MAIL_MAILER', 'default' => 'smtp', 'type' => 'string'],
            'host' => ['secret' => false, 'env' => 'MAIL_HOST', 'default' => null, 'type' => 'string'],
            'port' => ['secret' => false, 'env' => 'MAIL_PORT', 'default' => 587, 'type' => 'int'],
            'encryption' => ['secret' => false, 'env' => null, 'default' => 'tls', 'type' => 'string'],
            'username' => ['secret' => false, 'env' => 'MAIL_USERNAME', 'default' => null, 'type' => 'string'],
            'password' => ['secret' => true, 'env' => 'MAIL_PASSWORD', 'default' => null, 'type' => 'string'],
            'from_address' => ['secret' => false, 'env' => 'MAIL_FROM_ADDRESS', 'default' => null, 'type' => 'string'],
            'from_name' => ['secret' => false, 'env' => 'MAIL_FROM_NAME', 'default' => null, 'type' => 'string'],
        ],
    ],

    /*
  |--------------------------------------------------------------------------
  | SMTP presets (ค่าเริ่มต้นเมื่อเลือก Mailer = SMTP ในหน้าตั้งค่า)
  |--------------------------------------------------------------------------
  */
    'smtp_presets' => [
        'gmail' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
    ],

    'cache_ttl_seconds' => 300,

    /*
  |--------------------------------------------------------------------------
  | In-app bell notifications (tb_notifications)
  |--------------------------------------------------------------------------
  */
    'in_app' => [
        'retention_days_default' => (int) env('IN_APP_NOTIFICATION_RETENTION_DAYS', 3),
        'retention_days_options' => [3, 7, 14, 30, 60, 90, 180, 365],
        'setting_key' => 'in_app_notification_retention_days',
    ],

];
