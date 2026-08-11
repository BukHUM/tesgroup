<?php

namespace Tests\Unit;

use App\Services\ChannelSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChannelSettingsPreloadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_notification_channel_config');
        Schema::create('tb_notification_channel_config', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 32);
            $table->string('config_key', 100);
            $table->text('config_value')->nullable();
            $table->unsignedTinyInteger('is_secret')->default(0);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['channel', 'config_key']);
        });

        Cache::flush();
    }

    public function test_portal_login_reads_hit_config_table_once(): void
    {
        DB::table('tb_notification_channel_config')->insert([
            [
                'channel' => 'portal',
                'config_key' => 'login_channel_id',
                'config_value' => 'channel-123',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'portal',
                'config_key' => 'login_channel_secret',
                'config_value' => 'secret-xyz',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'portal',
                'config_key' => 'liff_id',
                'config_value' => 'liff-abc',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            if (preg_match('/from [`"]?tb_notification_channel_config[`"]?/i', $query->sql) === 1) {
                $queries++;
            }
        });

        $service = app(ChannelSettingsService::class);

        $this->assertTrue($service->isPortalLineLoginConfigured());
        $this->assertSame('liff-abc', $service->getPortalLiffId());

        $this->assertSame(1, $queries);
    }

    public function test_all_for_channel_and_summary_preload_once_per_channel(): void
    {
        DB::table('tb_notification_channel_config')->insert([
            [
                'channel' => 'line',
                'config_key' => 'enabled',
                'config_value' => '1',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'line',
                'config_key' => 'channel_access_token',
                'config_value' => 'token-abc',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'email',
                'config_key' => 'enabled',
                'config_value' => '1',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'email',
                'config_key' => 'host',
                'config_value' => 'smtp.gmail.com',
                'is_secret' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            if (preg_match('/from [`"]?tb_notification_channel_config[`"]?/i', $query->sql) === 1) {
                $queries++;
            }
        });

        $service = app(ChannelSettingsService::class);
        $service->getChannelSummary('line');
        $service->getChannelSummary('email');
        $service->allForChannel('line');
        $service->allForChannel('portal');
        $service->allForChannel('email');

        // One batched preload query per channel (line, email, portal)
        $this->assertSame(3, $queries);
    }
}
