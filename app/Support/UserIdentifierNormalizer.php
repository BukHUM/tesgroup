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
}
