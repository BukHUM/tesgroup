<?php

namespace App\Support;

final class TransactionCollectionMode
{
    /** Virtual tank QR for bag-only / no-QR weigh rows. */
    public const BAG_VIRTUAL_QRCODE = '01-0000000';

    public const BAG_DISPLAY_LABEL = 'ถุงติดเชื้อ';

    public static function isBagOnly(?string $tankcar): bool
    {
        return strtoupper(trim((string) $tankcar)) === 'N';
    }

    /** ป้ายสถานะการขนย้ายถังบนเว็บ (tankcar N/Y/X) */
    public static function webTankcarLabel(?string $tankcar): string
    {
        return match (strtoupper(trim((string) $tankcar))) {
            'N' => 'ขยะโยน',
            'Y' => 'ต้องนำถังขึ้นรถ',
            'X' => 'นำถังขึ้นรถ (บางถัง)',
            default => 'ไม่ระบุ',
        };
    }

    /**
     * งานที่ต้องนำถังขึ้นรถทั้งคัน (tankcar = Y) — บังคับสแกนถังตอนเช็คอิน
     * ขยะโยน (N) และขนย้ายบางส่วน (X) ไม่บังคับ
     */
    public static function requiresDepartureTankScan(?string $tankcar): bool
    {
        return strtoupper(trim((string) $tankcar)) === 'Y';
    }

    public static function isBagDetailQrcode(?string $qrcode): bool
    {
        $qrcode = trim((string) $qrcode);

        return $qrcode === self::BAG_VIRTUAL_QRCODE
            || $qrcode === self::BAG_DISPLAY_LABEL
            || str_starts_with($qrcode, 'ถุงติดเชื้อ');
    }

    public static function bagRoundLabel(int $bagCount): string
    {
        return self::BAG_DISPLAY_LABEL.' x'.max(1, $bagCount);
    }

    /** จำนวนถุงจากป้ายรายการ เช่น "ถุงติดเชื้อ x3" */
    public static function bagCountFromLabel(?string $label): int
    {
        $label = trim((string) $label);
        if ($label === '') {
            return 0;
        }
        if (preg_match('/x\s*(\d+)\s*$/u', $label, $m) === 1) {
            return max(1, (int) $m[1]);
        }
        if (self::isBagDetailQrcode($label)) {
            return 1;
        }

        return 0;
    }
}
