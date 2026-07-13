<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileHomeCollectionStatsService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MobileHomeCollectionStatsCacheTest extends TestCase
{
    public function test_force_refresh_bypasses_cached_payload(): void
    {
        Cache::flush();

        $userId = 9001;
        $key = 'mobile_home_stats:v2:'.$userId.':'.now()->format('Y-m-d');
        Cache::put($key, [
            'total' => 1,
            'completed' => 0,
            'in_progress' => 1,
            'remaining' => 0,
            'user_id' => $userId,
        ], 120);

        $fresh = [
            'total' => 12,
            'completed' => 3,
            'in_progress' => 1,
            'remaining' => 8,
            'user_id' => $userId,
        ];

        $this->mock(MobileHomeCollectionStatsService::class, function ($mock) use ($userId, $fresh): void {
            $mock->shouldReceive('statsForUser')
                ->once()
                ->with($userId)
                ->andReturn($fresh);
        });

        $out = app(MobileHomeCollectionStatsCache::class)->statsForUser($userId, true);

        $this->assertSame(3, $out['completed']);
        $this->assertSame(12, $out['total']);
    }
}
