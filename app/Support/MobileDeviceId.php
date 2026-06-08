<?php

namespace App\Support;

final class MobileDeviceId
{
    /** Android serial / emulator / iOS vendor id — allow dots, dashes, colons. */
    public const VALIDATION_PATTERN = '/^[0-9A-Za-z.\-_+:\/]+$/';

    public const MIN_LENGTH = 4;

    public const MAX_LENGTH = 32;

    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return strtoupper($value);
    }

    public static function isValid(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        $len = strlen($value);

        return $len >= self::MIN_LENGTH
            && $len <= self::MAX_LENGTH
            && preg_match(self::VALIDATION_PATTERN, $value) === 1;
    }

    public static function mask(?string $value): ?string
    {
        $value = self::normalize($value);
        if ($value === null) {
            return null;
        }

        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($value, 0, 2).str_repeat('*', max(1, $len - 4)).substr($value, -2);
    }
}
