<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public corporate stats API
    |--------------------------------------------------------------------------
    |
    | Read-only aggregates for the standalone corporate website.
    | Optional bearer token — if empty, endpoints are open (rate-limited).
    |
    */

    'founded_year' => (int) env('PUBLIC_STATS_FOUNDED_YEAR', env('CORPORATE_FOUNDED_YEAR', 2004)),

    'api_token' => env('PUBLIC_STATS_API_TOKEN', ''),

];
