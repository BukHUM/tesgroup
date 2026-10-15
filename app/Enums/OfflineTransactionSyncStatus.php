<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Offline mobile → server sync status for transactions.
 * Legacy constant bag: App\Support\OfflineTransactionSyncStatus — prefer this enum in new code.
 */
enum OfflineTransactionSyncStatus: string
{
    case Pending = 'pending';
    case Synced = 'synced';
    case Failed = 'failed';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
