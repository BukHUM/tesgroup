<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Transaction Cache Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the cache configuration for transaction-related data
    | to improve performance when dealing with large datasets.
    |
    */

    'cache' => [
        // Cache duration in seconds (5 minutes = 300 seconds)
        'duration' => env('TRANSACTION_CACHE_DURATION', 300),
        
        // Cache keys for different data types
        'keys' => [
            'hospitals_active' => 'hospitals_active',
            'factories_active' => 'factories_active',
            'waste_types_active' => 'waste_types_active',
            'users_active' => 'users_active',
            'cars_active' => 'cars_active',
            'transaction_stats' => 'transaction_stats',
        ],
        
        // Enable/disable caching
        'enabled' => env('TRANSACTION_CACHE_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Performance Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for optimizing transaction queries and performance.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Unified query (live vs vw_transaction_all)
    |--------------------------------------------------------------------------
    |
    | รายการธุรกรรมช่วงวันล่าสุด query จาก tb_transaction ตรงๆ ได้ (เร็วกว่า UNION archive)
    | สถานะ overdue / ค้นหาข้ามปี ยังใช้ vw_transaction_all
    |
    */
    'unified_query' => [
        'prefer_live_table' => env('TRANSACTION_PREFER_LIVE_TABLE', true),
        'live_only_within_days' => (int) env('TRANSACTION_LIVE_ONLY_WITHIN_DAYS', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction form — พนักงานเก็บขน
    |--------------------------------------------------------------------------
    |
    | จำนวนช่องเลือกพนักงานเก็บขนบนฟอร์มเพิ่ม/แก้ไขรายการ (backend รองรับสูงสุด 5)
    |
    */
    'worker_form_slots' => (int) env('TRANSACTION_WORKER_FORM_SLOTS', 3),

    'performance' => [
        // Default pagination size
        'pagination_size' => env('TRANSACTION_PAGINATION_SIZE', 15),
        
        // Maximum search results
        'max_search_results' => env('TRANSACTION_MAX_SEARCH_RESULTS', 10),
        
        // Enable query optimization
        'optimize_queries' => env('TRANSACTION_OPTIMIZE_QUERIES', true),
        
        // Enable selective loading
        'selective_loading' => env('TRANSACTION_SELECTIVE_LOADING', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Indexes Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for database indexes to improve query performance.
    |
    */

    'indexes' => [
        // Enable automatic index creation
        'auto_create' => env('TRANSACTION_AUTO_INDEXES', true),
        
        // Index types to create
        'types' => [
            'composite' => true,
            'single_column' => true,
            'text_search' => true,
        ],
    ],
];
