<?php

namespace App\Services;

class UserQrCodeGenerator
{
    public const PREFIX = 'EMP-';

    /**
     * รูปแบบ EMP-{รหัสพนักงาน} — ตัวอักษรทั้งหมดเป็นตัวใหญ่ (เช่น EMP-EPM025)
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

        $qrcode = self::PREFIX.$normalized;
        if (strlen($qrcode) > 50) {
            throw new \InvalidArgumentException('รหัส QR ยาวเกิน 50 ตัวอักษร — กรุณาย่อรหัสพนักงาน');
        }

        return $qrcode;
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
