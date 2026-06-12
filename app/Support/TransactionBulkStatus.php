<?php

namespace App\Support;

/**
 * สถานะที่เลือกได้สำหรับ bulk update บนหน้ารายการขนส่งมูลฝอย
 *
 * @see docs/TRANSACTION_BULK_STATUS.md
 */
final class TransactionBulkStatus
{
    /** @var array<string, array{label: string, hint: string}> */
    public const OPTIONS = [
        'completed' => [
            'label' => 'เสร็จสิ้น (รับมอบที่ศูนย์กำจัด)',
            'hint' => 'ปิดงานที่ศูนย์กำจัด — เติมทุกขั้นตอนที่ขาดโดยอัตโนมัติ (ไม่ส่ง LINE)',
        ],
        'en_route_factory' => [
            'label' => 'กำลังส่งไปยังศูนย์กำจัด',
            'hint' => 'บันทึกเช็คเอาท์จาก รพ. — เติมขั้นตอนก่อนหน้าที่ขาดโดยอัตโนมัติ',
        ],
        'in_progress' => [
            'label' => 'กำลังดำเนินการ',
            'hint' => 'บันทึกถึงหน้างาน (เช็คอิน) — เติมขั้นตอนก่อนหน้าที่ขาดโดยอัตโนมัติ',
        ],
        'cancelled' => [
            'label' => 'ยกเลิก',
            'hint' => 'ตั้งรายการเป็นยกเลิก (inactive)',
        ],
    ];

    /** @return array<string, array{label: string, hint: string}> */
    public static function options(): array
    {
        return self::OPTIONS;
    }

    public static function isValid(string $key): bool
    {
        return array_key_exists($key, self::OPTIONS);
    }

    public static function label(string $key): string
    {
        return self::OPTIONS[$key]['label'] ?? $key;
    }

    /**
     * รายการที่เลือก bulk ได้ — ไม่รวม archive / ยกเลิก / เสร็จสิ้นแล้ว
     */
    public static function canSelectForBulk(object $row, bool $isArchived = false): bool
    {
        if ($isArchived) {
            return false;
        }

        if ((int) ($row->inactive ?? 0) === 1) {
            return false;
        }

        return ! TransactionListStatus::hasCompleted($row);
    }

    public static function skipReason(object $row, bool $isArchived = false): ?string
    {
        if ($isArchived) {
            return 'รายการถูก archive แล้ว';
        }

        if ((int) ($row->inactive ?? 0) === 1) {
            return 'รายการถูกยกเลิกแล้ว';
        }

        if (TransactionListStatus::hasCompleted($row)) {
            return 'รายการเสร็จสิ้นแล้ว';
        }

        return null;
    }
}
