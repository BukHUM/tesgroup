<?php

namespace Tests\Unit;

use App\Support\VehicleMobileScanDisplay;
use Carbon\Carbon;
use Tests\TestCase;

class VehicleMobileScanDisplayTest extends TestCase
{
    public function test_resolve_prefers_latest_checkin_scan(): void
    {
        $row = (object) [
            'last_mobile_checkin_at' => '2026-07-07 14:25:00',
            'last_mobile_checkout_at' => '2026-07-06 08:00:00',
            'last_mobile_scan_status' => 'checkin',
            'last_mobile_latitude' => 13.7563000,
            'last_mobile_longitude' => 100.5018000,
            'last_mobile_location' => 'กรุงเทพฯ',
        ];

        $scan = VehicleMobileScanDisplay::resolve($row);

        $this->assertNotNull($scan);
        $this->assertSame('checkin', $scan['status']);
        $this->assertSame('เริ่มงาน (สแกนเข้า)', $scan['status_label']);
        $this->assertSame('กรุงเทพฯ', $scan['location_label']);
        $this->assertEqualsWithDelta(13.7563, $scan['latitude'], 0.0001);
    }

    public function test_resolve_uses_checkout_when_newer(): void
    {
        $row = (object) [
            'last_mobile_checkin_at' => '2026-07-07 08:00:00',
            'last_mobile_checkout_at' => '2026-07-07 18:00:00',
            'last_mobile_scan_status' => 'checkout',
            'last_mobile_latitude' => 13.7000000,
            'last_mobile_longitude' => 100.4000000,
            'last_mobile_location' => '',
        ];

        $scan = VehicleMobileScanDisplay::resolve($row);

        $this->assertNotNull($scan);
        $this->assertSame('checkout', $scan['status']);
        $this->assertSame('ปิดงาน (สแกนออก)', $scan['status_label']);
        $this->assertStringContainsString('13.70000', $scan['location_label']);
    }

    public function test_resolve_returns_null_without_scan_timestamps(): void
    {
        $this->assertNull(VehicleMobileScanDisplay::resolve((object) []));
    }

    public function test_status_label_mapping(): void
    {
        $this->assertSame('เริ่มงาน (สแกนเข้า)', VehicleMobileScanDisplay::statusLabel('checkin'));
        $this->assertSame('ปิดงาน (สแกนออก)', VehicleMobileScanDisplay::statusLabel('checkout'));
    }
}
