<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureMobileMaintenanceMode;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class EnsureMobileMaintenanceModeTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_blocks_authenticated_api_when_maintenance_enabled(): void
    {
        $config = Mockery::mock(MobileRemoteConfigService::class);
        $config->shouldReceive('isMaintenanceMode')->once()->andReturn(true);
        $config->shouldReceive('maintenanceMessage')->once()->andReturn('ปิดชั่วคราว');
        $this->app->instance(MobileRemoteConfigService::class, $config);

        $request = Request::create('/api/mobiletransaction/hos', 'POST');
        $request->setUserResolver(fn () => (object) ['id' => 1]);

        $middleware = new EnsureMobileMaintenanceMode;
        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]));

        $this->assertSame(503, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('maintenance', $payload['code']);
        $this->assertSame('ปิดชั่วคราว', $payload['message']);
    }

    public function test_allows_mobile_config_during_maintenance(): void
    {
        $config = Mockery::mock(MobileRemoteConfigService::class);
        $config->shouldReceive('isMaintenanceMode')->once()->andReturn(true);
        $this->app->instance(MobileRemoteConfigService::class, $config);

        $request = Request::create('/api/mobile/config', 'GET');
        $request->setUserResolver(fn () => (object) ['id' => 1]);

        $middleware = new EnsureMobileMaintenanceMode;
        $passed = false;
        $middleware->handle($request, function () use (&$passed) {
            $passed = true;

            return response()->json(['ok' => true]);
        });

        $this->assertTrue($passed);
    }

    public function test_passes_through_when_maintenance_disabled(): void
    {
        $config = Mockery::mock(MobileRemoteConfigService::class);
        $config->shouldReceive('isMaintenanceMode')->once()->andReturn(false);
        $this->app->instance(MobileRemoteConfigService::class, $config);

        $request = Request::create('/api/mobiletransaction/hos', 'POST');
        $request->setUserResolver(fn () => (object) ['id' => 1]);

        $middleware = new EnsureMobileMaintenanceMode;
        $passed = false;
        $middleware->handle($request, function () use (&$passed) {
            $passed = true;

            return response()->json(['ok' => true]);
        });

        $this->assertTrue($passed);
    }
}
