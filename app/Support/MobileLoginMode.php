<?php

namespace App\Support;

final class MobileLoginMode
{
    public const IMEI = 'imei';

    public const USERNAME = 'username';

    public const BOTH = 'both';

    /** @return list<string> */
    public static function all(): array
    {
        return [self::IMEI, self::USERNAME, self::BOTH];
    }

    public static function normalize(?string $mode): string
    {
        $mode = strtolower(trim((string) $mode));

        return in_array($mode, self::all(), true) ? $mode : self::BOTH;
    }

    public static function allowsImei(string $mode): bool
    {
        $mode = self::normalize($mode);

        return $mode === self::IMEI || $mode === self::BOTH;
    }

    public static function allowsPassword(string $mode): bool
    {
        $mode = self::normalize($mode);

        return $mode === self::USERNAME || $mode === self::BOTH;
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::IMEI => 'IMEI / เครื่องเท่านั้น',
            self::USERNAME => 'ชื่อผู้ใช้ + รหัสผ่านเท่านั้น',
            self::BOTH => 'ทั้ง IMEI และชื่อผู้ใช้',
        ];
    }
}
