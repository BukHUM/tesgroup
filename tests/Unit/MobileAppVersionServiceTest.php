<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileAppVersionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobileAppVersionServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_current_is_cached(): void
    {
        DB::shouldReceive('selectOne')
            ->once()
            ->andReturn((object) ['version' => '2.5.0']);

        $service = new MobileAppVersionService;

        $this->assertSame('2.5.0', $service->current());
        $this->assertSame('2.5.0', $service->current());
    }

    public function test_forget_clears_cache(): void
    {
        DB::shouldReceive('selectOne')
            ->twice()
            ->andReturn((object) ['version' => '1.0.0']);

        $service = new MobileAppVersionService;
        $service->current();
        MobileAppVersionService::forget();
        $service->current();
        $this->assertTrue(true);
    }
}
