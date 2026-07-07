<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * ถังที่ผูกโรงพยาบาล — ขึ้นรถได้เฉพาะเมื่อคนขับมีแผนเก็บขนที่ รพ. นั้น / ลงที่ รพ. ต้องตรงกับที่ผูกไว้
 */
class MobileTankHospitalGuard
{
    /**
     * โรงพยาบาลในแผนเก็บขนวันนี้ของคนขับ
     *
     * @return list<int>
     */
    public function scheduledHospitalIdsForDriver(int $driverUserId, ?string $date = null): array
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        if (! SchemaCache::hasColumn('tb_transaction', 'hospital_id')) {
            return [];
        }

        $date = $date ?? now()->toDateString();

        return Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->where('driver_id', $driverUserId)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->pluck('hospital_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public function resolveTankHospitalId(?object $tank): int
    {
        if ($tank === null || ! SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            return 0;
        }

        return (int) ($tank->hospital_id ?? 0);
    }

    /**
     * สแกนถังขึ้นรถ — ถังผูก รพ. ได้เฉพาะเมื่อคนขับมีแผนไป รพ. นั้นวันนี้
     */
    public function assertCanLoadOntoTruck(?User $gateUser, int $driverUserId, ?object $tank): ?string
    {
        if ($gateUser !== null && $gateUser->bypassesMobileEmployeeScope()) {
            return null;
        }

        $hospitalId = $this->resolveTankHospitalId($tank);
        if ($hospitalId < 1) {
            return null;
        }

        $allowed = $this->scheduledHospitalIdsForDriver($driverUserId);
        if (in_array($hospitalId, $allowed, true)) {
            return null;
        }

        return $this->cannotLoadHospitalBinMessage($hospitalId, $tank);
    }

    /**
     * สแกนถังลงที่ รพ. — ต้องตรงกับ รพ. ที่ผูกไว้กับถัง
     */
    public function assertMatchesHospitalForDownScan(
        ?User $gateUser,
        ?object $tank,
        int $scanAtHospitalId,
    ): ?string {
        if ($scanAtHospitalId < 1) {
            return null;
        }

        if ($gateUser !== null && $gateUser->bypassesMobileEmployeeScope()) {
            return null;
        }

        $tankHospitalId = $this->resolveTankHospitalId($tank);
        if ($tankHospitalId < 1) {
            return null;
        }

        if ($tankHospitalId === $scanAtHospitalId) {
            return null;
        }

        return $this->wrongHospitalDownScanMessage($tankHospitalId, $scanAtHospitalId);
    }

    public function cannotLoadHospitalBinMessage(int $hospitalId, ?object $tank): string
    {
        $hospital = $this->hospitalName($hospitalId);
        $qr = trim((string) ($tank->qrcode ?? $tank->tank_code ?? ''));

        if ($hospital !== '' && $qr !== '') {
            return "ถัง {$qr} ผูกกับโรงพยาบาล {$hospital} — ไม่สามารถขึ้นรถได้ เพราะวันนี้ไม่มีแผนเก็บขนที่โรงพยาบาลนี้";
        }

        if ($hospital !== '') {
            return "ถังนี้ผูกกับโรงพยาบาล {$hospital} — ไม่สามารถขึ้นรถได้ เพราะวันนี้ไม่มีแผนเก็บขนที่โรงพยาบาลนี้";
        }

        return 'ถังนี้ผูกกับโรงพยาบาล — ไม่สามารถขึ้นรถได้ เพราะวันนี้ไม่มีแผนเก็บขนที่โรงพยาบาลดังกล่าว';
    }

    public function wrongHospitalDownScanMessage(int $tankHospitalId, int $scanAtHospitalId): string
    {
        $tankHospital = $this->hospitalName($tankHospitalId);
        $scanHospital = $this->hospitalName($scanAtHospitalId);

        if ($tankHospital !== '' && $scanHospital !== '') {
            return "ถังนี้ผูกกับโรงพยาบาล {$tankHospital} — ไม่สามารถสแกนลงที่ {$scanHospital} ได้";
        }

        return 'ถังนี้ไม่ใช่ของโรงพยาบาลที่กำลังเก็บขน — ไม่สามารถสแกนลงได้';
    }

    private function hospitalName(int $hospitalId): string
    {
        if ($hospitalId < 1 || ! SchemaCache::hasTable('tb_hospital')) {
            return '';
        }

        $name = DB::table('tb_hospital')
            ->where('id', $hospitalId)
            ->where('inactive', 0)
            ->value('hospital_name');

        return trim((string) ($name ?? ''));
    }
}
