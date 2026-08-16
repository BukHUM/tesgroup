<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

class MobileTankNoScanService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
        private readonly MobileTankDownScanGuard $downScanGuard,
        private readonly MobileTankHospitalGuard $hospitalGuard,
        private readonly MobileTankCarLoadHistoryGuard $carLoadHistory,
        private readonly MobileHospitalBuiltListCache $listCache,
        private readonly MobileRemoteConfigService $remoteConfig,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input, int $updateBy): array
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return ['ok' => false, 'msg' => 'ระบบถังยังไม่พร้อม'];
        }

        $qr = trim((string) ($input['qr'] ?? $input['qrcode'] ?? ''));
        $tnId = (int) ($input['tn_id'] ?? -1);
        $dtGroup = trim((string) ($input['dt_group'] ?? 'car'));
        $groupId = (int) ($input['group_id'] ?? 0);
        $inactive = (int) ($input['inactive'] ?? 0);

        if ($qr === '') {
            return ['ok' => false, 'msg' => 'ไม่พบคิวอาร์โค้ด'];
        }

        $tank = $this->tanks->findActiveByQrcode($qr);
        $demoFallback = false;
        if ($tank === null) {
            $gateUserForDemo = SchemaCache::hasTable('tb_user') ? User::query()->find($updateBy) : null;
            $allowDemo = $this->remoteConfig->isDemoModeEnabled()
                || ($gateUserForDemo instanceof User
                    && ($this->remoteConfig->shouldBypassHardwareScanForUser($gateUserForDemo)
                        || $this->remoteConfig->shouldBypassTankQrForUser($gateUserForDemo)
                        || $this->remoteConfig->skipHospitalTankQrCheckForUser($gateUserForDemo)));
            if ($allowDemo) {
                $preferHospitalId = null;
                if ($dtGroup === 'hos' && $groupId > 0) {
                    $preferHospitalId = $groupId;
                }
                $tank = $this->tanks->pickActiveForDemo(
                    $gateUserForDemo instanceof User ? $gateUserForDemo : null,
                    $preferHospitalId,
                );
                $demoFallback = $tank !== null;
                if ($demoFallback) {
                    $qr = trim((string) ($tank->qrcode ?? $tank->tank_code ?? $qr));
                }
            }
        }
        if ($tank === null) {
            return ['ok' => false, 'msg' => 'ไม่พบถังในระบบ'];
        }

        $gateUser = SchemaCache::hasTable('tb_user') ? User::query()->find($updateBy) : null;
        $skipHospitalChecks = $gateUser instanceof User
            ? $this->remoteConfig->skipHospitalTankQrCheckForUser($gateUser)
            : $this->remoteConfig->skipHospitalTankQrCheck();
        if ($demoFallback) {
            $skipHospitalChecks = true;
        }
        if ($dtGroup === 'car') {
            if (! $skipHospitalChecks) {
                $hosMsg = $this->hospitalGuard->assertCanLoadOntoTruck($gateUser, $updateBy, $tank);
                if ($hosMsg !== null) {
                    return ['ok' => false, 'msg' => $hosMsg];
                }
            }

            $routeMsg = app(MobileAssetWorkRouteGuard::class)->validateUserCanUse(
                $gateUser instanceof User ? $gateUser : null,
                MobileAssetWorkRouteGuard::KIND_TANK,
                (int) $tank->id,
                trim((string) ($tank->qrcode ?? $qr)),
            );
            if ($routeMsg !== null && ! $demoFallback) {
                return ['ok' => false, 'msg' => $routeMsg];
            }

            $requirePrevDay = $this->remoteConfig->requirePrevDayTankOnTruckForUser(
                $gateUser instanceof User ? $gateUser : null,
            );
            $allowOvernightHos = false;
            if ($requirePrevDay && ! $skipHospitalChecks) {
                if (! $this->carLoadHistory->isCarInColdStart($groupId)) {
                    $histMsg = $this->carLoadHistory->assertEligibleFromPreviousWorkday(
                        (int) $tank->id,
                        $qr,
                        $groupId,
                    );
                    if ($histMsg !== null) {
                        return ['ok' => false, 'msg' => $histMsg];
                    }
                }
                $allowOvernightHos = $this->carLoadHistory->findActiveOvernightHospitalScan(
                    (int) $tank->id,
                    $qr,
                ) !== null;
            }

            $carMsg = $this->downScanGuard->assertAvailableForCarLoad(
                (int) $tank->id,
                $qr,
                $tnId,
                $skipHospitalChecks,
                $allowOvernightHos,
            );
            if ($carMsg !== null) {
                return ['ok' => false, 'msg' => $carMsg];
            }

            if ($allowOvernightHos) {
                $this->carLoadHistory->closeActiveHospitalPlacements((int) $tank->id, $qr);
            }
        }
        if ($dtGroup === 'hos') {
            if (! $skipHospitalChecks) {
                $hosMsg = $this->hospitalGuard->assertMatchesHospitalForDownScan(
                    $gateUser,
                    $tank,
                    $groupId,
                );
                if ($hosMsg !== null) {
                    return ['ok' => false, 'msg' => $hosMsg];
                }

                $onTruckMsg = $this->assertTankOnTruckForHospitalDrop((int) $tank->id);
                if ($onTruckMsg !== null) {
                    return ['ok' => false, 'msg' => $onTruckMsg];
                }
            }
        }
        if ($dtGroup === 'fac') {
            $factoryMsg = $this->downScanGuard->assertTankOnTruckForFactoryDrop((int) $tank->id, $qr);
            if ($factoryMsg !== null) {
                return ['ok' => false, 'msg' => $factoryMsg];
            }
        }

        $now = now();
        $rowId = (int) ($input['id'] ?? 0);

        if ($this->isDownScanGroup($dtGroup)) {
            if (! ($skipHospitalChecks && $dtGroup === 'hos')) {
                $blockMsg = $this->downScanGuard->assertQrAvailableForDownScan(
                    (int) $tank->id,
                    $qr,
                    $tnId,
                    $rowId > 0 ? $rowId : null,
                );
                if ($blockMsg !== null) {
                    return ['ok' => false, 'msg' => $blockMsg];
                }
            }

            if ($dtGroup !== 'fac') {
                DB::table('tb_tank_no_scan')
                    ->where('inactive', 0)
                    ->where('dt_group', 'car')
                    ->where('qr_id', (int) $tank->id)
                    ->update(['inactive' => 1, 'updated_at' => $now]);
            }
        }

        $payload = [
            'inactive' => $inactive,
            'qr_id' => (int) $tank->id,
            'qr' => $qr,
            'tn_id' => $tnId,
            'dt_group' => $dtGroup,
            'group_id' => $groupId,
            'tank_weight' => $this->tanks->tankWeightOf($tank),
            'newscan' => '1',
            'onsite' => (string) ($input['onsite'] ?? ''),
            'fac_id' => isset($input['fac_id']) ? (int) $input['fac_id'] : null,
            'latitude' => $input['lat'] ?? $input['latitude'] ?? null,
            'longitude' => $input['lng'] ?? $input['longitude'] ?? null,
            'update_by' => $updateBy,
            'updated_at' => $now,
        ];

        if ($rowId > 0) {
            DB::table('tb_tank_no_scan')->where('id', $rowId)->update($payload);
            $id = $rowId;
        } else {
            $payload['created_at'] = $now;
            $id = (int) DB::table('tb_tank_no_scan')->insertGetId($payload);
        }

        if ($dtGroup === 'fac') {
            $this->releaseTankAfterFactoryDrop((int) $tank->id, $now);
        }

        $facId = isset($input['fac_id']) ? (int) $input['fac_id'] : 0;

        $qtyScan = (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('tn_id', $tnId)
            ->where('dt_group', 'car')
            ->when($groupId > 0, fn ($q) => $q->where('group_id', $groupId))
            ->count();

        if ($this->isDownScanGroup($dtGroup) && $updateBy > 0) {
            $this->listCache->forgetForUser($updateBy);
        }

        return [
            'ok' => true,
            'id' => $id,
            'tank_id' => (int) $tank->id,
            'tank_code' => trim((string) ($tank->tank_code ?? $qr)),
            'tank_weight' => $payload['tank_weight'],
            'qty_scan' => $qtyScan,
            'bin_fac' => $facId > 0
                ? $this->binList($tnId, 'fac', $facId)
                : $this->binList($tnId, 'fac', $groupId),
            'bin_car' => $this->binList($tnId, 'car', $groupId),
        ];
    }

    /**
     * Move tank between hos/car groups for a transaction line.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function changeGroup(array $input, int $updateBy): array
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return ['ok' => false, 'msg' => 'ระบบถังยังไม่พร้อม'];
        }

        $tnId = (int) ($input['tn_id'] ?? 0);
        $dtlId = (int) ($input['tndtl_id'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $dtGroup = trim((string) ($input['dt_group'] ?? ''));
        $groupId = (int) ($input['group_id'] ?? 0);

        if ($tnId <= 0 || $dtlId <= 0 || $qrcode === '' || $dtGroup === '') {
            return ['ok' => false, 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $dtl = DB::table('tb_transaction_dtl')
            ->where('id', $dtlId)
            ->where('transaction_id', $tnId)
            ->where('inactive', 0)
            ->first();
        if (! $dtl) {
            return ['ok' => false, 'msg' => 'ไม่พบรายการถัง'];
        }

        $tank = $this->tanks->findActiveByQrcode($qrcode);
        if ($tank === null) {
            return ['ok' => false, 'msg' => 'ไม่พบถัง'];
        }

        $gateUser = SchemaCache::hasTable('tb_user') ? User::query()->find($updateBy) : null;
        $skipHospitalChecks = $gateUser instanceof User
            ? $this->remoteConfig->skipHospitalTankQrCheckForUser($gateUser)
            : $this->remoteConfig->skipHospitalTankQrCheck();
        if ($dtGroup === 'hos' && $groupId > 0 && ! $skipHospitalChecks) {
            $hosMsg = $this->hospitalGuard->assertMatchesHospitalForDownScan(
                $gateUser,
                $tank,
                $groupId,
            );
            if ($hosMsg !== null) {
                return ['ok' => false, 'msg' => $hosMsg];
            }
        }

        if ($dtGroup === 'fac') {
            $factoryMsg = $this->downScanGuard->assertTankOnTruckForFactoryDrop((int) $tank->id, $qrcode);
            if ($factoryMsg !== null) {
                return ['ok' => false, 'msg' => $factoryMsg];
            }
        }

        $now = now();
        DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('tn_id', $tnId)
            ->where('qr_id', (int) $tank->id)
            ->update(['inactive' => 1, 'updated_at' => $now]);

        if ($this->isDownScanGroup($dtGroup)) {
            if (! ($skipHospitalChecks && $dtGroup === 'hos')) {
                $blockMsg = $this->downScanGuard->assertQrAvailableForDownScan(
                    (int) $tank->id,
                    $qrcode,
                    $tnId,
                );
                if ($blockMsg !== null) {
                    return ['ok' => false, 'msg' => $blockMsg];
                }
            }
        }

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => (int) $tank->id,
            'qr' => $qrcode,
            'tn_id' => $tnId,
            'dt_group' => $dtGroup,
            'group_id' => $groupId,
            'tank_weight' => $this->tanks->tankWeightOf($tank),
            'newscan' => '0',
            'update_by' => $updateBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($dtGroup === 'fac') {
            $this->releaseTankAfterFactoryDrop((int) $tank->id, $now);
        }

        return [
            'ok' => true,
            'data' => app(MobileTransactionDtlWriteService::class)->listRows($tnId),
        ];
    }

    /**
     * Soft-delete a hospital drop scan and put the tank back on the truck.
     *
     * @return array{ok: bool, msg: string}
     */
    public function removeHospitalDrop(int $rowId, int $updateBy): array
    {
        if ($rowId < 1 || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return ['ok' => false, 'msg' => 'ไม่พบรายการถัง'];
        }

        $row = DB::table('tb_tank_no_scan')
            ->where('id', $rowId)
            ->where('inactive', 0)
            ->first();
        if ($row === null) {
            return ['ok' => false, 'msg' => 'ไม่พบรายการถัง'];
        }
        if ((string) $row->dt_group !== 'hos') {
            return ['ok' => false, 'msg' => 'ลบได้เฉพาะถังที่ลงโรงพยาบาล'];
        }

        $now = now();
        DB::table('tb_tank_no_scan')
            ->where('id', $rowId)
            ->update(['inactive' => 1, 'updated_at' => $now]);

        $carScan = DB::table('tb_tank_no_scan')
            ->where('qr_id', (int) $row->qr_id)
            ->where('dt_group', 'car')
            ->orderByDesc('id')
            ->first();
        if ($carScan !== null) {
            DB::table('tb_tank_no_scan')
                ->where('id', $carScan->id)
                ->update(['inactive' => 0, 'updated_at' => $now]);
        }

        if ($updateBy > 0) {
            $this->listCache->forgetForUser($updateBy);
        }

        return ['ok' => true, 'msg' => 'ลบถังออกแล้ว'];
    }

    /**
     * Bins for mobiletankforchange (group1 / group2 lists).
     *
     * @return list<array<string, mixed>>
     */
    public function binListForChange(int $tnId, string $dtGroup, int $groupId): array
    {
        return $this->binList($tnId, $dtGroup, $groupId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function binList(int $tnId, string $dtGroup, int $groupId): array
    {
        $q = DB::table('tb_tank_no_scan as s')
            ->leftJoin('tb_tank_qrcde as t', 't.id', '=', 's.qr_id')
            ->where('s.inactive', 0)
            ->where('s.dt_group', $dtGroup)
            ->select([
                's.id',
                's.qr_id',
                's.qr',
                't.tank_code',
                's.tank_weight',
                's.newscan',
                's.onsite',
            ])
            ->orderByDesc('s.id');

        if ($tnId >= 0) {
            $q->where('s.tn_id', $tnId);
        }
        if ($groupId > 0) {
            $q->where('s.group_id', $groupId);
        }

        $rows = $q->limit(200)->get();
        $out = [];
        $no = count($rows);
        foreach ($rows as $row) {
            $tankCode = trim((string) ($row->tank_code ?? ''));
            $qr = trim((string) $row->qr);
            $out[] = [
                'no' => (string) $no,
                'id' => (string) $row->id,
                'qr_id' => (string) $row->qr_id,
                'qr' => $qr,
                'tank_code' => $tankCode !== '' ? $tankCode : $qr,
                'tank_weight' => (string) $row->tank_weight,
                'onsite' => (string) ($row->onsite ?? ''),
                'newscan' => (string) ($row->newscan ?? '0'),
            ];
            $no--;
        }

        return $out;
    }

    private function isDownScanGroup(string $dtGroup): bool
    {
        return in_array($dtGroup, ['hos', 'fac'], true);
    }

    private function releaseTankAfterFactoryDrop(int $qrId, mixed $now): void
    {
        DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('qr_id', $qrId)
            ->whereIn('dt_group', ['car', 'hos'])
            ->update(['inactive' => 1, 'updated_at' => $now]);
    }

    /**
     * Bulk factory drop from visit unload — one row per transaction tank (idempotent).
     */
    public function recordFactoryDropFromVisit(
        int $transactionId,
        int $factoryId,
        int $qrId,
        int $updateBy,
    ): bool {
        if (! SchemaCache::hasTable('tb_tank_no_scan') || $transactionId < 1 || $factoryId < 1 || $qrId < 1) {
            return false;
        }

        if ($this->hasActiveFactoryDrop($transactionId, $factoryId, $qrId)) {
            return false;
        }

        $tank = DB::table('tb_tank_qrcde')
            ->where('id', $qrId)
            ->where('inactive', 0)
            ->first(['id', 'qrcode', 'tank_code', 'tank_weight']);
        if ($tank === null) {
            return false;
        }

        $qr = trim((string) ($tank->qrcode ?? $tank->tank_code ?? ''));
        if ($qr === '') {
            return false;
        }

        $now = now();
        $payload = [
            'inactive' => 0,
            'qr_id' => $qrId,
            'qr' => $qr,
            'tn_id' => $transactionId,
            'dt_group' => 'fac',
            'group_id' => $factoryId,
            'tank_weight' => $this->tanks->tankWeightOf($tank),
            'newscan' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (SchemaCache::hasColumn('tb_tank_no_scan', 'update_by') && $updateBy > 0) {
            $payload['update_by'] = $updateBy;
        }
        DB::table('tb_tank_no_scan')->insert($payload);

        $this->releaseTankAfterFactoryDrop($qrId, $now);

        return true;
    }

    private function hasActiveFactoryDrop(int $transactionId, int $factoryId, int $qrId): bool
    {
        return DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'fac')
            ->where('tn_id', $transactionId)
            ->where('group_id', $factoryId)
            ->where('qr_id', $qrId)
            ->exists();
    }

    private function assertTankOnTruckForHospitalDrop(int $qrId): ?string
    {
        if ($qrId < 1 || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 'ไม่พบถังในระบบ';
        }

        $onTruck = DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('qr_id', $qrId)
            ->exists();

        if (! $onTruck) {
            return 'ถังนี้ไม่อยู่ในรถ — สแกนถังขึ้นรถที่หน้าเช็คอินเตรียมงานก่อน';
        }

        return null;
    }
}
