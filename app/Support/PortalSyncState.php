<?php

namespace App\Support;

use App\Models\Transaction;
use App\Support\SchemaCache;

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

    public static function customerLabel(string $state, bool $portalDeferred = false): string
    {
        if ($state === self::READY_TO_CONFIRM && $portalDeferred) {
            return 'รอยืนยันทีหลัง';
        }

        return match ($state) {
            self::SYNCING => 'ทีมเก็บขนกำลังบันทึกข้อมูล',
            self::AWAITING_EVIDENCE => 'กำลังบันทึกน้ำหนักและรูปหลักฐาน',
            self::READY_TO_CONFIRM => 'กรุณายืนยันการเก็บขน',
            self::CONFIRMED => 'ยืนยันการเก็บขนแล้ว',
            default => '',
        };
    }

    public static function customerLabelForTransaction(object $transaction, string $state, bool $portalDeferred = false): string
    {
        if (in_array($state, [self::SYNCING, self::AWAITING_EVIDENCE], true)
            && ! TransactionListStatus::hasOperationalActivity($transaction)) {
            return TransactionListStatus::resolve($transaction)['label'];
        }

        return self::customerLabel($state, $portalDeferred);
    }

    public static function shouldShowEvidenceWorkflow(object $transaction, string $state): bool
    {
        if (! self::isCustomerVisible($state)) {
            return false;
        }

        if (in_array($state, [self::READY_TO_CONFIRM, self::CONFIRMED], true)) {
            return true;
        }

        return TransactionListStatus::hasOperationalActivity($transaction);
    }

    /**
     * แบนเนอร์สถานะบนหน้ารายละเอียดพอร์ทัล
     *
     * @return array{label: string, hint: string, modifier: string, icon: string}
     */
    public static function detailBannerForTransaction(object $transaction, string $state, bool $portalDeferred = false): array
    {
        if (self::shouldShowEvidenceWorkflow($transaction, $state)) {
            return match ($state) {
                self::READY_TO_CONFIRM => [
                    'label' => self::customerLabel($state, $portalDeferred),
                    'hint' => $portalDeferred
                        ? 'ทีมเก็บขนบันทึกหลักฐานแล้ว — กรุณายืนยันผ่านพอร์ทัลเมื่อสะดวก'
                        : 'ตรวจสอบน้ำหนักและรูปด้านล่าง แล้วกรอก PIN เพื่อยืนยัน',
                    'modifier' => 'confirm',
                    'icon' => 'fa-key',
                ],
                self::CONFIRMED => [
                    'label' => self::customerLabel($state),
                    'hint' => '',
                    'modifier' => 'confirmed',
                    'icon' => 'fa-circle-check',
                ],
                self::SYNCING => [
                    'label' => self::customerLabel($state),
                    'hint' => 'ข้อมูลกำลังอัปเดต — รอสักครู่',
                    'modifier' => 'syncing',
                    'icon' => 'fa-cloud-arrow-up',
                ],
                default => [
                    'label' => self::customerLabel($state),
                    'hint' => 'ทีมกำลังบันทึกผลการเก็บขน',
                    'modifier' => 'collecting',
                    'icon' => 'fa-truck-ramp-box',
                ],
            };
        }

        $badge = TransactionListStatus::portalListBadge($transaction, null);

        return [
            'label' => $badge['label'],
            'hint' => self::collectionHintForKey($badge['key']),
            'modifier' => self::detailModifierFromBadge($badge['badge_class']),
            'icon' => $badge['icon'],
        ];
    }

    private static function collectionHintForKey(string $key): string
    {
        return match ($key) {
            'scheduled' => 'รอทีมเข้าเก็บตามวันและเวลาที่กำหนด',
            'pending' => 'ทีมเก็บขนจะเข้ามาตามเวลานัดหมาย',
            'overdue' => 'เกินกำหนดนัด — ทีมจะจัดการโดยเร็วที่สุด',
            'departing', 'near_arrival' => 'รถกำลังเดินทางมายังโรงพยาบาล',
            'in_progress', 'arrived' => 'ทีมกำลังเก็บขนที่หน้างาน',
            'en_route_factory' => 'ขยะกำลังถูกส่งไปยังศูนย์กำจัด',
            'factory_checked_in' => 'ถึงศูนย์กำจัดแล้ว — รอดำเนินการเสร็จสิ้น',
            'completed', 'factory_completed' => 'งานเก็บขนเสร็จสมบูรณ์แล้ว',
            default => '',
        };
    }

    private static function detailModifierFromBadge(string $badgeClass): string
    {
        if (preg_match('/--([a-z0-9-]+)/', $badgeClass, $matches)) {
            return $matches[1];
        }

        return 'pending';
    }

    /**
     * Badge รายการ — ใช้เฉพาะเมื่อเริ่มเก็บขนแล้ว (ไม่ทับสถานะ "รอเก็บขน" / "นัดเก็บขน")
     *
     * @return array{label: string, badge_class: string, icon: string, icon_wrap_class: string}|null
     */
    public static function listBadgeForTransaction(object $transaction, string $state, bool $portalDeferred = false): ?array
    {
        if (! self::isCustomerVisible($state)) {
            return null;
        }

        if (in_array($state, [self::SYNCING, self::AWAITING_EVIDENCE], true)
            && ! TransactionListStatus::hasOperationalActivity($transaction)) {
            return null;
        }

        return self::listBadge($state, $portalDeferred);
    }

    /**
     * @return array{label: string, badge_class: string, icon: string, icon_wrap_class: string}|null
     */
    public static function listBadge(string $state, bool $portalDeferred = false): ?array
    {
        return match ($state) {
            self::SYNCING => [
                'label' => 'กำลังบันทึกข้อมูล',
                'badge_class' => 'portal-txn-badge portal-txn-badge--syncing',
                'icon' => 'fa-cloud-arrow-up',
                'icon_wrap_class' => 'portal-txn-card__icon--syncing',
            ],
            self::AWAITING_EVIDENCE => [
                'label' => 'กำลังเก็บขน',
                'badge_class' => 'portal-txn-badge portal-txn-badge--collecting',
                'icon' => 'fa-truck-ramp-box',
                'icon_wrap_class' => 'portal-txn-card__icon--collecting',
            ],
            self::READY_TO_CONFIRM => [
                'label' => $portalDeferred ? 'รอยืนยันทีหลัง' : 'รอยืนยัน',
                'badge_class' => 'portal-txn-badge portal-txn-badge--confirm',
                'icon' => 'fa-key',
                'icon_wrap_class' => 'portal-txn-card__icon--confirm',
            ],
            self::CONFIRMED => [
                'label' => 'ยืนยันแล้ว',
                'badge_class' => 'portal-txn-badge portal-txn-badge--confirmed',
                'icon' => 'fa-circle-check',
                'icon_wrap_class' => 'portal-txn-card__icon--confirmed',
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
     * @return array{weights_complete: bool, photos_complete: bool, pin_configured: bool, pin_ready: bool}
     */
    public static function evidenceChecklist(array $confirmationStatus, float $totalKg): array
    {
        $weightsComplete = $totalKg > 0;
        $photosComplete = ($confirmationStatus['photos_complete'] ?? false) === true;
        $pinConfigured = ($confirmationStatus['pin_active'] ?? false) === true;

        return [
            'weights_complete' => $weightsComplete,
            'photos_complete' => $photosComplete,
            'pin_configured' => $pinConfigured,
            'pin_ready' => $weightsComplete && $photosComplete && $pinConfigured,
        ];
    }

    /**
     * ขั้นตอน workflow น้ำหนัก/รูป/PIN สำหรับ stepper บนพอร์ทัล
     *
     * @param  array<string, mixed>  $confirmationStatus
     * @param  array{weights_at?: ?string, photos_at?: ?string, pin_ready_at?: ?string, confirmed_at?: ?string, weights_location?: ?array, photos_location?: ?array, pin_ready_location?: ?array, confirmed_location?: ?array}  $timestamps
     * @return list<array{key: string, label: string, icon: string, tone: string, state: string, status_label: string, completed_at: ?string, location: ?array{lat: float, lng: float, label: string, maps_url: string}}>
     */
    public static function evidenceWorkflowSteps(array $confirmationStatus, float $totalKg, array $timestamps = []): array
    {
        $weightsComplete = $totalKg > 0;
        $photosComplete = ($confirmationStatus['photos_complete'] ?? false) === true;
        $pinConfigured = ($confirmationStatus['pin_active'] ?? false) === true;
        $pinReady = $weightsComplete && $photosComplete && $pinConfigured;
        $confirmed = ($confirmationStatus['confirmed'] ?? false) === true
            || ! empty($timestamps['confirmed_at']);

        $definitions = [
            ['key' => 'weights', 'label' => 'บันทึกน้ำหนัก', 'icon' => 'fa-weight-scale', 'tone' => 'weight'],
            ['key' => 'photos', 'label' => 'ถ่ายรูปหลักฐาน', 'icon' => 'fa-camera', 'tone' => 'photo'],
            ['key' => 'pin_ready', 'label' => 'พร้อมยืนยัน PIN', 'icon' => 'fa-key', 'tone' => 'pin'],
        ];

        $completions = [
            'weights' => $weightsComplete,
            'photos' => $photosComplete,
            'pin_ready' => $pinReady,
        ];

        $timestampKeys = [
            'weights' => 'weights_at',
            'photos' => 'photos_at',
            'pin_ready' => 'pin_ready_at',
        ];

        $locationKeys = [
            'weights' => 'weights_location',
            'photos' => 'photos_location',
            'pin_ready' => 'pin_ready_location',
            'confirmed' => 'confirmed_location',
        ];

        $activeKey = null;
        foreach (array_keys($completions) as $key) {
            if (! $completions[$key]) {
                $activeKey = $key;
                break;
            }
        }

        $steps = [];
        foreach ($definitions as $definition) {
            $key = $definition['key'];
            $done = $completions[$key];
            $state = $done ? 'done' : ($activeKey === $key ? 'active' : 'pending');

            $statusLabel = match (true) {
                $done => 'เสร็จแล้ว',
                $key === 'pin_ready' && $weightsComplete && $photosComplete && ! $pinConfigured => 'รอตั้ง PIN ที่โรงกำจัด',
                $state === 'active' => 'กำลังดำเนินการ',
                default => 'รอดำเนินการ',
            };

            $steps[] = array_merge($definition, [
                'state' => $state,
                'status_label' => $statusLabel,
                'completed_at' => $done ? ($timestamps[$timestampKeys[$key]] ?? null) : null,
                'location' => $done ? ($timestamps[$locationKeys[$key]] ?? null) : null,
            ]);
        }

        if ($confirmed) {
            $steps[] = [
                'key' => 'confirmed',
                'label' => 'ยืนยัน PIN แล้ว',
                'icon' => 'fa-circle-check',
                'tone' => 'confirmed',
                'state' => 'done',
                'status_label' => 'เสร็จแล้ว',
                'completed_at' => $timestamps['confirmed_at'] ?? null,
                'location' => $timestamps['confirmed_location'] ?? null,
            ];
        }

        return $steps;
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

        return SchemaCache::hasColumn($transaction->getTable(), 'sync_status');
    }
}
