<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Factory visit workflow statuses (backed enum).
 * Legacy constant bag: App\Support\FactoryVisitStatus — prefer this enum in new code.
 */
enum FactoryVisitStatus: string
{
    case Arrived = 'arrived';
    case GrossWeighed = 'gross_weighed';
    case Unloaded = 'unloaded';
    case TareWeighed = 'tare_weighed';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Arrived => 'รับรถเข้า',
            self::GrossWeighed => 'ชั่งรถมีของแล้ว',
            self::Unloaded => 'ลงถังแล้ว',
            self::TareWeighed => 'ชั่งรถเปล่าแล้ว',
            self::PendingApproval => 'รออนุมัติ',
            self::Approved => 'อนุมัติแล้ว',
            self::Closed => 'ปิดรอบ',
        };
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [
            self::Arrived->value,
            self::GrossWeighed->value,
            self::Unloaded->value,
            self::TareWeighed->value,
            self::PendingApproval->value,
            self::Approved->value,
        ];
    }
}
