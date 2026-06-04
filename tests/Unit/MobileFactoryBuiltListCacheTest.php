<?php

namespace Tests\Unit;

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
        [$slice1, $total1] = $cache->paginate($p1, false, $build);
        $this->assertSame(1, $buildCount);
        $this->assertCount(2, $slice1);
        $this->assertSame(3, $total1);

        $p2 = new MobileListPagination(2, 2);
        [$slice2, $total2] = $cache->paginate($p2, false, $build);
        $this->assertSame(1, $buildCount);
        $this->assertCount(1, $slice2);
        $this->assertSame(12, $slice2[0]->id);
        $this->assertSame(3, $total2);
    }
}
