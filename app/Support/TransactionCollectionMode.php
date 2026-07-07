<?php

namespace App\Support;

final class TransactionCollectionMode
{
  /** Virtual tank QR for bag-only / no-QR weigh rows. */
    public const BAG_VIRTUAL_QRCODE = '01-0000000';

    public const BAG_DISPLAY_LABEL = 'ถุงติดเชื้อ';

    public static function isBagOnly(?string $tankcar): bool
    {
        return strtoupper(trim((string) $tankcar)) === 'N';
    }

    public static function isBagDetailQrcode(?string $qrcode): bool
    {
        $qrcode = trim((string) $qrcode);

        return $qrcode === self::BAG_VIRTUAL_QRCODE
            || $qrcode === self::BAG_DISPLAY_LABEL
            || str_starts_with($qrcode, 'ถุงติดเชื้อ');
    }
}
