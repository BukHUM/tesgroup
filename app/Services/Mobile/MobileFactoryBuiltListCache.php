<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Caches the per-user factory delivery list so page 2+ does not re-run the heavy JOIN.
 */
final class MobileFactoryBuiltListCache
{
    private const TTL_SECONDS = 180;

    /**
     * @param  callable(): array<int, object>  $buildFullList
     * @return array{0: array<int, object>, 1: int}
     */
    public function paginate(
        User $user,
        MobileListPagination $pagination,
        bool $forceRefresh,
        callable $buildFullList,
    ): array {
        $key = $this->cacheKey($user);

        if ($forceRefresh) {
            Cache::forget($key);
        }

        /** @var array<int, array<string, mixed>>|null $cached */
        $cached = Cache::get($key);

        if ($cached === null) {
            $built = $buildFullList();
            $cached = array_map(static fn ($row) => (array) $row, $built);
            Cache::put($key, $cached, self::TTL_SECONDS);
        }

        $total = count($cached);
        $slice = array_slice($cached, $pagination->offset(), $pagination->perPage);
        $objects = array_map(static fn (array $row) => (object) $row, $slice);

        return [$objects, $total];
    }

    public function forget(?User $user = null): void
    {
        if ($user !== null) {
            Cache::forget($this->cacheKey($user));

            return;
        }

        $this->forgetAllForToday();
    }

    public function forgetAllForToday(): void
    {
        Cache::forget($this->legacyCacheKey());
    }

    private function cacheKey(User $user): string
    {
        return 'mobile_fac_built:v2:'.now()->format('Y-m-d').':user:'.(int) $user->id;
    }

    private function legacyCacheKey(): string
    {
        return 'mobile_fac_built:v1:'.now()->format('Y-m-d');
    }
}
