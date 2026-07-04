<?php

namespace Tests\Unit;

use App\Services\ApplicationLogRetentionService;
use App\Services\AppSettingService;
use App\Services\Mobile\MobileAppLoggingService;
use Mockery;
use Tests\TestCase;

class MobileAppLoggingServiceTest extends TestCase
{
    public function test_client_logging_enabled_reads_setting(): void
    {
        $settings = Mockery::mock(AppSettingService::class);
        $settings->shouldReceive('get')
            ->with('mobile_client_logging_enabled', '1')
            ->andReturn('0');

        $retention = Mockery::mock(ApplicationLogRetentionService::class);

        $service = new MobileAppLoggingService($settings, $retention);

        $this->assertFalse($service->clientLoggingEnabled());
    }

    public function test_retention_days_uses_application_log_retention(): void
    {
        $settings = Mockery::mock(AppSettingService::class);
        $retention = Mockery::mock(ApplicationLogRetentionService::class);
        $retention->shouldReceive('currentDays')->once()->andReturn(14);

        $service = new MobileAppLoggingService($settings, $retention);

        $this->assertSame(14, $service->retentionDays());
    }

    public function test_apply_monolog_retention_sets_config(): void
    {
        $settings = Mockery::mock(AppSettingService::class);
        $retention = Mockery::mock(ApplicationLogRetentionService::class);
        $retention->shouldReceive('currentDays')->once()->andReturn(7);

        $service = new MobileAppLoggingService($settings, $retention);
        $service->applyMonologRetention();

        $this->assertSame(7, config('logging.channels.mobile_app.days'));
    }
}
