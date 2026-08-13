<?php

namespace App\Support;

final class CollectionCancelStatus
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const WITHDRAWN = 'withdrawn';

    /** @var list<string> */
    public const ALL = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
        self::WITHDRAWN,
    ];

    public static function label(string $status): string
    {
        return match ($status) {
            self::APPROVED => 'อนุมัติแล้ว',
            self::REJECTED => 'ปฏิเสธ',
            self::WITHDRAWN => 'ถอนคำขอ',
            default => 'รออนุมัติ',
        };
    }
}
