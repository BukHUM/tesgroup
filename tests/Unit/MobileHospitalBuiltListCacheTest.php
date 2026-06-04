<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Services\Mobile\MobileListPagination;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MobileHospitalBuiltListCacheTest extends TestCase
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
        $cache = new MobileHospitalBuiltListCache;
        $buildCount = 0;

        $build = function () use (&$buildCount): array {
            $buildCount++;

            return [
                (object) ['id' => 1, 'hospital_name' => 'A'],
                (object) ['id' => 2, 'hospital_name' => 'B'],
                (object) ['id' => 3, 'hospital_name' => 'C'],
            ];
        };

        $p1 = new MobileListPagination(1, 2);
        [$slice1, $total1, $hit1] = $cache->paginate($user, null, null, $p1, false, $build);
        $this->assertFalse($hit1);
        $this->assertSame(1, $buildCount);
        $this->assertCount(2, $slice1);
        $this->assertSame(3, $total1);

        $p2 = new MobileListPagination(2, 2);
        [$slice2, $total2, $hit2] = $cache->paginate($user, null, null, $p2, false, $build);
        $this->assertTrue($hit2);
        $this->assertSame(1, $buildCount);
        $this->assertCount(1, $slice2);
        $this->assertSame(3, $total2);
        $this->assertSame(3, $slice2[0]->id);
    }

    public function test_empty_built_list_is_not_cached(): void
    {
        $user = new User;
        $user->id = 99;
        $cache = new MobileHospitalBuiltListCache;
        $buildCount = 0;

        $cache->paginate(
            $user,
            null,
            null,
            new MobileListPagination(1, 40),
            false,
            function () use (&$buildCount): array {
                $buildCount++;

                return [];
            },
        );

        $cache->paginate(
            $user,
            null,
            null,
            new MobileListPagination(1, 40),
            false,
            function () use (&$buildCount): array {
                $buildCount++;

                return [(object) ['id' => 1]];
            },
        );

        $this->assertSame(2, $buildCount);
    }

    public function test_stale_empty_cache_entry_triggers_rebuild(): void
    {
        $user = new User;
        $user->id = 77;
        $today = now()->format('Y-m-d');
        Cache::put('mobile_hos_built:v5:77:'.$today.':none', [], 60);

        $buildCount = 0;
        $cache = new MobileHospitalBuiltListCache;

        [$slice, $total, $hit] = $cache->paginate(
            $user,
            null,
            null,
            new MobileListPagination(1, 40),
            false,
            function () use (&$buildCount): array {
                $buildCount++;

                return [(object) ['id' => 5, 'hospital_name' => 'X']];
            },
        );

        $this->assertFalse($hit);
        $this->assertSame(1, $buildCount);
        $this->assertCount(1, $slice);
        $this->assertSame(1, $total);
    }
}
