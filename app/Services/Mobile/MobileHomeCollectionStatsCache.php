<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for home / hub collection stats (aligns with app TTL ~2 min).
 */
final class MobileHomeCollectionStatsCache
{
    private const TTL_SECONDS = 120;

    /**
     * @return array<string, int|string>
     */
    public function statsForUser(int $userId, bool $forceRefresh = false): array
    {
        // v8: ไม่นับงานที่รับเข้าศูนย์พักแล้วในการ์ดรายการเก็บขน
        $key = 'mobile_home_stats:v8:'.$userId.':'.now()->format('Y-m-d');

        if ($forceRefresh) {
            $this->forgetForUser($userId);
        }

        return Cache::remember($key, self::TTL_SECONDS, function () use ($userId): array {
            return app(MobileHomeCollectionStatsService::class)->statsForUser($userId);
        });
    }

    public function forgetForUser(int $userId): void
    {
        $day = now()->format('Y-m-d');
        Cache::forget('mobile_home_stats:v8:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v7:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v6:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v5:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v4:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v3:'.$userId.':'.$day);
        Cache::forget('mobile_home_stats:v2:'.$userId.':'.$day);
        // Legacy key from before driver-weigh-complete semantics
        Cache::forget('mobile_home_stats:v1:'.$userId.':'.$day);
    }
}
