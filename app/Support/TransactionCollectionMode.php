<?php

namespace App\Support;

final class TransactionCollectionMode
{
    /** Virtual tank QR for bag-only / no-QR weigh rows. */
    public const BAG_VIRTUAL_QRCODE = '01-0000000';

    public const BAG_DISPLAY_LABEL = 'ถุงติดเชื้อ';

    /** ป้ายแสดงบนแอปหน้าชั่งถุง (ขยะโยน) */
    public const BAG_UI_LABEL = 'ขยะโยน';

    /** คอลัมน์รหัสในตารางสรุป — ถุงไม่มี QR จึงแสดงค่านี้ */
    public const BAG_CODE_DISPLAY = '000';

    public static function isBagOnly(?string $tankcar): bool
    {
        return strtoupper(trim((string) $tankcar)) === 'N';
    }

    /** ตัวเลือกสถานะการขนย้ายถังแบบมีเลขข้อ (ใช้ทั้งฟอร์มโรงพยาบาลและฟอร์มรายการเก็บขน) */
    public static function tankcarOptions(): array
    {
        return [
            'N' => '1. ขยะโยน',
            'Y' => '2. ต้องนำถังขึ้นรถ',
            'X' => '3. นำถังขึ้นรถ-บางถัง',
        ];
    }

    /** ค่า tankcar ที่ใช้ได้ (N/Y/X) — ค่าว่างหรือไม่ถูกต้องให้ใช้ค่าเริ่มต้น (ปกติคือขยะโยน) */
    public static function normalizeTankcar(?string $tankcar, string $default = 'N'): string
    {
        $value = strtoupper(trim((string) $tankcar));

        return array_key_exists($value, self::tankcarOptions()) ? $value : $default;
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

    /** ป้ายสั้นในคอลัมน์รหัสรายการบนหน้ารายการขนส่ง */
    public static function indexListTankcarLabel(?string $tankcar): string
    {
        return match (strtoupper(trim((string) $tankcar))) {
            'N' => 'ขยะโยน',
            'Y' => 'นำถังขึ้นรถ',
            'X' => 'นำถังขึ้นรถบางถัง',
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
            || $qrcode === self::BAG_UI_LABEL
            || str_starts_with($qrcode, 'ถุงติดเชื้อ')
            || str_starts_with($qrcode, 'ขยะโยน');
    }

    public static function bagRoundLabel(int $bagCount): string
    {
        $n = max(1, $bagCount);
        if ($n === 1) {
            return self::BAG_UI_LABEL;
        }

        return self::BAG_UI_LABEL.' x'.$n;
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
