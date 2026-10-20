<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleKind: string
{
    case Truck = 'truck';
    case Head10w = 'head_10w';
    case Trailer = 'trailer';
    case Truck6w = 'truck_6w';
    case Truck4w = 'truck_4w';

    public function label(): string
    {
        return match ($this) {
            self::Truck => 'รถทั่วไป',
            self::Head10w => 'หัว 10 ล้อ',
            self::Trailer => 'พ่วง',
            self::Truck6w => '6 ล้อ',
            self::Truck4w => '4 ล้อ',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function canReceiveTransferLoad(): bool
    {
        return in_array($this, [self::Head10w, self::Trailer, self::Truck, self::Truck6w, self::Truck4w], true);
    }
}
