<?php

namespace App\Support;

final class CollectionCancelReason
{
    public const CUSTOMER_ABSENT = 'customer_absent';

    public const CANNOT_COLLECT = 'cannot_collect';

    public const OTHER = 'other';

    /** @var array<string, string> */
    public const OPTIONS = [
        self::CUSTOMER_ABSENT => 'ลูกค้าไม่อยู่',
        self::CANNOT_COLLECT => 'ทำรายการไม่ได้',
        self::OTHER => 'อื่น ๆ',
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

    public static function noteRequired(string $code): bool
    {
        return $code === self::OTHER;
    }

    /**
     * @return list<array{code: string, label: string, note_required: bool}>
     */
    public static function apiOptions(): array
    {
        $out = [];
        foreach (self::OPTIONS as $code => $label) {
            $out[] = [
                'code' => $code,
                'label' => $label,
                'note_required' => self::noteRequired($code),
            ];
        }

        return $out;
    }
}
