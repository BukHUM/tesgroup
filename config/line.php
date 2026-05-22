<?php

return [

    'channel_secret' => env('LINE_CHANNEL_SECRET'),

    'channel_access_token' => env('LINE_CHANNEL_ACCESS_TOKEN'),

    'near_distance_km' => (float) env('LINE_NEAR_DISTANCE_KM', 3),

    'api_base' => 'https://api.line.me/v2/bot',

    'webhook_enabled' => (bool) env('LINE_WEBHOOK_ENABLED', true),

    /** เฉพาะ local/debug: ข้ามตรวจ signature (ห้ามเปิดบน production) */
    'webhook_skip_signature_verify' => (bool) env('LINE_WEBHOOK_SKIP_SIGNATURE_VERIFY', false),

    /** ลิงก์ติดตามลูกค้า /track/{token} */
    'track' => [
        'token_ttl_hours' => (int) env('TRACK_TOKEN_TTL_HOURS', 48),
        'poll_seconds' => (int) env('TRACK_POLL_SECONDS', 20),
        'use_local_tiles' => (bool) env('TRACK_USE_LOCAL_TILES', false),
        'osm_tile_url' => env('TRACK_OSM_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'tile_attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        /** bbox สำหรับ generate tiles: minLng,minLat,maxLng,maxLat */
        'tiles_bbox' => env('TRACK_TILES_BBOX', '100.3,13.5,101.0,14.2'),
        'tiles_zoom_min' => (int) env('TRACK_TILES_ZOOM_MIN', 10),
        'tiles_zoom_max' => (int) env('TRACK_TILES_ZOOM_MAX', 14),
        'tiles_min_png_count' => (int) env('TRACK_TILES_MIN_PNG_COUNT', 20),
        'geofabrik_pbf_url' => env('TRACK_GEOFABRIK_PBF_URL', 'https://download.geofabrik.de/asia/thailand-latest.osm.pbf'),
        /** ความเร็วเฉลี่ยสำหรับ ETA เมื่อ OSRM ไม่ตอบ (กม./ชม.) */
        'eta_avg_speed_kmh' => (float) env('TRACK_ETA_AVG_SPEED_KMH', 28),
        /** เส้นทางถนนผ่าน OSRM (ฟรี) — ปิดได้ถ้าไม่ต้องการเรียกภายนอก */
        'route_enabled' => (bool) env('TRACK_ROUTE_ENABLED', true),
        'osrm_url' => env('TRACK_OSRM_URL', 'https://router.project-osrm.org'),
        'osrm_timeout_seconds' => (int) env('TRACK_OSRM_TIMEOUT_SECONDS', 4),
        'route_cache_seconds' => (int) env('TRACK_ROUTE_CACHE_SECONDS', 90),
    ],

    /**
     * พิกัดทดสอบเมื่อกด «กำลังเดินทาง» จากเว็บ (ขั้นที่ 1)
     * ปิดได้โดยตั้ง LINE_WEB_TEST_DRIVER_LAT/LNG เป็นค่าว่าง
     */
    'web_test' => [
        'driver_lat' => env('LINE_WEB_TEST_DRIVER_LAT', '13.6039884'),
        'driver_lng' => env('LINE_WEB_TEST_DRIVER_LNG', '100.5096366'),
    ],

    /** ลิงก์ประเมินหลังเช็คเอาท์ /survey/{token} */
    'survey' => [
        'token_ttl_days' => (int) env('SURVEY_TOKEN_TTL_DAYS', 30),
        'score_min' => 1,
        'score_max' => 5,
    ],

];
