<?php

namespace App\Helpers;

use App\Support\ThaiDate;
use Carbon\Carbon;

/**
 * Legacy Blade directives (@datetime, @date, …) delegate to ThaiDate.
 * Prefer App\Support\ThaiDate (or @thaidate) in new code.
 */
class DateTimeHelper
{
    /**
     * Format Unix timestamp for admin UI (file mtime, etc.) in app timezone.
     */
    public static function formatUnixTimestamp(int $timestamp, string $format = 'd/m/Y H:i'): string
    {
        if ($timestamp <= 0) {
            return ThaiDate::EMPTY;
        }

        return Carbon::createFromTimestamp($timestamp, config('app.timezone', 'Asia/Bangkok'))->format($format);
    }

    public static function format($datetime, $format = 'd/m/Y H:i')
    {
        return ThaiDate::shortDateTime($datetime);
    }

    public static function formatDate($datetime, $format = 'd/m/Y')
    {
        return ThaiDate::short($datetime);
    }

    public static function formatTime($datetime, $format = 'H:i')
    {
        return ThaiDate::time($datetime);
    }

    public static function now($format = 'd/m/Y H:i')
    {
        return ThaiDate::shortDateTime(now());
    }

    public static function today($format = 'd/m/Y')
    {
        return ThaiDate::short(now());
    }

    public static function formatCompact($datetime, $format = 'd/m/Y H:i')
    {
        return self::format($datetime, $format);
    }

    public static function formatDateCompact($datetime, $format = 'd/m/Y')
    {
        return self::formatDate($datetime, $format);
    }
}
