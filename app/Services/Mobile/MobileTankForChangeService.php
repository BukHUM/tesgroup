<?php

namespace App\Services\Mobile;

use App\Services\Factory\FactoryVisitTankDropSyncService;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * Legacy mobiletankforchange envelope: group1 / group2 / qty_scan.
 */
class MobileTankForChangeService
{
    /** ถังขึ้นรถตอนเช็คอินเตรียมงานใช้ tn_id = -1 */
    private const CAR_PREPARE_TN_ID = -1;

    public function __construct(
        private readonly MobileTankNoScanService $tankNoScan,
        private readonly FactoryVisitTankDropSyncService $visitTankDropSync,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{group1: list<array<string, mixed>>, group2: list<array<string, mixed>>, qty_scan: int}
     */
    public function build(array $input, int $userId = 0): array
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return ['group1' => [], 'group2' => [], 'qty_scan' => 0, 'hospital_assigned_tanks' => []];
        }

        $group1Key = trim((string) ($input['group1'] ?? ''));
        $gid1 = (int) ($input['gid1'] ?? $input['fac_id'] ?? $input['hospital_id'] ?? 0);
        $group2Key = trim((string) ($input['group2'] ?? 'car'));
        $gid2 = (int) ($input['gid2'] ?? $input['group_id'] ?? 0);
        $tnId = (int) ($input['tnid'] ?? $input['tn_id'] ?? -1);
        $skipGroup2 = filter_var($input['skip_group2'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($group1Key === 'fac' && $tnId > 0 && $userId > 0) {
            $this->visitTankDropSync->syncForTransactionIfNeeded($tnId, $userId);
        }

        $group1 = ($group1Key !== '' && $gid1 > 0)
            ? $this->tankNoScan->binListForChange($tnId, $group1Key, $gid1)
            : [];
        $group2 = [];
        if (! $skipGroup2) {
            $group2TnId = $group2Key === 'car' ? self::CAR_PREPARE_TN_ID : $tnId;
            $group2 = ($group2Key !== '' && $gid2 > 0)
                ? $this->tankNoScan->binListForChange($group2TnId, $group2Key, $gid2)
                : [];
        }

        $qtyScan = (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('tn_id', self::CAR_PREPARE_TN_ID)
            ->when($gid2 > 0, fn ($q) => $q->where('group_id', $gid2))
            ->count();

        $hospitalAssignedTanks = ($group1Key === 'hos' && $gid1 > 0)
            ? $this->hospitalAssignedTanks($gid1)
            : [];

        return [
            'group1' => $group1,
            'group2' => $group2,
            'qty_scan' => $qtyScan,
            'hospital_assigned_tanks' => $hospitalAssignedTanks,
        ];
    }

    /**
     * ถังที่ผูกกับโรงพยาบาล (tb_tank_qrcde.hospital_id หรือสัญญา)
     *
     * @return list<array{qr: string, tank_weight: string}>
     */
    public function hospitalAssignedTanks(int $hospitalId): array
    {
        if ($hospitalId < 1 || ! SchemaCache::hasTable('tb_tank_qrcde')) {
            return [];
        }

        $tankIds = collect();

        if (SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            $tankIds = $tankIds->merge(
                DB::table('tb_tank_qrcde')
                    ->where('hospital_id', $hospitalId)
                    ->where('inactive', 0)
                    ->pluck('id')
            );
        }

        if (SchemaCache::hasTable('tb_hospital_contract') && SchemaCache::hasTable('tb_hospital_contract_tank')) {
            $tankIds = $tankIds->merge(
                DB::table('tb_hospital_contract_tank as ct')
                    ->join('tb_hospital_contract as c', 'c.id', '=', 'ct.contract_id')
                    ->where('c.hospital_id', $hospitalId)
                    ->where('c.inactive', 0)
                    ->where('ct.inactive', 0)
                    ->where('ct.qr_id', '>', 0)
                    ->pluck('ct.qr_id')
            );
        }

        $ids = $tankIds->map(fn ($id) => (int) $id)->filter(fn (int $id) => $id > 0)->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::table('tb_tank_qrcde')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('qrcode')
            ->limit(50)
            ->get(['qrcode', 'tank_code', 'tank_weight'])
            ->map(function ($row) {
                $qr = trim((string) ($row->qrcode ?? ''));
                if ($qr === '') {
                    $qr = trim((string) ($row->tank_code ?? ''));
                }

                return [
                    'qr' => $qr,
                    'tank_weight' => (string) ($row->tank_weight ?? ''),
                ];
            })
            ->filter(fn (array $row) => $row['qr'] !== '')
            ->values()
            ->all();
    }
}
