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

    public function test_set_many_upserts_multiple_keys(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            $this->markTestSkipped('tb_app_settings table not available');
        }

        $service = new AppSettingService;
        $service->setMany([
            'batch_a' => '1',
            'batch_b' => 'hello',
        ]);

        $this->assertSame('1', DB::table('tb_app_settings')->where('key', 'batch_a')->value('value'));
        $this->assertSame('hello', DB::table('tb_app_settings')->where('key', 'batch_b')->value('value'));

        $service->setMany([
            'batch_a' => '2',
            'batch_b' => 'world',
        ]);

        $this->assertSame('2', DB::table('tb_app_settings')->where('key', 'batch_a')->value('value'));
        $this->assertSame('world', DB::table('tb_app_settings')->where('key', 'batch_b')->value('value'));
    }

    public function test_begin_batch_commits_with_single_upsert(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            $this->markTestSkipped('tb_app_settings table not available');
        }

        DB::enableQueryLog();

        $service = new AppSettingService;
        $service->beginBatch();
        $service->set('batch_x', '1');
        $service->set('batch_y', '2');
        $service->commitBatch();

        $writes = collect(DB::getQueryLog())
            ->filter(fn (array $entry) => str_contains(strtolower($entry['query']), 'tb_app_settings'))
            ->values();

        DB::disableQueryLog();

        $this->assertSame(1, $writes->count());
        $this->assertSame('1', DB::table('tb_app_settings')->where('key', 'batch_x')->value('value'));
        $this->assertSame('2', DB::table('tb_app_settings')->where('key', 'batch_y')->value('value'));
    }
}
