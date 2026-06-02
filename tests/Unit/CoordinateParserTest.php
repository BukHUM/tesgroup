<?php

namespace Tests\Unit;

use App\Support\CoordinateParser;
use PHPUnit\Framework\TestCase;

class CoordinateParserTest extends TestCase
{
    public function test_strips_trailing_comma_from_latitude(): void
    {
        $pair = CoordinateParser::parsePair('13.637123,', '100.523456');

        $this->assertNotNull($pair);
        $this->assertEqualsWithDelta(13.637123, $pair['lat'], 0.000001);
        $this->assertEqualsWithDelta(100.523456, $pair['lng'], 0.000001);
    }

    public function test_parses_combined_pair_in_latitude_field(): void
    {
        $pair = CoordinateParser::parsePair('12.9947862, 101.8961924', '');

        $this->assertNotNull($pair);
        $this->assertEqualsWithDelta(12.9947862, $pair['lat'], 0.000001);
        $this->assertEqualsWithDelta(101.8961924, $pair['lng'], 0.000001);
    }

    public function test_rejects_zero_pair(): void
    {
        $this->assertNull(CoordinateParser::parsePair('0', '0'));
    }
}
