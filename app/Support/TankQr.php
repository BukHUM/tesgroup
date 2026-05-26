<?php

namespace App\Support;

use App\Models\TankQrcode;

final class TankQr
{
    public const LEGACY_PREFIX = 'QR-';

    public static function fromTankCode(string $tankCode): string
    {
        return trim($tankCode);
    }

    /**
     * ค้นหาถังจากข้อความที่สแกนได้ (รองรับสติกเกอร์เก่า QR-BIN-... ช่วงเปลี่ยนระบบ)
     */
    public static function findTankByScan(?string $scan): ?TankQrcode
    {
        $scan = trim((string) $scan);
        if ($scan === '') {
            return null;
        }

        $tank = TankQrcode::query()->where('qrcode', $scan)->first();
        if ($tank) {
            return $tank;
        }

        $tank = TankQrcode::query()->where('tank_code', $scan)->first();
        if ($tank) {
            return $tank;
        }

        if (str_starts_with($scan, self::LEGACY_PREFIX)) {
            $legacyCode = substr($scan, strlen(self::LEGACY_PREFIX));

            return TankQrcode::query()
                ->where('tank_code', $legacyCode)
                ->orWhere('qrcode', $legacyCode)
                ->first();
        }

        return null;
    }
}
