<?php

return [

    'enabled' => (bool) env('PORTAL_ENABLED', true),

  /** Session keys live under prefix `portal.` */
    'session_lifetime_minutes' => (int) env('PORTAL_SESSION_LIFETIME', 120),

    /** แสดงรายการล่วงหน้าไม่เกินกี่เดือนจากวันนี้ (D4) */
    'upcoming_months' => (int) env('PORTAL_UPCOMING_MONTHS', 12),

    /** สัญญาใกล้หมดอายุ — แจ้งเมื่อเหลือไม่เกิน N วัน */
    'contract_expiring_days' => (int) env('PORTAL_CONTRACT_EXPIRING_DAYS', 30),

    /** จำนวนเดือนในหน้าสถิติ (กราฟ) */
    'stats_months' => (int) env('PORTAL_STATS_MONTHS', 6),

    /** จำนวนรายการแสดงใน preview งานล่วงหน้าบนแดชบอร์ด */
    'upcoming_preview_limit' => (int) env('PORTAL_UPCOMING_PREVIEW_LIMIT', 8),

    /** Cache สรุปแดชบอร์ด/แท็บ/สถิติ (วินาที) — 0 = ปิด */
    'cache_seconds' => (int) env('PORTAL_CACHE_SECONDS', 45),

    'features' => [
        'contract_download' => (bool) env('PORTAL_CONTRACT_DOWNLOAD', true),
        'contact_request' => (bool) env('PORTAL_CONTACT_REQUEST', true),
        'stats_csv_export' => (bool) env('PORTAL_STATS_CSV_EXPORT', true),
        'vehicle_tracking' => (bool) env('PORTAL_VEHICLE_TRACKING', true),
    ],

    /** ติดตามรถในพอร์ทัล — พิกัดเก่ากว่านี้ถือว่าไม่ส่งจากมือถือแล้ว */
    'tracking' => [
        'location_max_age_minutes' => (int) env('PORTAL_TRACK_LOCATION_MAX_AGE', 20),
    ],

    /*
    | LINE Login / LIFF — ค่าหลักตั้งที่ ตั้งค่าระบบ → การแจ้งเตือน → แท็บ LINE OA (ส่วนพอร์ทัลลูกค้า)
    | ค่าด้านล่างเป็น fallback จาก .env เท่านั้น (ใช้ตอน deploy ครั้งแรก / notification:import-env)
    */
    'line_login' => [
        'channel_id' => env('LINE_LOGIN_CHANNEL_ID'),
        'channel_secret' => env('LINE_LOGIN_CHANNEL_SECRET'),
        'authorize_url' => 'https://access.line.me/oauth2/v2.1/authorize',
        'token_url' => 'https://api.line.me/oauth2/v2.1/token',
        'verify_url' => 'https://api.line.me/oauth2/v2.1/verify',
        'profile_url' => 'https://api.line.me/v2/profile',
        'callback_path' => '/portal/auth/line/callback',
    ],

    'liff' => [
        'id' => env('LINE_LIFF_ID'),
    ],

    /**
     * Local only: login ด้วย line_user_id โดยไม่ผ่าน LINE (ต้อง APP_DEBUG=true)
     */
    'dev_login' => (bool) env('PORTAL_DEV_LOGIN', false),

    'pdpa' => [
        'enabled' => (bool) env('PORTAL_PDPA_CONSENT', true),
        'version' => env('PORTAL_PDPA_VERSION', '2026-06-01'),
        /** ลิงก์นโยบายภายนอก (ถ้าว่าง ใช้หน้า /portal/pdpa/policy) */
        'policy_url' => env('PORTAL_PDPA_POLICY_URL'),
    ],

];
