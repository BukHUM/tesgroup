<?php

namespace App\Support;

final class LineUserDisplay
{
    public static function isPublicUserId(string $lineUserId): bool
    {
        return (bool) preg_match('/^U[a-f0-9]{32}$/i', trim($lineUserId));
    }

    /**
     * แสดงเฉพาะ LINE ID แบบ U... หรือชื่อที่คนอ่านเข้าใจ — ไม่โชว์ OAuth sub ยาว ๆ
     */
    public static function label(?string $lineUserId, ?string $displayName = null): ?string
    {
        $lineUserId = trim((string) $lineUserId);
        $displayName = trim((string) ($displayName ?? ''));

        if (self::isPublicUserId($lineUserId)) {
            if ($displayName !== '' && strcasecmp($displayName, $lineUserId) !== 0) {
                return $displayName.' ('.$lineUserId.')';
            }

            return $lineUserId;
        }

        if ($displayName !== '') {
            return $displayName;
        }

        return null;
    }
}
