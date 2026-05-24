<?php

namespace App\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Transaction reference number: TN-yymmddxxxxx (5-digit daily sequence).
 */
final class TransactionRefNo
{
    public const PREFIX = 'TN-';

    public const DATE_DIGITS = 6;

    public const SEQ_DIGITS = 5;

    public const MAX_SEQ = 99999;

    /** @var string TN- + 6 date + 5 sequence digits */
    public const PATTERN = '/^TN-\d{11}$/';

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

        return preg_match(self::PATTERN, trim($refNo)) === 1;
    }

    /**
     * Parse sequence from standard ref_no or return null.
     */
    public static function parseSequence(?string $refNo): ?int
    {
        if (! self::isStandardFormat($refNo)) {
            return null;
        }

        return (int) substr(trim($refNo), -self::SEQ_DIGITS);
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
