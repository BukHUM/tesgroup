<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database cache — ล้างรายการหมดอายุในตาราง cache / cache_locks
    |--------------------------------------------------------------------------
    |
    | แต่ละแถวมีคอลัมน์ expiration (unix timestamp) ตาม TTL ของแต่ละ key
    | ไม่ได้เก็บแบบ "กี่วัน" แบบ audit log — การ prune ลบแถวที่ expiration <= ตอนนี้
    |
    */

    'auto_prune_enabled_default' => true,

    'auto_prune_interval_hours_default' => 6,

  /** ตัวเลือกช่วงเวลาระหว่างการล้างอัตโนมัติ (ชั่วโมง) */
    'auto_prune_interval_options' => [1, 3, 6, 12, 24],

    'setting_auto_prune_enabled' => 'cache_db_auto_prune_enabled',

    'setting_auto_prune_interval_hours' => 'cache_db_auto_prune_interval_hours',

];
