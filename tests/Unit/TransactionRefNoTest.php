<?php

namespace Tests\Unit;

use App\Support\TransactionRefNo;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TransactionRefNoTest extends TestCase
{
    public function test_builds_four_digit_daily_sequence(): void
    {
        $date = Carbon::parse('2026-06-14');

        $this->assertSame('TN-2606140001', TransactionRefNo::build($date, 1));
        $this->assertSame('TN-2606140002', TransactionRefNo::build($date, 2));
        $this->assertSame('TN-2606141000', TransactionRefNo::build($date, 1000));
        $this->assertSame('TN-2606149999', TransactionRefNo::build($date, 9999));
    }

    public function test_recognizes_standard_and_legacy_format(): void
    {
        $this->assertTrue(TransactionRefNo::isStandardFormat('TN-2606140002'));
        $this->assertTrue(TransactionRefNo::isStandardFormat('TN-26061400002'));
        $this->assertTrue(TransactionRefNo::isLegacyFormat('TN-26061400002'));
        $this->assertFalse(TransactionRefNo::isLegacyFormat('TN-2606140002'));
        $this->assertFalse(TransactionRefNo::isStandardFormat('1494/674686'));
        $this->assertFalse(TransactionRefNo::isStandardFormat('TN-75888503'));
    }

    public function test_display_prefers_ref_no(): void
    {
        $this->assertSame('1494/674686', TransactionRefNo::display('1494/674686', 99));
        $this->assertSame('TN-2606140002', TransactionRefNo::display('TN-2606140002', 99));
        $this->assertSame('TN-00000099', TransactionRefNo::display(null, 99));
    }

    public function test_parse_sequence_from_current_and_legacy_ref(): void
    {
        $this->assertSame(42, TransactionRefNo::parseSequence('TN-2605240042'));
        $this->assertSame(42, TransactionRefNo::parseSequence('TN-26052400042'));
        $this->assertNull(TransactionRefNo::parseSequence('legacy'));
    }
}
