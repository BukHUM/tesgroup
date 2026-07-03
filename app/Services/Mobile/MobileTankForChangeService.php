<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Legacy mobiletankforchange envelope: group1 / group2 / qty_scan.
 */
class MobileTankForChangeService
{
    /** ถังขึ้นรถตอนเช็คอินเตรียมงานใช้ tn_id = -1 */
    private const CAR_PREPARE_TN_ID = -1;

    public function __construct(
        private readonly MobileTankNoScanService $tankNoScan,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{group1: list<array<string, mixed>>, group2: list<array<string, mixed>>, qty_scan: int}
     */
    public function build(array $input): array
    {
        if (! Schema::hasTable('tb_tank_no_scan')) {
            return ['group1' => [], 'group2' => [], 'qty_scan' => 0];
        }

        $group1Key = trim((string) ($input['group1'] ?? ''));
        $gid1 = (int) ($input['gid1'] ?? $input['fac_id'] ?? $input['hospital_id'] ?? 0);
        $group2Key = trim((string) ($input['group2'] ?? 'car'));
        $gid2 = (int) ($input['gid2'] ?? $input['group_id'] ?? 0);
        $tnId = (int) ($input['tnid'] ?? $input['tn_id'] ?? -1);

        $group1 = ($group1Key !== '' && $gid1 > 0)
            ? $this->tankNoScan->binListForChange($tnId, $group1Key, $gid1)
            : [];
        $group2TnId = $group2Key === 'car' ? self::CAR_PREPARE_TN_ID : $tnId;
        $group2 = ($group2Key !== '' && $gid2 > 0)
            ? $this->tankNoScan->binListForChange($group2TnId, $group2Key, $gid2)
            : [];

        $qtyScan = (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('tn_id', self::CAR_PREPARE_TN_ID)
            ->when($gid2 > 0, fn ($q) => $q->where('group_id', $gid2))
            ->count();

        return [
            'group1' => $group1,
            'group2' => $group2,
            'qty_scan' => $qtyScan,
        ];
    }
}
