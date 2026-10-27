<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use App\Models\User;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileTankNoScanService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * When a factory visit is marked unloaded (ชั่งทั้งคัน step 2),
 * record per-transaction factory tank drops from weighed dtl lines.
 */
class FactoryVisitTankDropSyncService
{
    public function __construct(
        private readonly MobileTankNoScanService $tankScans,
        private readonly MobileFactoryBuiltListCache $factoryListCache,
    ) {}

    public function syncFromVisit(FactoryVisit $visit, int $userId): int
    {
        // รอบของเที่ยวส่งต่อ — ถังไม่ได้ไปปลายทาง จึงไม่บันทึกการลงถังที่โรงกำจัดปลายทาง
        if ($visit->linkedTransferShipment() !== null) {
            return 0;
        }

        if (! SchemaCache::hasTable('tb_transaction_dtl') || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 0;
        }

        $factoryId = (int) $visit->factory_id;
        if ($factoryId < 1) {
            return 0;
        }

        $transactionIds = $visit->visitTransactions()
            ->pluck('transaction_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values()
            ->all();

        if ($transactionIds === []) {
            return 0;
        }

        $synced = 0;
        foreach ($transactionIds as $transactionId) {
            $synced += $this->syncTransaction($transactionId, $factoryId, $userId);
        }

        if ($synced > 0 && $userId > 0) {
            $user = SchemaCache::hasTable('tb_user') ? User::query()->find($userId) : null;
            $this->factoryListCache->forget($user instanceof User ? $user : null);
        }

        return $synced;
    }

    /**
     * Lazy backfill when opening the factory drop page after visit unload.
     */
    public function syncForTransactionIfNeeded(int $transactionId, int $userId): int
    {
        if (
            $transactionId < 1
            || ! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            return 0;
        }

        $visitId = (int) DB::table('tb_factory_visit_transaction as fvt')
            ->join('tb_factory_visit as fv', 'fv.id', '=', 'fvt.factory_visit_id')
            ->where('fvt.transaction_id', $transactionId)
            ->where('fv.inactive', 0)
            ->whereIn('fv.status', [
                FactoryVisitStatus::UNLOADED,
                FactoryVisitStatus::TARE_WEIGHED,
                FactoryVisitStatus::PENDING_APPROVAL,
                FactoryVisitStatus::APPROVED,
                FactoryVisitStatus::CLOSED,
            ])
            ->orderByDesc('fv.id')
            ->value('fv.id');

        if ($visitId < 1) {
            return 0;
        }

        $visit = FactoryVisit::query()->where('inactive', 0)->find($visitId);
        if ($visit === null) {
            return 0;
        }

        return $this->syncFromVisit($visit, $userId);
    }

    private function syncTransaction(int $transactionId, int $factoryId, int $userId): int
    {
        $qrIds = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->where('qr_id', '>', 0)
            ->when(
                SchemaCache::hasColumn('tb_transaction_dtl', 'delete_at'),
                fn ($q) => $q->whereNull('delete_at'),
            )
            ->pluck('qr_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($qrIds === []) {
            return 0;
        }

        $synced = 0;
        foreach ($qrIds as $qrId) {
            if ($this->tankScans->recordFactoryDropFromVisit($transactionId, $factoryId, $qrId, $userId)) {
                $synced++;
            }
        }

        return $synced;
    }
}
