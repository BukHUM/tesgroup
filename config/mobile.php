<?php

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
        'mobile_demo_bypass_work_route_scope' => '1',
        'mobile_show_environment_banner' => '0',
        'mobile_environment_banner_text' => 'โหมดทดสอบ',

        // Field rules
        'mobile_require_gps' => '1',
        'mobile_hospital_checkin_radius_km' => '1.0',
        'mobile_checkin_stale_hours' => '15',

        // Maintenance
        'mobile_maintenance_enabled' => '0',
        'mobile_maintenance_message' => 'ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง',

        // Menu feature flags
        'mobile_menu_collection_enabled' => '1',
        'mobile_menu_factory_enabled' => '1',
        'mobile_menu_checkin_prepare_enabled' => '1',
        'mobile_menu_tank_change_enabled' => '1',
        'mobile_menu_first_weight_enabled' => '1',
    ],

    'limits' => [
        'mobile_hospital_checkin_radius_km' => ['min' => 0.1, 'max' => 50.0],
        'mobile_checkin_stale_hours' => ['min' => 1, 'max' => 168],
        'mobile_environment_banner_text' => ['max' => 120],
        'mobile_maintenance_message' => ['max' => 500],
    ],

];
