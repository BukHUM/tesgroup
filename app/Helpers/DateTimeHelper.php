<?php

namespace App\Helpers;

use Carbon\Carbon;

class DateTimeHelper
{
    /**
     * Thai month names (short)
     */
    private static $thaiMonths = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];

    /**
     * Format Unix timestamp for admin UI (file mtime, etc.) in app timezone.
     * Carbon 3 defaults createFromTimestamp to UTC without an explicit timezone.
     */
    public static function formatUnixTimestamp(int $timestamp, string $format = 'd/m/Y H:i'): string
    {
        if ($timestamp <= 0) {
            return '-';
        }

        return Carbon::createFromTimestamp($timestamp, config('app.timezone', 'Asia/Bangkok'))->format($format);
    }

    /**
     * Format datetime with timezone (Thai format)
     */
    public static function format($datetime, $format = 'd/m/Y H:i')
    {
        if (!$datetime) {
            return '-';
        }

        if (is_string($datetime)) {
            $datetime = Carbon::parse($datetime);
        }

        $datetime = $datetime->setTimezone(config('app.timezone'));
        
        // Convert to Thai Buddhist Era
        $thaiYear = $datetime->year + 543;
        $day = $datetime->day;
        $month = self::$thaiMonths[$datetime->month];
        
        return "{$day} {$month} {$thaiYear} {$datetime->format('H:i')}";
    }

    /**
     * Format date with timezone (Thai format)
     */
    public static function formatDate($datetime, $format = 'd/m/Y')
    {
        if (!$datetime) {
            return '-';
        }

        if (is_string($datetime)) {
            $datetime = Carbon::parse($datetime);
        }

        $datetime = $datetime->setTimezone(config('app.timezone'));
        
        // Convert to Thai Buddhist Era
        $thaiYear = $datetime->year + 543;
        $day = $datetime->day;
        $month = self::$thaiMonths[$datetime->month];
        
        return "{$day} {$month} {$thaiYear}";
    }

    /**
     * Format time with timezone (24-hour format)
     */
    public static function formatTime($datetime, $format = 'H:i')
    {
        if (!$datetime) {
            return '-';
        }

        if (is_string($datetime)) {
            $datetime = Carbon::parse($datetime);
        }

        return $datetime->setTimezone(config('app.timezone'))->format('H:i');
    }

    /**
     * Get current datetime with timezone (Thai format)
     */
    public static function now($format = 'd/m/Y H:i')
    {
        $datetime = Carbon::now(config('app.timezone'));
        return self::format($datetime);
    }

    /**
     * Get current date with timezone (Thai format)
     */
    public static function today($format = 'd/m/Y')
    {
        $datetime = Carbon::today(config('app.timezone'));
        return self::formatDate($datetime);
    }

    /**
     * Format datetime for display in tables (compact)
     */
    public static function formatCompact($datetime)
    {
        if (!$datetime) {
            return '-';
        }

        if (is_string($datetime)) {
            $datetime = Carbon::parse($datetime);
        }

        $datetime = $datetime->setTimezone(config('app.timezone'));
        
        // Convert to Thai Buddhist Era
        $thaiYear = $datetime->year + 543;
        $day = $datetime->day;
        $month = self::$thaiMonths[$datetime->month];
        
        return "{$day} {$month} {$thaiYear} {$datetime->format('H:i')}";
    }

    /**
     * Format date for display in tables (compact)
     */
    public static function formatDateCompact($datetime)
    {
        if (!$datetime) {
            return '-';
        }

        if (is_string($datetime)) {
            $datetime = Carbon::parse($datetime);
        }

        $datetime = $datetime->setTimezone(config('app.timezone'));
        
        // Convert to Thai Buddhist Era
        $thaiYear = $datetime->year + 543;
        $day = $datetime->day;
        $month = self::$thaiMonths[$datetime->month];
        
        return "{$day} {$month} {$thaiYear}";
    }
}
