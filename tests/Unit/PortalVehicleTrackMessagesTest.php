<?php

namespace Tests\Unit;

use App\Support\PortalVehicleTrackMessages;
use PHPUnit\Framework\TestCase;

class PortalVehicleTrackMessagesTest extends TestCase
{
    public function test_serving_other_customer_message(): void
    {
        $m = PortalVehicleTrackMessages::servingOtherCustomer(true, 'โรงพยาบาล A');

        $this->assertSame('พนักงานกำลังปฏิบัติงาน', $m['headline']);
        $this->assertStringContainsString('ท่านจะได้รับการแจ้งเตือนเมื่อพนักงานเดินทางไปหาท่าน', $m['detail']);
        $this->assertStringContainsString('โรงพยาบาล A', $m['detail']);
        $this->assertStringContainsString('LINE', $m['subline']);
    }

    public function test_pending_mentions_line_on_departure(): void
    {
        $m = PortalVehicleTrackMessages::pending('09:00');

        $this->assertStringContainsString('09:00', $m['detail']);
        $this->assertStringContainsString('LINE', $m['subline']);
    }
}
