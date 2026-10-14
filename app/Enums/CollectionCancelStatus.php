<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Collection cancel request statuses.
 * Legacy constant bag: App\Support\CollectionCancelStatus — prefer this enum in new code.
 */
enum CollectionCancelStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'อนุมัติแล้ว',
            self::Rejected => 'ปฏิเสธ',
            self::Withdrawn => 'ถอนคำขอ',
            self::Pending => 'รออนุมัติ',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
