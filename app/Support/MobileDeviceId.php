<?php

namespace App\Support;

final class MobileDeviceId
{
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return strtoupper($value);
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
