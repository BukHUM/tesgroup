<?php

return [

    'channel_secret' => env('LINE_CHANNEL_SECRET'),

    'channel_access_token' => env('LINE_CHANNEL_ACCESS_TOKEN'),

    'near_distance_km' => (float) env('LINE_NEAR_DISTANCE_KM', 3),

    'api_base' => 'https://api.line.me/v2/bot',

    'webhook_enabled' => (bool) env('LINE_WEBHOOK_ENABLED', true),

    /** เฉพาะ local/debug: ข้ามตรวจ signature (ห้ามเปิดบน production) */
    'webhook_skip_signature_verify' => (bool) env('LINE_WEBHOOK_SKIP_SIGNATURE_VERIFY', false),

];
