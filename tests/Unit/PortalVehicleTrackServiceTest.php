<?php

namespace Tests\Unit;

use App\Services\ChannelSettingsService;
use App\Services\Portal\PortalVehicleTrackService;
use Carbon\Carbon;
use Tests\TestCase;

class PortalVehicleTrackServiceTest extends TestCase
{
    private PortalVehicleTrackService $service;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'line.web_test.driver_lat' => 13.75,
            'line.web_test.driver_lng' => 100.51,
        ]);
        $this->mock(ChannelSettingsService::class, function ($mock): void {
            $mock->shouldReceive('get')->andReturn(null);
        });
        $this->service = new PortalVehicleTrackService;
    }

    public function test_pending_before_departure_can_show_test_on_map(): void
    {
        $r = $this->service->resolve($this->row());

        $this->assertSame(PortalVehicleTrackService::STATE_PENDING, $r['state']);
        $this->assertTrue($r['can_open_map']);
        $this->assertTrue($r['can_poll']);
    }

    public function test_resolve_map_position_uses_test_before_check_in(): void
    {
        $pos = $this->service->resolveMapPosition($this->row());

        $this->assertSame(PortalVehicleTrackService::POSITION_TEST, $pos['source']);
        $this->assertSame(13.75, $pos['lat']);
        $this->assertSame(100.51, $pos['lng']);
    }

    public function test_resolve_map_position_prefers_mobile_before_check_in(): void
    {
        $pos = $this->service->resolveMapPosition($this->row([
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now(),
        ]));

        $this->assertSame(PortalVehicleTrackService::POSITION_MOBILE, $pos['source']);
        $this->assertSame(13.7, $pos['lat']);
    }

    public function test_resolve_map_position_after_check_in_ignores_test(): void
    {
        $pos = $this->service->resolveMapPosition($this->row([
            'departure_started_at' => now()->subHour(),
            'checked_in_at' => now(),
        ]));

        $this->assertSame(PortalVehicleTrackService::POSITION_NONE, $pos['source']);
    }

    public function test_resolve_map_position_after_check_in_uses_mobile(): void
    {
        $pos = $this->service->resolveMapPosition($this->row([
            'departure_started_at' => now()->subHour(),
            'checked_in_at' => now(),
            'driver_last_lat' => 13.72,
            'driver_last_lng' => 100.52,
            'driver_location_at' => now(),
        ]));

        $this->assertSame(PortalVehicleTrackService::POSITION_MOBILE, $pos['source']);
        $this->assertSame(13.72, $pos['lat']);
    }

    public function test_stale_gps_still_live_with_test_fallback(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subHour(),
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now()->subMinutes(30),
        ]));

        $this->assertSame(PortalVehicleTrackService::STATE_LIVE, $r['state']);
        $pos = $this->service->resolveMapPosition($this->row([
            'departure_started_at' => now()->subHour(),
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now()->subMinutes(30),
        ]));
        $this->assertSame(PortalVehicleTrackService::POSITION_MOBILE, $pos['source']);
    }

    public function test_arrived_after_check_in_without_mobile(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subHour(),
            'checked_in_at' => now(),
        ]));

        $this->assertSame(PortalVehicleTrackService::STATE_ARRIVED, $r['state']);
        $this->assertFalse($r['can_open_map']);
        $this->assertTrue($r['can_poll']);
    }

    public function test_is_en_route_false_before_departure(): void
    {
        $this->assertFalse($this->service->isEnRouteToHospital(1, $this->row(['hospital_id' => 1])));
    }

    public function test_is_en_route_true_when_departed_to_hospital(): void
    {
        $this->assertTrue($this->service->isEnRouteToHospital(5, $this->row([
            'hospital_id' => 5,
            'departure_started_at' => now()->subMinutes(10),
        ])));
    }

    public function test_is_en_route_false_when_departed_elsewhere(): void
    {
        $this->assertFalse($this->service->isEnRouteToHospital(5, $this->row([
            'hospital_id' => 3,
            'next_hospital_id' => 9,
            'departure_started_at' => now()->subMinutes(10),
        ])));
    }

    public function test_live_when_departing_with_fresh_gps(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subMinutes(10),
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now()->subMinutes(2),
        ]));

        $this->assertSame(PortalVehicleTrackService::STATE_LIVE, $r['state']);
        $this->assertTrue($r['can_poll']);
        $this->assertTrue($r['can_open_map']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function row(array $overrides = []): object
    {
        return (object) array_merge([
            'inactive' => 0,
            'doc_date' => Carbon::today(),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'completed_at' => null,
            'line_near_arrival_sent_at' => null,
            'driver_last_lat' => null,
            'driver_last_lng' => null,
            'driver_location_at' => null,
            'track_token' => null,
            'track_expires_at' => null,
        ], $overrides);
    }
}
