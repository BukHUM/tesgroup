<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileListPagination;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MobileFactoryBuiltListCacheTest extends TestCase
{
    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_page_two_uses_cache_without_rebuilding(): void
    {
        $user = new User;
        $user->id = 42;

        $cache = new MobileFactoryBuiltListCache;
        $buildCount = 0;

        $build = function () use (&$buildCount): array {
            $buildCount++;

            return [
                (object) ['id' => 10],
                (object) ['id' => 11],
                (object) ['id' => 12],
            ];
        };

        $p1 = new MobileListPagination(1, 2);
        [$slice1, $total1] = $cache->paginate($user, $p1, false, $build);
        $this->assertSame(1, $buildCount);
        $this->assertCount(2, $slice1);
        $this->assertSame(3, $total1);

        $p2 = new MobileListPagination(2, 2);
        [$slice2, $total2] = $cache->paginate($user, $p2, false, $build);
        $this->assertSame(1, $buildCount);
        $this->assertCount(1, $slice2);
        $this->assertSame(12, $slice2[0]->id);
        $this->assertSame(3, $total2);
    }

    public function test_cache_keys_are_separate_per_user(): void
    {
        $userA = new User;
        $userA->id = 10;
        $userB = new User;
        $userB->id = 20;

        $cache = new MobileFactoryBuiltListCache;
        $buildA = 0;
        $buildB = 0;

        $cache->paginate($userA, new MobileListPagination(1, 10), false, function () use (&$buildA): array {
            $buildA++;

            return [(object) ['id' => 1]];
        });
        $cache->paginate($userB, new MobileListPagination(1, 10), false, function () use (&$buildB): array {
            $buildB++;

            return [(object) ['id' => 2]];
        });

        $this->assertSame(1, $buildA);
        $this->assertSame(1, $buildB);

        $cache->paginate($userA, new MobileListPagination(1, 10), false, function () use (&$buildA): array {
            $buildA++;

            return [(object) ['id' => 1]];
        });
        $cache->paginate($userB, new MobileListPagination(1, 10), false, function () use (&$buildB): array {
            $buildB++;

            return [(object) ['id' => 2]];
        });

        $this->assertSame(1, $buildA);
        $this->assertSame(1, $buildB);
    }
}
