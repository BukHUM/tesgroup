<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Support\FactoryVisitStatus;
use Illuminate\Support\Facades\DB;

class FactoryWeighingService
{
    public function __construct(
        private readonly FactoryVisitWeightAggregator $weights,
        private readonly FactoryVisitTankDropSyncService $tankDropSync,
    ) {}

    public function recordGross(FactoryVisit $visit, float $weightKg, int $userId): FactoryVisit
    {
        if ($weightKg <= 0) {
            throw new \InvalidArgumentException('น้ำหนักต้องมากกว่า 0');
        }

        if (! in_array($visit->status, [
            FactoryVisitStatus::ARRIVED,
            FactoryVisitStatus::GROSS_WEIGHED,
            FactoryVisitStatus::UNLOADED,
        ], true)) {
            throw new \InvalidArgumentException('ไม่สามารถบันทึกชั่งรถมีของในสถานะนี้');
        }

        if ($visit->tare_weight_kg !== null) {
            throw new \InvalidArgumentException('ชั่งรถเปล่าแล้ว — ไม่สามารถแก้น้ำหนักรถมีของ');
        }

        $now = now();
        $visit->gross_weight_kg = round($weightKg, 2);
        $visit->gross_weighed_at = $now;
        $visit->status = FactoryVisitStatus::GROSS_WEIGHED;
        $visit->weighed_by = $userId;
        $visit->update_by = $userId;

        $this->weights->refreshVisitTotals($visit)->save();

        return $visit->fresh();
    }

    public function recordTare(FactoryVisit $visit, float $weightKg, int $userId): FactoryVisit
    {
        if ($weightKg <= 0) {
            throw new \InvalidArgumentException('น้ำหนักต้องมากกว่า 0');
        }

        if ($visit->gross_weight_kg === null) {
            throw new \InvalidArgumentException('ต้องชั่งรถมีของก่อน');
        }

        if ($weightKg >= (float) $visit->gross_weight_kg) {
            throw new \InvalidArgumentException(sprintf(
                'น้ำหนักรถเปล่า (%.2f กก.) ต้องน้อยกว่าน้ำหนักรถมีของ (%.2f กก.) — ถ้าขั้นชั่งรวมใส่ผิด (เช่นใส่แค่น้ำหนักขยะ) ให้แก้ชั่งรวมก่อน',
                $weightKg,
                (float) $visit->gross_weight_kg,
            ));
        }

        if (! in_array($visit->status, [
            FactoryVisitStatus::GROSS_WEIGHED,
            FactoryVisitStatus::UNLOADED,
            FactoryVisitStatus::TARE_WEIGHED,
            FactoryVisitStatus::PENDING_APPROVAL,
        ], true)) {
            throw new \InvalidArgumentException(
                'ไม่สามารถบันทึกชั่งรถเปล่าในสถานะ '.$visit->statusLabel()
                .' — ชั่งรถมีของก่อน หรือรอบนี้ปิดชั่งแล้ว'
            );
        }

        $now = now();
        $visit->tare_weight_kg = round($weightKg, 2);
        $visit->tare_weighed_at = $now;
        $visit->status = FactoryVisitStatus::PENDING_APPROVAL;
        $visit->weighed_by = $userId;
        $visit->update_by = $userId;

        $this->tankDropSync->syncFromVisit($visit, $userId);
        $this->weights->refreshVisitTotals($visit)->save();

        $fresh = $visit->fresh();
        $this->forgetDriverCollectionCaches($fresh ?? $visit, $userId);

        return $fresh;
    }

    public function completeWeighing(FactoryVisit $visit, float $grossKg, float $tareKg, int $userId): FactoryVisit
    {
        if ($tareKg >= $grossKg) {
            throw new \InvalidArgumentException('น้ำหนักรถเปล่าต้องน้อยกว่าน้ำหนักชั่งทั้งหมด');
        }

        $this->recordGross($visit, $grossKg, $userId);
        $visit = $visit->fresh();

        if ($visit->status === FactoryVisitStatus::GROSS_WEIGHED) {
            $visit->status = FactoryVisitStatus::UNLOADED;
            $visit->update_by = $userId;
            $this->tankDropSync->syncFromVisit($visit, $userId);
            $this->weights->refreshVisitTotals($visit)->save();
            $visit = $visit->fresh();
        }

        return $this->recordTare($visit, $tareKg, $userId);
    }

    /** ให้รายการ HOS/สถิติคนขับเห็น factory_weighing_complete ทันทีหลังชั่งทั้งคัน */
    private function forgetDriverCollectionCaches(FactoryVisit $visit, int $actorUserId): void
    {
        app(MobileFactoryBuiltListCache::class)->forgetAllForToday();

        $userIds = DB::table('tb_factory_visit_transaction as fvt')
            ->join('tb_transaction as t', 't.id', '=', 'fvt.transaction_id')
            ->where('fvt.factory_visit_id', (int) $visit->id)
            ->where('t.driver_id', '>', 0)
            ->distinct()
            ->pluck('t.driver_id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        if ($actorUserId > 0) {
            $userIds[] = $actorUserId;
        }
        $userIds = array_values(array_unique(array_filter($userIds)));

        $hosCache = app(MobileHospitalBuiltListCache::class);
        $statsCache = app(MobileHomeCollectionStatsCache::class);
        foreach ($userIds as $id) {
            $hosCache->forgetForUser($id);
            $statsCache->forgetForUser($id);
        }
    }
}
