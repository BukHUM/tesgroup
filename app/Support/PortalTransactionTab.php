<?php

namespace App\Support;

/**
 * แท็บรายการเก็บขนในพอร์ทัลลูกค้า
 */
final class PortalTransactionTab
{
    public const UPCOMING = 'upcoming';

    public const PENDING = 'pending';

    public const IN_PROGRESS = 'in_progress';

    public const OVERDUE = 'overdue';

    public const COMPLETED = 'completed';

    /** แสดงทุกสถานะในช่วงวันที่ (ใช้จากหน้าสถิติ — ไม่แสดงในแท็บ) */
    public const ALL = 'all';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::UPCOMING => 'ล่วงหน้า',
            self::PENDING => 'รอวันนี้',
            self::IN_PROGRESS => 'กำลังทำ',
            self::OVERDUE => 'ค้างเกินกำหนด',
            self::COMPLETED => 'เสร็จแล้ว',
        ];
    }

    public static function isValid(?string $tab): bool
    {
        return $tab === self::ALL
            || ($tab !== null && array_key_exists($tab, self::labels()));
    }

    public static function normalize(?string $tab): string
    {
        if ($tab === self::ALL) {
            return self::ALL;
        }

        return self::isValid($tab) ? (string) $tab : self::UPCOMING;
    }

    /**
     * จัดกลุ่มรายการสำหรับแท็บ (ไม่รวม completed ในแท็บอื่น)
     */
    public static function categoryForRow(object $row): string
    {
        if (PortalCustomerCompletion::isCompleted($row)) {
            return self::COMPLETED;
        }

        $today = now()->startOfDay();
        $docDate = $row->doc_date ? \Carbon\Carbon::parse($row->doc_date)->startOfDay() : null;

        if ($docDate && $docDate->gt($today)) {
            return self::UPCOMING;
        }

        if (TransactionListStatus::hasOperationalActivity($row)) {
            return self::IN_PROGRESS;
        }

        if ($docDate && $docDate->lt($today)) {
            return self::OVERDUE;
        }

        return self::PENDING;
    }
}
