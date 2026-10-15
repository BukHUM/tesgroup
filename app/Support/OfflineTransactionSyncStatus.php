<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\OfflineTransactionSyncStatus as OfflineTransactionSyncStatusEnum;

/**
 * @deprecated Prefer App\Enums\OfflineTransactionSyncStatus
 */
final class OfflineTransactionSyncStatus
{
    public const PENDING = OfflineTransactionSyncStatusEnum::Pending->value;

    public const SYNCED = OfflineTransactionSyncStatusEnum::Synced->value;

    public const FAILED = OfflineTransactionSyncStatusEnum::Failed->value;

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return OfflineTransactionSyncStatusEnum::values();
    }
}
