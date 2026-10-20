<?php

declare(strict_types=1);

namespace App\Enums;

enum TransferShipmentStatus: string
{
    case Draft = 'draft';
    case Departed = 'departed';
    case Arrived = 'arrived';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'ร่าง / รอออก',
            self::Departed => 'ออกจากศูนย์พักแล้ว',
            self::Arrived => 'ถึงปลายทางแล้ว',
            self::Completed => 'รับมอบแล้ว',
            self::Cancelled => 'ยกเลิก',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function canChangeDestination(): bool
    {
        return in_array($this, [self::Draft, self::Departed], true);
    }
}
