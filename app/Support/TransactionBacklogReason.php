<?php

namespace App\Support;

/**
 * เหตุผลมาตรฐานเมื่อจัดการงานค้าง — ดู docs/PLAN_BACKLOG_RESOLUTION.md
 */
final class TransactionBacklogReason
{
    /** @var array<string, string> */
    public const OPTIONS = [
        'customer_postpone' => 'ลูกค้าเลื่อนนัด',
        'customer_cancel' => 'ลูกค้ายกเลิก / ไม่ให้เก็บ',
        'route_combined' => 'รวมสายรถ',
        'vehicle_breakdown' => 'รถ/อุปกรณ์ขัดข้อง',
        'staff_shortage' => 'คนขับ/ทีมไม่พอ',
        'other' => 'อื่น ๆ',
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        return self::OPTIONS;
    }

    public static function isValid(string $code): bool
    {
        return array_key_exists($code, self::OPTIONS);
    }

    public static function label(string $code): string
    {
        return self::OPTIONS[$code] ?? $code;
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'cancel' => 'ยกเลิกรายการ',
            'merge_to_today' => 'รวมเก็บกับวันนี้',
            'merge_to_date' => 'รวมเก็บกับวันที่กำหนด',
            'reschedule' => 'เลื่อนวันเก็บขน',
            default => $action,
        };
    }
}
