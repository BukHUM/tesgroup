<?php

use App\Support\CorporateSite;

if (! function_exists('corporate_url')) {
    /**
     * Absolute URL for a corporate public path (e.g. "news", "news/foo").
     */
    function corporate_url(string $path = ''): string
    {
        return CorporateSite::url($path);
    }
}
