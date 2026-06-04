<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cached mobile API app version (`tb_appversion`) — avoids per-response SELECT.
 */
final class MobileAppVersionService
{
    private const CACHE_KEY = 'mobile_api_app_version';

    private const TTL_SECONDS = 300;

    public function current(): string
    {
        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, function (): string {
            try {
                $row = DB::selectOne('SELECT version_id, version FROM tb_appversion LIMIT 1');
                if ($row === null) {
                    return '1.0.0';
                }

                return (string) ($row->version_id ?? $row->version ?? '1.0.0');
            } catch (\Throwable) {
                return '1.0.0';
            }
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
