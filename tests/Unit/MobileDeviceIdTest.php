<?php

namespace Tests\Unit;

use App\Support\MobileDeviceId;
use PHPUnit\Framework\TestCase;

class MobileDeviceIdTest extends TestCase
{
    public function test_normalize_uppercases_and_trims(): void
    {
        $this->assertSame('ABC123', MobileDeviceId::normalize(' abc123 '));
        $this->assertNull(MobileDeviceId::normalize(''));
    }

    public function test_mask_hides_middle(): void
    {
        $this->assertSame('35***********45', MobileDeviceId::mask('353456789012345'));
        $this->assertNull(MobileDeviceId::mask(null));
    }
}
