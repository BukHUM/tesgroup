<?php

declare(strict_types=1);

namespace App\Support;

/**
 * HH:MM (24h) — mirrors resources/js/time-hhmm-mask.js normalizeHhmm.
 */
final class TimeHhmm
{
    /**
     * @return string|null '' if empty, "HH:MM" if valid, null if invalid
     */
    public static function normalize(?string $value): ?string
    {
        $s = trim((string) $value);
        if ($s === '') {
            return '';
        }

        if (preg_match('/^(\d{1,2})\s*:\s*(\d{2})$/', $s, $m) === 1) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d', $h, $min);
            }

            return null;
        }

        if (preg_match('/^(\d{2})(\d{2})$/', $s, $m) === 1) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d', $h, $min);
            }

            return null;
        }

        return null;
    }
}
