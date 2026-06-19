<?php

namespace App\Services;

class UserQrCodeGenerator
{
    /**
     * รหัสบัตร QR = รหัสพนักงาน (ตัวพิมพ์ใหญ่ ไม่มี prefix)
     */
    public function fromEmployeeCode(string $userCode): string
    {
        $normalized = self::normalizeEmployeeCode($userCode);
        if ($normalized === '') {
            throw new \InvalidArgumentException('ต้องระบุรหัสพนักงานก่อนสร้าง QR');
        }

        if (! self::isValidEmployeeCode($normalized)) {
            throw new \InvalidArgumentException('รหัสพนักงานมีอักขระที่ไม่รองรับ (ใช้ a-z A-Z 0-9 . _ - เท่านั้น)');
        }

        if (strlen($normalized) > 50) {
            throw new \InvalidArgumentException('รหัส QR ยาวเกิน 50 ตัวอักษร — กรุณาย่อรหัสพนักงาน');
        }

        return $normalized;
    }

    public static function normalizeEmployeeCode(string $userCode): string
    {
        $trimmed = trim(preg_replace('/\s+/', '', $userCode) ?? '');

        return strtoupper($trimmed);
    }

    public static function isValidEmployeeCode(string $normalized): bool
    {
        return $normalized !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $normalized) === 1;
    }
}
