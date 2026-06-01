<?php

namespace Tests\Unit;

use App\Services\Portal\PortalVehicleTrackService;
use Carbon\Carbon;
use Tests\TestCase;

class PortalVehicleTrackServiceTest extends TestCase
{
    private PortalVehicleTrackService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PortalVehicleTrackService;
    }

    public function test_pending_when_not_departed(): void
    {
        $r = $this->service->resolve($this->row());

        $this->assertSame(PortalVehicleTrackService::STATE_PENDING, $r['state']);
        $this->assertFalse($r['can_poll']);
    }

    public function test_arrived_after_check_in(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subHour(),
            'checked_in_at' => now(),
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now(),
        ]));

        $this->assertSame(PortalVehicleTrackService::STATE_ARRIVED, $r['state']);
        $this->assertFalse($r['can_poll']);
    }

    public function test_stale_when_location_too_old(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subHour(),
            'track_token' => 'abc',
            'driver_last_lat' => 13.7,
            'driver_last_lng' => 100.5,
            'driver_location_at' => now()->subMinutes(30),
        ]));

        $this->assertSame(PortalVehicleTrackService::STATE_STALE, $r['state']);
        $this->assertFalse($r['can_poll']);
    }

    public function test_live_when_departing_with_fresh_gps(): void
    {
        $r = $this->service->resolve($this->row([
            'departure_started_at' => now()->subMinutes(10),
            'track_token' => 'abc',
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
