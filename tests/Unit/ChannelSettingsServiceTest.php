<?php

namespace Tests\Unit;

use App\Services\ChannelSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ChannelSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array(env('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Channel settings DB tests require MySQL (sqlite migrations incompatible).');
        }

        parent::setUp();
    }

    public function test_encrypts_and_reads_secret_line_token(): void
    {
        $service = app(ChannelSettingsService::class);
        $service->set('line', 'channel_access_token', 'test-token-abc', true);

        $this->assertTrue($service->hasDbValue('line', 'channel_access_token'));
        $this->assertSame('test-token-abc', $service->getString('line', 'channel_access_token'));
        $this->assertTrue($service->isLineConfigured());

        $row = \DB::table('tb_notification_channel_config')
            ->where('channel', 'line')
            ->where('config_key', 'channel_access_token')
            ->first();

        $this->assertNotSame('test-token-abc', $row->config_value);
        $this->assertSame('test-token-abc', Crypt::decryptString($row->config_value));
    }

    public function test_falls_back_to_env_when_not_in_database(): void
    {
        config(['line.channel_access_token' => 'env-token']);
        $service = app(ChannelSettingsService::class);

        $this->assertFalse($service->hasDbValue('line', 'channel_access_token'));
        $this->assertSame('env-token', $service->getString('line', 'channel_access_token'));
    }

    public function test_import_from_env_writes_keys(): void
    {
        config([
            'line.channel_secret' => 'secret-from-config',
            'line.channel_access_token' => 'token-from-config',
        ]);

        $service = app(ChannelSettingsService::class);
        $count = $service->importFromEnv('line');

        $this->assertGreaterThan(0, $count);
        $this->assertSame('token-from-config', $service->getString('line', 'channel_access_token'));
    }
}
