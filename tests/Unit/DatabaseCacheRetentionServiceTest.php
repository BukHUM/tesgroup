<?php

namespace Tests\Unit;

use App\Services\DatabaseCacheRetentionService;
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
}
