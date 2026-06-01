<?php

namespace App\Support;

/**
 * ข้อความ LINE แนบ deep link พอร์ทัล (Phase 5.2) — ใช้ใน notification / cron ภายหลัง
 */
final class PortalLineMessages
{
    public static function portalLoginHint(): string
    {
        return "ดูภาพรวมงานเก็บขนทั้งหมดได้ที่\n".PortalUrl::login();
    }

    public static function tomorrowJobs(int $count, string $hospitalName): string
    {
        $line = "พรุ่งนี้มีงานเก็บขน {$count} รายการ — {$hospitalName}";
        $line .= "\n".PortalUrl::transactions('upcoming');

        return $line;
    }

    public static function contractExpiring(string $hospitalName, int $daysRemaining): string
    {
        $line = "สัญญา {$hospitalName} ใกล้หมดอายุ (เหลือ {$daysRemaining} วัน)";
        $line .= "\n".PortalUrl::dashboard();

        return $line;
    }

    public static function transactionDeepLink(string $refNo, int $transactionId): string
    {
        return "รายการ {$refNo}\n".PortalUrl::transaction($transactionId);
    }
}
