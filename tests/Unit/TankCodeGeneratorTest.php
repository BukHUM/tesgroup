<?php

namespace Tests\Unit;

use App\Services\TankCodeGenerator;
use Carbon\Carbon;
use Tests\TestCase;

class TankCodeGeneratorTest extends TestCase
{
    public function test_format_from_sequence_uses_bin_prefix_and_date(): void
    {
        $code = TankCodeGenerator::formatFromSequence(
            Carbon::create(2026, 5, 26, 10, 0, 0),
            1
        );

        $this->assertSame('BIN-2605260001', $code);
    }

    public function test_next_sequence_from_last_increments(): void
    {
        $prefix = 'BIN-260526';
        $this->assertSame(1, TankCodeGenerator::nextSequenceFromLast(null, $prefix));
        $this->assertSame(2, TankCodeGenerator::nextSequenceFromLast('BIN-2605260001', $prefix));
        $this->assertSame(42, TankCodeGenerator::nextSequenceFromLast('BIN-2605260041', $prefix));
    }
}
