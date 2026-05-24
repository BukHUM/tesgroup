<?php

namespace Tests\Unit;

use App\Support\TransactionRefNo;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TransactionRefNoTest extends TestCase
{
    public function test_builds_five_digit_daily_sequence(): void
    {
        $date = Carbon::parse('2026-05-24');

        $this->assertSame('TN-26052400001', TransactionRefNo::build($date, 1));
        $this->assertSame('TN-26052410000', TransactionRefNo::build($date, 10000));
        $this->assertSame('TN-26052499999', TransactionRefNo::build($date, 99999));
    }

    public function test_recognizes_standard_format(): void
    {
        $this->assertTrue(TransactionRefNo::isStandardFormat('TN-26052400001'));
        $this->assertFalse(TransactionRefNo::isStandardFormat('1494/674686'));
        $this->assertFalse(TransactionRefNo::isStandardFormat('TN-75888503'));
    }

    public function test_display_prefers_ref_no(): void
    {
        $this->assertSame('1494/674686', TransactionRefNo::display('1494/674686', 99));
        $this->assertSame('TN-26052400001', TransactionRefNo::display('TN-26052400001', 99));
        $this->assertSame('TN-00000099', TransactionRefNo::display(null, 99));
    }

    public function test_parse_sequence_from_standard_ref(): void
    {
        $this->assertSame(42, TransactionRefNo::parseSequence('TN-26052400042'));
        $this->assertNull(TransactionRefNo::parseSequence('legacy'));
    }
}
