<?php

namespace App\Http\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Replay cached JSON for duplicate mobile mutations (Idempotency-Key header).
 */
trait HandlesMobileIdempotency
{
    /**
     * @return array<string, mixed>|null
     */
    protected function mobileIdempotencyCachedResponse(Request $request): ?array
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '' || strlen($key) > 128) {
            return null;
        }

        $userId = $request->user()?->id ?? 'guest';
        $cacheKey = 'mobile_idem:'.$userId.':'.hash('sha256', $key);
        $cached = Cache::get($cacheKey);

        return is_array($cached) ? $cached : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function mobileIdempotencyStore(Request $request, array $payload): void
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '' || strlen($key) > 128) {
            return;
        }

        $userId = $request->user()?->id ?? 'guest';
        $cacheKey = 'mobile_idem:'.$userId.':'.hash('sha256', $key);
        Cache::put($cacheKey, $payload, now()->addDay());
    }
}
