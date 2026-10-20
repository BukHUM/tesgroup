<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Transfer shipment reference number: TS-yymmddxxxx (4-digit daily sequence).
 */
final class TransferShipmentRefNo
{
    public const PREFIX = 'TS-';

    public const DATE_DIGITS = 6;

    public const SEQ_DIGITS = 4;

    public const MAX_SEQ = 9999;

    /** @var string TS- + 6 date digits + 4 sequence digits */
    public const PATTERN = '/^TS-\d{10}$/';

    public static function build(CarbonInterface $date, int $sequence): string
    {
        if ($sequence < 1 || $sequence > self::MAX_SEQ) {
            throw new InvalidArgumentException(
                'Transfer shipment ref sequence must be between 1 and '.self::MAX_SEQ." (got {$sequence})"
            );
        }

        return self::PREFIX
            .$date->format('ymd')
            .str_pad((string) $sequence, self::SEQ_DIGITS, '0', STR_PAD_LEFT);
    }

    public static function datePrefix(CarbonInterface $date): string
    {
        return self::PREFIX.$date->format('ymd');
    }

    public static function isStandardFormat(?string $refNo): bool
    {
        return $refNo !== null && preg_match(self::PATTERN, trim($refNo)) === 1;
    }

    public static function parseSequence(?string $refNo): ?int
    {
        if (! self::isStandardFormat($refNo)) {
            return null;
        }

        return (int) substr(trim((string) $refNo), -self::SEQ_DIGITS);
    }
}
