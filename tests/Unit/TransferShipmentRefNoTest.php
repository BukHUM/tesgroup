<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\TransferShipmentRefNo;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

final class TransferShipmentRefNoTest extends TestCase
{
    public function test_builds_daily_reference_matching_transaction_shape(): void
    {
        $date = Carbon::create(2026, 10, 20);

        $this->assertSame('TS-2610200001', TransferShipmentRefNo::build($date, 1));
        $this->assertSame('TS-261020', TransferShipmentRefNo::datePrefix($date));
    }

    public function test_parses_only_standard_reference(): void
    {
        $this->assertTrue(TransferShipmentRefNo::isStandardFormat('TS-2610200123'));
        $this->assertSame(123, TransferShipmentRefNo::parseSequence('TS-2610200123'));
        $this->assertFalse(TransferShipmentRefNo::isStandardFormat('2/69'));
        $this->assertNull(TransferShipmentRefNo::parseSequence('2/69'));
    }
}
