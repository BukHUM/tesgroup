<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Facades\Schema;

final class PortalSyncState
{
    public const NOT_VISIBLE = 'not_visible';

    public const SYNCING = 'syncing';

    public const AWAITING_EVIDENCE = 'awaiting_evidence';

    public const READY_TO_CONFIRM = 'ready_to_confirm';

    public const CONFIRMED = 'confirmed';

    public const SYNC_FAILED = 'sync_failed';

    /**
     * @param  array<string, mixed>  $confirmationStatus
     */
    public static function resolve(
        Transaction $transaction,
        array $confirmationStatus,
        float $totalKg,
    ): string {
        $syncStatus = self::syncStatus($transaction);

        if ($syncStatus === OfflineTransactionSyncStatus::FAILED) {
            return self::SYNC_FAILED;
        }

        if (! empty($confirmationStatus['confirmed'])
            || $transaction->customer_confirmed_at !== null) {
            return self::CONFIRMED;
        }

        $weightsComplete = $totalKg > 0;
        $photosComplete = ($confirmationStatus['photos_complete'] ?? false) === true;
        $pinActive = ($confirmationStatus['pin_active'] ?? false) === true;

        if ($weightsComplete && $photosComplete && $pinActive) {
            return self::READY_TO_CONFIRM;
        }

        if ($syncStatus === OfflineTransactionSyncStatus::PENDING) {
            return self::SYNCING;
        }

        return self::AWAITING_EVIDENCE;
    }

    public static function customerLabel(string $state): string
    {
        return match ($state) {
            self::SYNCING => 'ทีมเก็บขนกำลังบันทึกข้อมูล',
            self::AWAITING_EVIDENCE => 'กำลังบันทึกน้ำหนักและรูปหลักฐาน',
            self::READY_TO_CONFIRM => 'กรุณายืนยันการเก็บขน',
            self::CONFIRMED => 'ยืนยันการเก็บขนแล้ว',
            default => '',
        };
    }

    /**
     * @return array{label: string, badge_class: string}|null
     */
    public static function listBadge(string $state): ?array
    {
        return match ($state) {
            self::SYNCING, self::AWAITING_EVIDENCE => [
                'label' => 'รอข้อมูล',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800',
            ],
            self::READY_TO_CONFIRM => [
                'label' => 'รอยืนยัน',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800',
            ],
            self::CONFIRMED => [
                'label' => 'ยืนยันแล้ว',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800',
            ],
            default => null,
        };
    }

    public static function isCustomerVisible(string $state): bool
    {
        return ! in_array($state, [self::NOT_VISIBLE, self::SYNC_FAILED], true);
    }

    /**
     * @param  array<string, mixed>  $confirmationStatus
     * @return array{weights_complete: bool, photos_complete: bool, pin_active: bool}
     */
    public static function evidenceChecklist(array $confirmationStatus, float $totalKg): array
    {
        return [
            'weights_complete' => $totalKg > 0,
            'photos_complete' => ($confirmationStatus['photos_complete'] ?? false) === true,
            'pin_active' => ($confirmationStatus['pin_active'] ?? false) === true,
        ];
    }

    private static function syncStatus(Transaction $transaction): string
    {
        if (! self::hasSyncStatus($transaction)) {
            return '';
        }

        return trim((string) ($transaction->sync_status ?? ''));
    }

    private static function hasSyncStatus(Transaction $transaction): bool
    {
        if (array_key_exists('sync_status', $transaction->getAttributes())) {
            return true;
        }

        return Schema::hasColumn($transaction->getTable(), 'sync_status');
    }
}
