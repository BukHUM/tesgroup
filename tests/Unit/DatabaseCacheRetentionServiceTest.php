<?php

namespace Tests\Unit;

use App\Services\DatabaseCacheRetentionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseCacheRetentionServiceTest extends TestCase
{
    public function test_prune_expired_deletes_only_past_expiration_rows(): void
    {
        if (! Schema::hasTable('cache')) {
            $this->markTestSkipped('cache table not migrated');
        }

        Config::set('cache.default', 'database');

        DB::table('cache')->delete();
        DB::table('cache')->insert([
            [
                'key' => 'test-expired',
                'value' => 'e:1;',
                'expiration' => now()->subHour()->timestamp,
            ],
            [
                'key' => 'test-active',
                'value' => 'e:1;',
                'expiration' => now()->addHour()->timestamp,
            ],
        ]);

        $service = app(DatabaseCacheRetentionService::class);
        $deleted = $service->pruneExpired();

        $this->assertSame(1, $deleted['cache']);
        $this->assertTrue(DB::table('cache')->where('key', 'test-active')->exists());
        $this->assertFalse(DB::table('cache')->where('key', 'test-expired')->exists());
    }

    public function test_reading_prune_settings_uses_one_app_settings_query(): void
    {
        Schema::dropIfExists('tb_app_settings');
        Schema::create('tb_app_settings', function ($table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Config::set('cache.default', 'array');
        Cache::flush();

        $service = app(DatabaseCacheRetentionService::class);

        DB::enableQueryLog();
        $service->pruneIfDue();
        $enabled = $service->autoPruneEnabled();
        $hours = $service->autoPruneIntervalHours();
        $log = collect(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertIsBool($enabled);
        $this->assertContains($hours, $service->allowedIntervalHours());

        $appSettingQueries = $log
            ->filter(fn (array $entry) => str_contains(strtolower($entry['query']), 'tb_app_settings'))
            ->values();

        $perKeySelects = $appSettingQueries->filter(
            fn (array $entry) => str_contains(strtolower($entry['query']), 'where "key" = ?')
                || str_contains(strtolower($entry['query']), 'where `key` = ?')
        );

        $this->assertSame(
            0,
            $perKeySelects->count(),
            'Expected no per-key tb_app_settings SELECTs; got: '.$perKeySelects->pluck('query')->implode(' | ')
        );
        $this->assertLessThanOrEqual(
            1,
            $appSettingQueries->count(),
            'Expected at most one batched tb_app_settings query'
        );
    }
}
