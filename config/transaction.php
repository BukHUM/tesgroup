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
