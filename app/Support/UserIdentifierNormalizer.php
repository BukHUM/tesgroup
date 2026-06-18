<?php

namespace App\Support;

final class UserIdentifierNormalizer
{
    public static function uname(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }

    public static function userCode(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return strtoupper(trim($value));
    }

    /** รหัสสำหรับส่งออก/นำเข้า — ใช้ user_code ก่อน ไม่มีค่อยใช้ uname */
    public static function employeeKey(?string $userCode, ?string $uname): ?string
    {
        return self::userCode($userCode) ?? (self::uname($uname) !== '' ? self::uname($uname) : null);
    }
}
