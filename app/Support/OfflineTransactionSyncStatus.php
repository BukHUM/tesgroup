<?php

namespace App\Support;

final class OfflineTransactionSyncStatus
{
    public const PENDING = 'pending';

    public const SYNCED = 'synced';

    public const FAILED = 'failed';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::PENDING, self::SYNCED, self::FAILED];
    }
}
