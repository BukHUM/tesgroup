<?php

namespace App\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Transaction reference number: TN-yymmddxxxx (4-digit daily sequence).
 * รองรับรูปแบบเก่า TN-yymmddxxxxx (5 หลัก) สำหรับรายการที่มีอยู่แล้ว
 */
final class TransactionRefNo
{
    public const PREFIX = 'TN-';

    public const DATE_DIGITS = 6;

    public const SEQ_DIGITS = 4;

    public const MAX_SEQ = 9999;

    /** @deprecated รูปแบบเก่า — ใช้ตรวจ legacy ref_no เท่านั้น */
    public const LEGACY_SEQ_DIGITS = 5;

    /** @var string TN- + 6 date + 4 sequence digits */
    public const PATTERN = '/^TN-\d{10}$/';

    /** @var string TN- + 6 date + 5 sequence digits (legacy) */
    public const LEGACY_PATTERN = '/^TN-\d{11}$/';

    public static function build(CarbonInterface $docDate, int $sequence): string
    {
        if ($sequence < 1 || $sequence > self::MAX_SEQ) {
            throw new InvalidArgumentException(
                'Transaction ref sequence must be between 1 and '.self::MAX_SEQ." (got {$sequence})"
            );
        }

        return self::PREFIX
            .$docDate->format('ymd')
            .str_pad((string) $sequence, self::SEQ_DIGITS, '0', STR_PAD_LEFT);
    }

    public static function datePrefix(CarbonInterface $docDate): string
    {
        return self::PREFIX.$docDate->format('ymd');
    }

    public static function isStandardFormat(?string $refNo): bool
    {
        if ($refNo === null || trim($refNo) === '') {
            return false;
        }

        $trimmed = trim($refNo);

        return preg_match(self::PATTERN, $trimmed) === 1
            || preg_match(self::LEGACY_PATTERN, $trimmed) === 1;
    }

    public static function isLegacyFormat(?string $refNo): bool
    {
        if ($refNo === null || trim($refNo) === '') {
            return false;
        }

        return preg_match(self::LEGACY_PATTERN, trim($refNo)) === 1;
    }

    /**
     * Parse sequence from standard ref_no or return null.
     */
    public static function parseSequence(?string $refNo): ?int
    {
        if (! self::isStandardFormat($refNo)) {
            return null;
        }

        $trimmed = trim($refNo);
        $seqDigits = self::isLegacyFormat($trimmed) ? self::LEGACY_SEQ_DIGITS : self::SEQ_DIGITS;

        return (int) substr($trimmed, -$seqDigits);
    }

    public static function display(?string $refNo, int|string|null $id = null): string
    {
        $refNo = $refNo !== null ? trim($refNo) : '';
        if ($refNo !== '') {
            return $refNo;
        }

        if ($id !== null && (string) $id !== '') {
            return self::PREFIX.str_pad((string) $id, 8, '0', STR_PAD_LEFT);
        }

        return '—';
    }
}
