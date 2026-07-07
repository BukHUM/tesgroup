<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileEquipmentQrResolver;
use Tests\TestCase;

class MobileEquipmentQrResolverTest extends TestCase
{
    public function test_lookup_not_found_has_block_message(): void
    {
        $lookup = app(MobileEquipmentQrResolver::class)->lookup('QR-DOES-NOT-EXIST-99999');

        $this->assertFalse($lookup['found']);
        $this->assertSame('ไม่พบรหัส QR ในระบบ', $lookup['block_message']);
    }
}
