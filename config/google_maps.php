<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Maps Platform — Places (ค้นหาสถานที่)
    |--------------------------------------------------------------------------
    |
    | ใช้เฉพาะค้นหาชื่อสถานที่ใน modal เลือกพิกัด (แผนที่ยังเป็น OpenStreetMap)
    | เปิด Places API (New) ใน Google Cloud และใส่ API key ด้านล่าง
    |
    */

    'places_api_key' => env('GOOGLE_MAPS_API_KEY'),

    'language' => env('GOOGLE_MAPS_LANGUAGE', 'th'),

    'region' => env('GOOGLE_MAPS_REGION', 'TH'),

];
