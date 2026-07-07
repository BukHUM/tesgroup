<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Transaction;
use App\Services\TransactionPersonnelService;
use Illuminate\Support\Facades\DB;

class MobileTransactionEmpService
{
    public function __construct(
        private readonly MobileTransactionEmpEnvelopeCache $envelopeCache,
        private readonly TransactionPersonnelService $personnel = new TransactionPersonnelService,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input, int $updateBy): array
    {
        if (! SchemaCache::hasTable('tb_transaction_emp')) {
            return ['ok' => false, 'msg' => 'ระบบพนักงานยังไม่พร้อม'];
        }

        $tnId = (int) ($input['transection_id'] ?? $input['transaction_id'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $dtGroup = trim((string) ($input['dt_group'] ?? ''));

        if ($tnId <= 0 || $qrcode === '' || $dtGroup === '') {
            return ['ok' => false, 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $target = $this->resolveTarget($qrcode, $dtGroup);
        if ($target === null) {
            return ['ok' => false, 'msg' => 'ไม่พบคิวอาร์โค้ดในระบบ'];
        }

        if ($personnelViolation = $this->validatePersonnelAssignment($tnId, $dtGroup, (int) $target['qr_id'])) {
            return ['ok' => false, 'msg' => $personnelViolation];
        }

        if ($orderViolation = $this->validateScanOrder($tnId, $dtGroup)) {
            return ['ok' => false, 'msg' => $orderViolation];
        }

        $dup = DB::table('tb_transaction_emp')
            ->where('inactive', 0)
            ->where('tn_id', $tnId)
            ->where('dt_group', $dtGroup)
            ->where('qr', $qrcode)
            ->exists();
        if ($dup) {
            return ['ok' => false, 'msg' => 'สแกนซ้ำ'];
        }

        $now = now();
        DB::table('tb_transaction_emp')->insert([
            'inactive' => 0,
            'tn_id' => $tnId,
            'qr_id' => $target['qr_id'],
            'qr' => $qrcode,
            'dt_group' => $dtGroup,
            'latitude' => $input['latitude'] ?? null,
            'longitude' => $input['longitude'] ?? null,
            'chk_address' => $input['chk_address'] ?? null,
            'update_by' => $updateBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->envelopeCache->forget($tnId);

        return [
            'ok' => true,
            'dt_group' => $dtGroup,
            'qr_id' => $target['qr_id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $rowId, int $updateBy): array
    {
        if ($rowId <= 0) {
            return ['ok' => false, 'msg' => 'ไม่พบแถว'];
        }

        $tnId = (int) DB::table('tb_transaction_emp')->where('id', $rowId)->value('tn_id');

        DB::table('tb_transaction_emp')
            ->where('id', $rowId)
            ->update([
                'inactive' => 1,
                'update_by' => $updateBy,
                'updated_at' => now(),
            ]);

        $this->envelopeCache->forget($tnId);

        return ['ok' => true, 'envelope' => $this->envelope($tnId)];
    }

    /**
     * Full response for Flutter EmpScanController::fillData.
     *
     * @return array<string, mixed>
     */
    public function envelope(int $transactionId, int $actorId = 0): array
    {
        if ($transactionId > 0 && SchemaCache::hasTable('tb_transaction_emp')) {
            $seeded = $this->ensurePersonnelFromShift($transactionId, $actorId > 0 ? $actorId : 1);
            if ($seeded) {
                $this->envelopeCache->forget($transactionId);
            }
        }

        return $this->envelopeCache->remember($transactionId, fn () => $this->buildEnvelope($transactionId));
    }

    /**
     * Seed car / driver / workers from transaction plan (shift start) — idempotent.
     */
    public function ensurePersonnelFromShift(int $transactionId, int $actorId): bool
    {
        if ($transactionId <= 0 || ! SchemaCache::hasTable('tb_transaction_emp')) {
            return false;
        }

        $transaction = Transaction::query()->find($transactionId);
        if ($transaction === null) {
            return false;
        }

        $inserted = false;
        $now = now();

        $carId = (int) ($transaction->car_id ?? 0);
        if ($carId > 0) {
            $car = DB::table('tb_car')
                ->where('inactive', 0)
                ->where('id', $carId)
                ->first(['id', 'qrcode']);
            $carQr = trim((string) ($car->qrcode ?? ''));
            if ($car !== null && $carQr !== '') {
                $inserted = $this->insertEmpRowIfMissing(
                    $transactionId,
                    'car_no',
                    (int) $car->id,
                    $carQr,
                    $actorId,
                    $now,
                ) || $inserted;
            }
        }

        $driverId = $this->personnel->resolveDriverId($transaction);
        if ($driverId !== null && $driverId > 0) {
            $driverQr = $this->userQrcode($driverId);
            if ($driverQr !== null) {
                $inserted = $this->insertEmpRowIfMissing(
                    $transactionId,
                    'driver',
                    $driverId,
                    $driverQr,
                    $actorId,
                    $now,
                ) || $inserted;
            }
        }

        $workerIds = [];
        for ($seq = 1; $seq <= 5; $seq++) {
            $workerId = $this->personnel->resolveWorkerId($transaction, $seq);
            if ($workerId !== null && $workerId > 0) {
                $workerIds[$workerId] = true;
            }
        }

        foreach (array_keys($workerIds) as $workerId) {
            $workerQr = $this->userQrcode((int) $workerId);
            if ($workerQr === null) {
                continue;
            }
            $inserted = $this->insertEmpRowIfMissing(
                $transactionId,
                'worker',
                (int) $workerId,
                $workerQr,
                $actorId,
                $now,
            ) || $inserted;
        }

        return $inserted;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEnvelope(int $transactionId): array
    {
        $rows = [];
        if ($transactionId > 0 && SchemaCache::hasTable('tb_transaction_emp')) {
            $rows = DB::table('tb_transaction_emp as e')
                ->where('e.inactive', 0)
                ->where('e.tn_id', $transactionId)
                ->orderBy('e.id')
                ->get(['e.id', 'e.tn_id', 'e.qr_id', 'e.qr', 'e.dt_group', 'e.update_by', 'e.created_at']);
        }

        $data = [];
        $sort = 0;
        foreach ($rows as $row) {
            $sort++;
            $names = $this->displayNames($row->dt_group, (int) $row->qr_id, (string) $row->qr);
            $data[] = [
                'row_id' => (string) $row->id,
                'tn_id' => (string) $row->tn_id,
                'update_by' => (string) ($row->update_by ?? ''),
                'scan_date' => optional($row->created_at)->format('Y-m-d H:i:s') ?? '',
                'sort' => (string) $sort,
                'qr_id' => (string) $row->qr_id,
                'dt_group' => (string) $row->dt_group,
                'pre_name' => $names['pre_name'],
                'local_name' => $names['local_name'],
            ];
        }

        $signCount = (int) DB::table('tb_transaction_sign')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->count();

        $tankCount = (int) DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->count();

        $sumWg = (float) (DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->sum('tank_waste_weight') ?? 0);

        $tx = DB::table('tb_transaction as t')
            ->leftJoin('tb_car as c', 'c.id', '=', 't.car_id')
            ->leftJoin('tb_user as d', 'd.id', '=', 't.driver_id')
            ->where('t.id', $transactionId)
            ->first(['t.*', 'c.car_no', 'd.full_name as driver_name', 'd.phone as driver_phone']);

        $workers = $this->workerNames($transactionId);

        $signs = DB::table('tb_transaction_sign')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->get(['sign_type', 'sign_name']);

        $confirmationStatus = app(TransactionCustomerConfirmationService::class)
            ->statusForTransaction($transactionId);

        $signMap = ['tes' => '', 'hos' => '', 'fac' => ''];
        $signNameMap = ['tes' => '', 'hos' => '', 'fac' => ''];
        foreach ($signs as $s) {
            $type = strtolower((string) ($s->sign_type ?? ''));
            if (isset($signMap[$type])) {
                $signMap[$type] = 'Y';
                $signNameMap[$type] = (string) ($s->sign_name ?? '');
            }
        }

        return [
            'data' => $data,
            'sign' => $signCount,
            'tank' => $tankCount,
            'weight' => $sumWg,
            'car_no' => (string) ($tx->car_no ?? ''),
            'driver_name' => (string) ($tx->driver_name ?? ''),
            'driver_phone' => (string) ($tx->driver_phone ?? ''),
            'worker1_name' => $workers[0] ?? '',
            'worker2_name' => $workers[1] ?? '',
            'worker3_name' => $workers[2] ?? '',
            'worker4_name' => $workers[3] ?? '',
            'worker5_name' => $workers[4] ?? '',
            'tes_sign' => $signMap['tes'],
            'hos_sign' => $signMap['hos'],
            'fac_sign' => $signMap['fac'],
            'tes_sign_name' => $signNameMap['tes'],
            'hos_sign_name' => $signNameMap['hos'],
            'fac_sign_name' => $signNameMap['fac'],
            'customer_confirmation' => $confirmationStatus,
            'personnel_ready' => $this->personnelReadyFromData($data),
            'personnel_source' => 'shift',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     */
    private function personnelReadyFromData(array $data): bool
    {
        $hasCar = false;
        $hasDriver = false;
        $hasWorker = false;
        foreach ($data as $row) {
            $group = (string) ($row['dt_group'] ?? '');
            if ($group === 'car_no') {
                $hasCar = true;
            } elseif ($group === 'driver') {
                $hasDriver = true;
            } elseif ($group === 'worker') {
                $hasWorker = true;
            }
        }

        return $hasCar && $hasDriver && $hasWorker;
    }

    private function insertEmpRowIfMissing(
        int $transactionId,
        string $dtGroup,
        int $qrId,
        string $qr,
        int $actorId,
        $now,
    ): bool {
        $existsQuery = DB::table('tb_transaction_emp')
            ->where('inactive', 0)
            ->where('tn_id', $transactionId)
            ->where('dt_group', $dtGroup);

        if ($dtGroup === 'worker') {
            $existsQuery->where('qr_id', $qrId);
        }

        if ($existsQuery->exists()) {
            return false;
        }

        DB::table('tb_transaction_emp')->insert([
            'inactive' => 0,
            'tn_id' => $transactionId,
            'qr_id' => $qrId,
            'qr' => $qr,
            'dt_group' => $dtGroup,
            'update_by' => $actorId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return true;
    }

    private function userQrcode(int $userId): ?string
    {
        $user = DB::table('tb_user')
            ->where('inactive', 0)
            ->where('id', $userId)
            ->first(['qrcode']);

        if ($user === null) {
            return null;
        }

        $qr = trim((string) ($user->qrcode ?? ''));

        return $qr !== '' ? $qr : null;
    }

    private function validateScanOrder(int $transactionId, string $dtGroup): ?string
    {
        $group = strtolower(trim($dtGroup));
        if ($group === 'worker') {
            $hasDriver = DB::table('tb_transaction_emp')
                ->where('inactive', 0)
                ->where('tn_id', $transactionId)
                ->where('dt_group', 'driver')
                ->exists();
            if (! $hasDriver) {
                return 'กรุณาสแกนบัตรคนขับก่อนพนักงานเก็บขน';
            }
        }

        return null;
    }

    private function validatePersonnelAssignment(int $transactionId, string $dtGroup, int $scannedUserId): ?string
    {
        $group = strtolower(trim($dtGroup));
        if (! in_array($group, ['driver', 'worker'], true) || $scannedUserId < 1) {
            return null;
        }

        $transaction = Transaction::query()->find($transactionId);
        if ($transaction === null) {
            return 'ไม่พบรายการขนส่ง';
        }

        $driverId = $this->personnel->resolveDriverId($transaction);
        if ($group === 'driver') {
            if ($driverId === null || $driverId !== $scannedUserId) {
                return 'บัตรนี้ไม่ใช่คนขับของรายการขนส่งนี้ — สแกนบัตรคนขับที่ผูกในแผน';
            }

            return null;
        }

        for ($seq = 1; $seq <= 5; $seq++) {
            $workerId = $this->personnel->resolveWorkerId($transaction, $seq);
            if ($workerId !== null && $workerId === $scannedUserId) {
                return null;
            }
        }

        return 'พนักงานนี้ไม่ได้อยู่ในทีมของรายการขนส่งนี้ — สแกนได้เฉพาะทีมที่ผูกในแผน';
    }

    /**
     * @return array{qr_id: int}|null
     */
    private function resolveTarget(string $qrcode, string $dtGroup): ?array
    {
        if ($dtGroup === 'car_no') {
            $car = DB::table('tb_car')->where('inactive', 0)->where('qrcode', $qrcode)->first(['id']);
            if ($car) {
                return ['qr_id' => (int) $car->id];
            }
        }

        $user = DB::table('tb_user')
            ->where('inactive', 0)
            ->where('qrcode', $qrcode)
            ->whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->first(['id']);

        if ($user) {
            return ['qr_id' => (int) $user->id];
        }

        return null;
    }

    /**
     * @return array{pre_name: string, local_name: string}
     */
    private function displayNames(string $dtGroup, int $qrId, string $qr): array
    {
        if ($dtGroup === 'car_no') {
            $car = DB::table('tb_car')->where('id', $qrId)->first(['car_no']);

            return [
                'pre_name' => 'ทะเบียนรถ ',
                'local_name' => (string) ($car->car_no ?? $qr),
            ];
        }

        $user = DB::table('tb_user')->where('id', $qrId)->first(['full_name']);

        return [
            'pre_name' => '',
            'local_name' => (string) ($user->full_name ?? $qr),
        ];
    }

    /**
     * @return list<string>
     */
    private function workerNames(int $transactionId): array
    {
        if (! SchemaCache::hasTable('tb_transaction_worker')) {
            return [];
        }

        $rows = DB::table('tb_transaction_worker as w')
            ->join('tb_user as u', 'u.id', '=', 'w.user_id')
            ->where('w.transaction_id', $transactionId)
            ->where('w.inactive', 0)
            ->orderBy('w.seq')
            ->limit(5)
            ->pluck('u.full_name');

        return $rows->map(fn ($n) => (string) $n)->all();
    }
}
