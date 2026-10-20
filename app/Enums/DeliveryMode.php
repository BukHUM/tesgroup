<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryMode: string
{
    case Direct = 'direct';
    case ViaTransfer = 'via_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'ส่งตรงโรงกำจัด',
            self::ViaTransfer => 'พักที่ศูนย์ขนถ่าย',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
