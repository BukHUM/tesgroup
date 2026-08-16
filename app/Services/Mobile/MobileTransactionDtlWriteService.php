<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Services\TransactionEditHistoryService;
use App\Support\GeoMaps;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MobileTransactionDtlWriteService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
        private readonly MobileHospitalBuiltListCache $listCache,
        private readonly MobileFactoryBuiltListCache $factoryListCache,
        private readonly MobileTankDownScanGuard $downScanGuard,
        private readonly MobileTankHospitalGuard $hospitalGuard,
        private readonly MobileRemoteConfigService $remoteConfig,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function save(array $input, int $updateBy): array
    {
        $transactionId = (int) ($input['transaction_id'] ?? $input['transection_id'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $gross = (float) ($input['weight'] ?? 0);
        $wasteTypeId = (int) ($input['waste_type_id'] ?? 0);
        $isScan = strtoupper((string) ($input['is_scan'] ?? 'Y')) === 'Y' ? 'Y' : 'N';

        if ($transactionId <= 0 || $qrcode === '' || $wasteTypeId <= 0) {
            return ['ok' => false, 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $tx = DB::table('tb_transaction')->where('id', $transactionId)->where('inactive', 0)->first();
        if (! $tx) {
            return ['ok' => false, 'msg' => 'ไม่พบรายการขนส่ง'];
        }

        $tank = $this->tanks->findActiveByQrcode($qrcode);
        if ($tank === null && TransactionCollectionMode::isBagDetailQrcode($qrcode)) {
            $tank = $this->tanks->ensureActiveVirtualBagTank();
        }
        $demoFallback = false;
        if ($tank === null) {
            $gateUserForDemo = SchemaCache::hasTable('tb_user') ? User::query()->find($updateBy) : null;
            $allowDemo = $this->remoteConfig->isDemoModeEnabled()
                || ($gateUserForDemo instanceof User
                    && ($this->remoteConfig->shouldBypassHardwareScanForUser($gateUserForDemo)
                        || $this->remoteConfig->shouldBypassTankQrForUser($gateUserForDemo)
                        || $this->remoteConfig->skipHospitalTankQrCheckForUser($gateUserForDemo)));
            if ($allowDemo) {
                $txHospitalId = (int) ($tx->hospital_id ?? 0);
                $tank = $this->tanks->pickActiveForDemo(
                    $gateUserForDemo instanceof User ? $gateUserForDemo : null,
                    $txHospitalId > 0 ? $txHospitalId : null,
                );
                $demoFallback = $tank !== null;
            }
        }
        if ($tank === null) {
            $this->logWeighReject('tank_not_found', $transactionId, $qrcode, $updateBy);

            return ['ok' => false, 'msg' => 'ไม่พบถังในระบบ'];
        }

        $txHospitalId = (int) ($tx->hospital_id ?? 0);
        $gateUser = SchemaCache::hasTable('tb_user') ? User::query()->find($updateBy) : null;
        $skipHospitalChecks = $gateUser instanceof User
            ? $this->remoteConfig->skipHospitalTankQrCheckForUser($gateUser)
            : $this->remoteConfig->skipHospitalTankQrCheck();
        // Demo remapped QR ไปถังจริง — ข้ามตรวจโรงพยาบาลของถังที่สุ่มมา
        if ($demoFallback) {
            $skipHospitalChecks = true;
            $qrcode = trim((string) ($tank->qrcode ?? $tank->tank_code ?? $qrcode));
        }
        if ($txHospitalId > 0 && ! $skipHospitalChecks) {
            $hosMsg = $this->hospitalGuard->assertMatchesHospitalForDownScan(
                $gateUser,
                $tank,
                $txHospitalId,
            );
            if ($hosMsg !== null) {
                $this->logWeighReject('hospital_mismatch', $transactionId, $qrcode, $updateBy, [
                    'hospital_id' => $txHospitalId,
                    'tank_hospital_id' => (int) ($tank->hospital_id ?? 0),
                    'message' => $hosMsg,
                ]);

                return ['ok' => false, 'msg' => $hosMsg];
            }
        }

        $blockMsg = $this->downScanGuard->assertQrAvailableForWeighing(
            (int) $tank->id,
            $qrcode,
            $transactionId,
        );
        if ($blockMsg !== null) {
            $this->logWeighReject('tank_unavailable', $transactionId, $qrcode, $updateBy, [
                'message' => $blockMsg,
            ]);

            return ['ok' => false, 'msg' => $blockMsg];
        }

        $emptyWeight = $this->tanks->tankWeightOf($tank);
        $wasteWeight = max(0, round($gross - $emptyWeight, 2));
        $tankWasteWeight = round($gross, 2);
        $now = now();

        $seq = (int) DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->max('seq') + 1;

        $coords = GeoMaps::fromInput($input);
        $geoColumns = [];
        if ($coords !== null) {
            if (SchemaCache::hasColumn('tb_transaction_dtl', 'latitude')) {
                $geoColumns['latitude'] = (string) $coords['lat'];
            }
            if (SchemaCache::hasColumn('tb_transaction_dtl', 'longitude')) {
                $geoColumns['longitude'] = (string) $coords['lng'];
            }
        }

        $id = DB::table('tb_transaction_dtl')->insertGetId(array_merge([
            'transaction_id' => $transactionId,
            'inactive' => 0,
            'seq' => $seq,
            'waste_type_id' => $wasteTypeId,
            'qr_id' => (int) $tank->id,
            'tank_weight' => $emptyWeight,
            'waste_weight' => $wasteWeight,
            'tank_waste_weight' => $tankWasteWeight,
            'is_scan' => $isScan,
            'update_by' => $updateBy,
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->dtlHasQrcodeColumn() ? ['qrcode' => $qrcode] : [], $geoColumns));

        $this->listCache->forgetForUser($updateBy);
        $gateUser = User::query()->find($updateBy);
        $this->factoryListCache->forget($gateUser instanceof User ? $gateUser : null);

        return [
            'ok' => true,
            'id' => $id,
            'transaction_id' => $transactionId,
            'seq' => $seq,
            'waste_type_id' => $wasteTypeId,
            'qr_id' => (int) $tank->id,
            'tank_weight' => $emptyWeight,
            'waste_weight' => $wasteWeight,
            'tank_waste_weight' => $tankWasteWeight,
            'qrcode' => $qrcode,
            'id_tank_no_scan' => 0,
            'data' => $this->listRows($transactionId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(array $input, int $updateBy): array
    {
        $transactionId = (int) ($input['transaction_id'] ?? $input['transection_id'] ?? 0);
        $seq = (int) ($input['seq'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));

        if ($transactionId <= 0) {
            return ['ok' => false, 'msg' => 'ไม่พบรายการ'];
        }

        $history = app(TransactionEditHistoryService::class);
        $beforeRows = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->get();
        $before = $history->sumDetailWeightsFromRows($beforeRows);

        $q = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0);

        if ($seq > 0) {
            $q->where('seq', $seq);
        }
        if ($qrcode !== '') {
            $q->where(function ($w) use ($qrcode) {
                if ($this->dtlHasQrcodeColumn()) {
                    $w->where('qrcode', $qrcode)->orWhereIn('qr_id', function ($sub) use ($qrcode) {
                        $sub->select('id')->from('tb_tank_qrcde')
                            ->where('inactive', 0)
                            ->where(function ($t) use ($qrcode) {
                                $t->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
                            });
                    });
                } else {
                    $w->whereIn('qr_id', function ($sub) use ($qrcode) {
                        $sub->select('id')->from('tb_tank_qrcde')
                            ->where('inactive', 0)
                            ->where(function ($t) use ($qrcode) {
                                $t->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
                            });
                    });
                }
            });
        }

        $now = now();
        $q->update([
            'inactive' => 1,
            'delete_at' => $now,
            'update_by' => $updateBy,
            'updated_at' => $now,
        ]);

        $afterRows = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->get();
        $after = $history->sumDetailWeightsFromRows($afterRows);
        if (($before['sum_gross'] ?? 0) > 0.001 || ($before['sum_waste'] ?? 0) > 0.001) {
            $tx = \App\Models\Transaction::query()->find($transactionId);
            if ($tx !== null) {
                $history->recordWeightEdit($tx, $before, $after, $updateBy);
            }
        }

        $this->listCache->forgetForUser($updateBy);
        $gateUser = User::query()->find($updateBy);
        $this->factoryListCache->forget($gateUser instanceof User ? $gateUser : null);

        return ['ok' => true, 'data' => $this->listRows($transactionId)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRows(int $transactionId): array
    {
        $hasScan = SchemaCache::hasTable('tb_tank_no_scan');

        $scanSql = $hasScan
            ? '(SELECT s.id FROM tb_tank_no_scan s WHERE s.inactive = 0 AND s.tn_id = d.transaction_id AND s.qr_id = d.qr_id ORDER BY s.id DESC LIMIT 1)'
            : '0';

        $tankcarSql = $hasScan
            ? "CASE WHEN EXISTS (
                SELECT 1 FROM tb_tank_no_scan s
                WHERE s.inactive = 0 AND s.tn_id = d.transaction_id AND s.qr_id = d.qr_id AND s.dt_group = 'car'
            ) THEN 1 ELSE 0 END"
            : '0';

        $qrcodeSql = $this->qrcodeSelectExpression();

        $rows = DB::select("
            SELECT
                d.id,
                d.transaction_id AS transection_id,
                d.seq,
                d.waste_type_id,
                d.qr_id AS tank_id,
                d.tank_weight,
                d.waste_weight,
                d.tank_waste_weight,
                {$qrcodeSql},
                {$scanSql} AS id_tank_no_scan,
                '' AS moveto,
                {$tankcarSql} AS tankcar
            FROM tb_transaction_dtl d
            LEFT JOIN tb_tank_qrcde t ON t.id = d.qr_id AND t.inactive = 0
            WHERE d.transaction_id = ? AND d.inactive = 0
            ORDER BY d.seq, d.id
        ", [$transactionId]);

        return array_map(fn ($r) => (array) $r, $rows);
    }

    /**
     * Legacy envelope fields for POST api/transectiondtl/get (แอปเทียบ tn_tankcar / tank_hos).
     *
     * @return array{
     *   tn_tankcar: string,
     *   sign: int,
     *   tank_hos: list<array<string, mixed>>,
     *   tank_car: list<array<string, mixed>>,
     *   qrcode_can_over: mixed
     * }
     */
    public function listMeta(int $transactionId, MobileTankNoScanService $tankNoScan): array
    {
        $tnTankcar = 'Y';
        $hospitalId = 0;
        $carId = 0;

        if ($transactionId > 0 && SchemaCache::hasTable('tb_transaction')) {
            $tx = DB::table('tb_transaction')
                ->where('id', $transactionId)
                ->where('inactive', 0)
                ->first(['tankcar', 'hospital_id', 'car_id']);
            if ($tx !== null) {
                $raw = strtoupper(trim((string) ($tx->tankcar ?? 'Y')));
                $tnTankcar = in_array($raw, ['Y', 'N', 'X'], true) ? $raw : 'Y';
                $hospitalId = (int) ($tx->hospital_id ?? 0);
                $carId = (int) ($tx->car_id ?? 0);
            }
        }

        $sign = 0;
        if ($transactionId > 0 && SchemaCache::hasTable('tb_transaction_sign')) {
            $q = DB::table('tb_transaction_sign')->where('transaction_id', $transactionId);
            if (SchemaCache::hasColumn('tb_transaction_sign', 'inactive')) {
                $q->where('inactive', 0);
            }
            $sign = (int) $q->count();
        }

        $tankHos = [];
        $tankCar = [];
        if ($transactionId > 0 && SchemaCache::hasTable('tb_tank_no_scan')) {
            $tankHos = $tankNoScan->binListForChange($transactionId, 'hos', $hospitalId);
            $tankCar = $tankNoScan->binListForChange($transactionId, 'car', $carId);
        }

        return [
            'tn_tankcar' => $tnTankcar,
            'sign' => $sign,
            'tank_hos' => $tankHos,
            'tank_car' => $tankCar,
            'qrcode_can_over' => null,
        ];
    }

    private function dtlHasQrcodeColumn(): bool
    {
        return SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode');
    }

    private function qrcodeSelectExpression(): string
    {
        if ($this->dtlHasQrcodeColumn()) {
            return "COALESCE(NULLIF(d.qrcode, ''), t.qrcode, t.tank_code, '') AS qrcode";
        }

        return "COALESCE(t.qrcode, t.tank_code, '') AS qrcode";
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function logWeighReject(
        string $code,
        int $transactionId,
        string $qrcode,
        int $updateBy,
        array $context = [],
    ): void {
        Log::channel('mobile_app')->warning('[WEIGH] save_rejected', array_merge([
            'code' => $code,
            'transaction_id' => $transactionId,
            'qrcode' => $qrcode,
            'user_id' => $updateBy,
            'skip_hospital_tank_qr_check' => $this->remoteConfig->skipHospitalTankQrCheck(),
        ], $context));
    }
}
