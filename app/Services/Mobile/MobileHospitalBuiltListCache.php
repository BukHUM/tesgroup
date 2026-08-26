<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Caches the built hospital collection list (after schedule filter + sort) per user/day
 * so page 2+ does not re-query and rebuild ~700 rows.
 */
final class MobileHospitalBuiltListCache
{
    private const TTL_SECONDS = 180;

    /**
     * @param  callable(): array<int, object>  $buildFullList
     * @return array{0: array<int, object>, 1: int, 2: bool}
     */
    public function paginate(
        User $user,
        ?float $lat,
        ?float $lng,
        MobileListPagination $pagination,
        bool $forceRefresh,
        callable $buildFullList,
    ): array {
        $key = $this->cacheKey($user, $lat, $lng);

        if ($forceRefresh) {
            Cache::forget($key);
        }

        /** @var array<int, array<string, mixed>>|null $cached */
        $cached = Cache::get($key);
        $cacheHit = $cached !== null;

        if ($cached === null) {
            $built = $buildFullList();
            $cached = array_map(static fn ($row) => (array) $row, $built);
            // อย่าแคช [] — เคยทำให้ stats มีตัวเลขแต่ data ว่าง 3 นาที
            if ($cached !== []) {
                Cache::put($key, $cached, self::TTL_SECONDS);
            }
        }

        $total = count($cached);
        $slice = array_slice($cached, $pagination->offset(), $pagination->perPage);
        $objects = array_map(static fn (array $row) => (object) $row, $slice);

        return [$objects, $total, $cacheHit];
    }

    public function forgetForUser(int $userId): void
    {
        $today = now()->format('Y-m-d');
        $genKey = $this->generationKey($userId, $today);
        $next = (int) Cache::get($genKey, 0) + 1;
        Cache::put($genKey, $next, 86400);
    }

    private function cacheKey(User $user, ?float $lat, ?float $lng): string
    {
        return $this->keyFor(
            (int) $user->id,
            now()->format('Y-m-d'),
            ($lat !== null && $lng !== null)
                ? sprintf('%.3f,%.3f', $lat, $lng)
                : 'none',
        );
    }

    private function keyFor(int $userId, string $today, string $gpsKey): string
    {
        $gen = (int) Cache::get($this->generationKey($userId, $today), 0);

        return 'mobile_hos_built:v7:'.$userId.':'.$today.':'.$gpsKey.':g'.$gen;
    }

    private function generationKey(int $userId, string $today): string
    {
        return 'mobile_hos_built_gen:'.$userId.':'.$today;
    }
}
