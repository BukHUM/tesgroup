<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * The only place that formats dates for Thai users.
 *
 *   ThaiDate::short('2026-09-29')                 → 29 ก.ย. 2569
 *   ThaiDate::shortDateTime('2026-09-29 14:30')   → 29 ก.ย. 2569 14:30 น.
 *   ThaiDate::long('2026-09-29')                  → 29 กันยายน 2569
 *   ThaiDate::time('2026-09-29 14:30')            → 14:30 น.
 *
 * Dates are stored Gregorian; only the display uses the Buddhist year (+543).
 */
final class ThaiDate
{
    public const EMPTY = '—';

    private const BUDDHIST_YEAR_OFFSET = 543;

    private const SHORT_MONTHS = [
        1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.',
    ];

    private const LONG_MONTHS = [
        1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
    ];

    public static function short(DateTimeInterface|string|null $value): string
    {
        return self::render($value, fn (CarbonImmutable $d): string => self::date($d, self::SHORT_MONTHS));
    }

    public static function long(DateTimeInterface|string|null $value): string
    {
        return self::render($value, fn (CarbonImmutable $d): string => self::date($d, self::LONG_MONTHS));
    }

    public static function shortDateTime(DateTimeInterface|string|null $value): string
    {
        return self::render($value, fn (CarbonImmutable $d): string => self::date($d, self::SHORT_MONTHS).' '.self::clock($d));
    }

    public static function time(DateTimeInterface|string|null $value): string
    {
        return self::render($value, fn (CarbonImmutable $d): string => self::clock($d));
    }

    /** @param callable(CarbonImmutable): string $format */
    private static function render(DateTimeInterface|string|null $value, callable $format): string
    {
        if ($value === null || $value === '') {
            return self::EMPTY;
        }

        $timezone = (string) config('app.timezone', 'Asia/Bangkok');

        $date = $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)->setTimezone($timezone)
            : CarbonImmutable::parse($value, $timezone);

        return $format($date);
    }

    /** @param array<int, string> $months */
    private static function date(CarbonImmutable $date, array $months): string
    {
        return $date->day.' '.$months[$date->month].' '.($date->year + self::BUDDHIST_YEAR_OFFSET);
    }

    private static function clock(CarbonImmutable $date): string
    {
        return $date->format('H:i').' น.';
    }
}
