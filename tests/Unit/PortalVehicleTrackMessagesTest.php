<?php

namespace Tests\Unit;

use App\Support\PortalVehicleTrackMessages;
use PHPUnit\Framework\TestCase;

class PortalVehicleTrackMessagesTest extends TestCase
{
    public function test_queued_mentions_line_when_has_job(): void
    {
        $m = PortalVehicleTrackMessages::queued('โรงพยาบาล A', true);

        $this->assertStringContainsString('ลูกค้ารายอื่น', $m['headline']);
        $this->assertStringContainsString('โรงพยาบาล A', $m['detail']);
        $this->assertStringContainsString('ถึงคิว', $m['subline']);
        $this->assertStringContainsString('LINE', $m['subline']);
    }

    public function test_pending_mentions_line_on_departure(): void
    {
        $m = PortalVehicleTrackMessages::pending('09:00');

        $this->assertStringContainsString('09:00', $m['detail']);
        $this->assertStringContainsString('LINE', $m['subline']);
    }
}
