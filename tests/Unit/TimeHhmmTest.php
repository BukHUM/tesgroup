<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\TimeHhmm;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class TimeHhmmTest extends TestCase
{
    #[DataProvider('normalizeProvider')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, TimeHhmm::normalize($input));
    }

    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function normalizeProvider(): array
    {
        return [
            'empty' => ['', ''],
            'hhmm digits' => ['0900', '09:00'],
            'hhmm afternoon' => ['1730', '17:30'],
            'already colon' => ['9:05', '09:05'],
            'invalid hour' => ['2460', null],
            'invalid minutes' => ['0960', null],
            'junk' => ['ab', null],
        ];
    }
}
