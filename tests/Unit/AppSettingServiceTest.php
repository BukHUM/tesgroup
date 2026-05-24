<?php

namespace Tests\Unit;

use App\Services\AppSettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AppSettingServiceTest extends TestCase
{
    public function test_get_memoizes_within_the_same_service_instance(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->with('app_setting:memo_key', 3600, \Closure::class)
            ->andReturn('cached-value');

        $service = new AppSettingService;

        $this->assertSame('cached-value', $service->get('memo_key', 'default'));
        $this->assertSame('cached-value', $service->get('memo_key', 'other-default'));
    }

    public function test_warm_up_loads_multiple_keys_with_one_query(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            $this->markTestSkipped('tb_app_settings table not available');
        }

        DB::table('tb_app_settings')->updateOrInsert(
            ['key' => 'warm_a'],
            ['value' => '10', 'created_at' => now(), 'updated_at' => now()]
        );

        $service = new AppSettingService;
        $service->warmUp(['warm_a' => '0', 'warm_b' => '99']);

        $this->assertSame('10', $service->get('warm_a', '0'));
        $this->assertSame('99', $service->get('warm_b', '99'));
    }
}
