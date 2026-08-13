<?php

namespace App\Services\Mobile;

use App\Models\Car;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionEditHistoryService;
use App\Services\TransactionPersonnelService;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfflineTransactionIngestService
{
    public function __construct(
        private readonly MobileBagWeighService $bagWeigh,
        private readonly MobileTankQrResolver $tanks,
        private readonly TransactionCollectionPhotoService $photos,
        private readonly TransactionPersonnelService $personnel,
        private readonly MobileHospitalBuiltListCache $listCache,
        private readonly MobileFactoryBuiltListCache $factoryListCache,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message?: string, http_status?: int, data?: array<string, mixed>}
     */
    public function create(array $input, int $actorId): array
    {
        $clientTxnId = $this->normalizeClientTxnId($input['client_txn_id'] ?? null);
        if ($clientTxnId === null) {
            return $this->fail('client_txn_id ต้องเป็น UUID v4', 422);
        }

        $existing = $this->findByClientId($clientTxnId);
        if ($existing !== null) {
            return $this->ok($this->createResponseData($existing));
        }

        $hospitalId = (int) ($input['hospital_id'] ?? 0);
        $factoryId = (int) ($input['factory_id'] ?? 0);
        $driverId = (int) ($input['driver_id'] ?? 0);
        $wasteTypeId = (int) ($input['waste_type_id'] ?? 0);
        $docDate = trim((string) ($input['doc_date'] ?? ''));
        $tankcar = strtoupper(trim((string) ($input['tankcar'] ?? 'Y')));
        if (! in_array($tankcar, ['N', 'Y', 'X'], true)) {
            $tankcar = 'Y';
        }

        if ($hospitalId <= 0 || $factoryId <= 0 || $driverId <= 0 || $wasteTypeId <= 0 || $docDate === '') {
            return $this->fail('ข้อมูลหัวรายการไม่ครบ', 422);
        }

        $hospital = DB::table('tb_hospital')->where('id', $hospitalId)->where('inactive', 0)->first();
        if ($hospital === null) {
            return $this->fail('ไม่พบโรงพยาบาล', 422);
        }
        if (DB::table('tb_factory')->where('id', $factoryId)->where('inactive', 0)->doesntExist()) {
            return $this->fail('ไม่พบศูนย์กำจัด', 422);
        }
        if (DB::table('tb_user')->where('id', $driverId)->where('inactive', 0)->doesntExist()) {
            return $this->fail('ไม่พบคนขับ', 422);
        }

        $routeParentZoneId = (int) ($input['route_parent_zone_id'] ?? 0);
        if ($routeParentZoneId <= 0) {
            $routeParentZoneId = (int) ($hospital->parent_zone_id ?? 0);
        }

        $carId = Car::resolveTransactionCarId($input['car_id'] ?? null);
        $qty = max(0, (int) ($input['qty'] ?? 0));
        $isEmergency = filter_var($input['is_emergency_origin'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $now = now();
        $timeIn = $this->normalizeTime($input['time_in'] ?? null) ?? $now->format('H:i');

        $transaction = DB::transaction(function () use (
            $clientTxnId,
            $hospitalId,
            $factoryId,
            $driverId,
            $carId,
            $wasteTypeId,
            $docDate,
            $tankcar,
            $qty,
            $isEmergency,
            $routeParentZoneId,
            $timeIn,
            $actorId,
            $input,
        ) {
            $transaction = Transaction::query()->create([
                'inactive' => 0,
                'doc_date' => $docDate,
                'ref_no' => null,
                'hospital_id' => $hospitalId,
                'route_parent_zone_id' => $routeParentZoneId > 0 ? $routeParentZoneId : null,
                'factory_id' => $factoryId,
                'driver_id' => $driverId,
                'car_id' => $carId,
                'waste_type_id' => $wasteTypeId,
                'note' => trim((string) ($input['note'] ?? '')) ?: null,
                'created_by' => $actorId > 0 ? $actorId : $driverId,
                'time_in' => $timeIn,
                'time_out' => $this->normalizeTime($input['time_out'] ?? null),
                'tankcar' => $tankcar,
                'qty' => $qty,
                'offline_client_id' => $clientTxnId,
                'offline_synced_at' => null,
                'sync_status' => OfflineTransactionSyncStatus::PENDING,
                'is_emergency_origin' => $isEmergency ? 1 : 0,
                'update_by' => $actorId > 0 ? $actorId : null,
            ]);

            $workers = $this->normalizeWorkers($input['workers'] ?? []);
            $this->personnel->persistPersonnel((int) $transaction->id, $driverId, $workers);

            return $transaction->fresh();
        });

        return $this->ok($this->createResponseData($transaction));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message?: string, http_status?: int, data?: array<string, mixed>}
     */
    public function saveWeights(string $clientTxnId, array $input, int $actorId): array
    {
        $transaction = $this->requireWritableTransaction($clientTxnId);
        if (isset($transaction['ok']) && $transaction['ok'] === false) {
            return $transaction;
        }
        /** @var Transaction $transaction */
        if (filter_var($input['bag_mode'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $result = $this->bagWeigh->save(
                $transaction,
                (int) ($input['bag_count'] ?? 0),
                (float) ($input['total_weight_kg'] ?? 0),
                $actorId,
                $input,
                replaceExisting: true,
            );
            if (! ($result['ok'] ?? false)) {
                return $this->fail((string) ($result['message'] ?? 'บันทึกน้ำหนักไม่สำเร็จ'), 422);
            }

            $this->touchSyncMetadata($transaction, $actorId);

            return $this->ok([
                'server_transaction_id' => (int) $transaction->id,
                'sync_status' => $this->currentSyncStatus($transaction),
                'lines_count' => count($result['data'] ?? []),
            ]);
        }

        $lines = $input['lines'] ?? [];
        if (! is_array($lines) || $lines === []) {
            return $this->fail('กรุณาส่ง lines หรือ bag_mode', 422);
        }

        $wasteTypeId = (int) ($transaction->waste_type_id ?? 0);
        if ($wasteTypeId <= 0) {
            return $this->fail('รายการไม่มีประเภทขยะ', 422);
        }

        $prepared = [];
        foreach ($lines as $index => $line) {
            if (! is_array($line)) {
                return $this->fail('รูปแบบ lines ไม่ถูกต้อง', 422);
            }
            $qrcode = trim((string) ($line['qrcode'] ?? ''));
            if ($qrcode === '') {
                return $this->fail('กรุณาระบุ qrcode ในแถวที่ '.($index + 1), 422);
            }
            $tank = $this->tanks->findActiveByQrcode($qrcode);
            if ($tank === null) {
                return $this->fail('ไม่พบถัง '.$qrcode.' ในระบบ', 422);
            }

            $tankWeight = round((float) ($line['tank_weight'] ?? $this->tanks->tankWeightOf($tank)), 2);
            $wasteWeight = round((float) ($line['waste_weight'] ?? 0), 2);
            $tankWasteWeight = round((float) ($line['tank_waste_weight'] ?? ($tankWeight + $wasteWeight)), 2);
            $isScan = strtoupper((string) ($line['is_scan'] ?? 'Y')) === 'Y' ? 'Y' : 'N';

            $prepared[] = [
                'waste_type_id' => $wasteTypeId,
                'qr_id' => (int) $tank->id,
                'qrcode' => $qrcode,
                'tank_weight' => $tankWeight,
                'waste_weight' => $wasteWeight,
                'tank_waste_weight' => $tankWasteWeight,
                'is_scan' => $isScan,
            ];
        }

        $transactionId = (int) $transaction->id;
        $now = now();

        $history = app(TransactionEditHistoryService::class);
        $beforeRows = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->get();
        $before = $history->sumDetailWeightsFromRows($beforeRows);
        $hadExistingWeights = ($before['sum_gross'] ?? 0) > 0.001 || ($before['sum_waste'] ?? 0) > 0.001;

        DB::transaction(function () use ($transactionId, $prepared, $actorId, $now): void {
            DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->update([
                    'inactive' => 1,
                    'delete_at' => $now,
                    'update_by' => $actorId,
                    'updated_at' => $now,
                ]);

            foreach ($prepared as $seq => $line) {
                $row = [
                    'transaction_id' => $transactionId,
                    'inactive' => 0,
                    'seq' => $seq + 1,
                    'waste_type_id' => $line['waste_type_id'],
                    'qr_id' => $line['qr_id'],
                    'tank_weight' => $line['tank_weight'],
                    'waste_weight' => $line['waste_weight'],
                    'tank_waste_weight' => $line['tank_waste_weight'],
                    'is_scan' => $line['is_scan'],
                    'update_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($this->dtlHasQrcodeColumn()) {
                    $row['qrcode'] = $line['qrcode'];
                }
                DB::table('tb_transaction_dtl')->insert($row);
            }
        });

        if ($hadExistingWeights) {
            $after = $history->sumDetailWeightsFromRows($prepared);
            $history->recordWeightEdit($transaction, $before, $after, $actorId);
        }

        $this->listCache->forgetForUser($actorId);
        $gateUser = User::query()->find($actorId);
        $this->factoryListCache->forget($gateUser instanceof User ? $gateUser : null);
        $this->touchSyncMetadata($transaction, $actorId);

        return $this->ok([
            'server_transaction_id' => $transactionId,
            'sync_status' => $this->currentSyncStatus($transaction->fresh()),
            'lines_count' => count($prepared),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message?: string, http_status?: int, data?: array<string, mixed>}
     */
    public function savePhoto(string $clientTxnId, array $input, int $actorId): array
    {
        $transaction = $this->requireWritableTransaction($clientTxnId);
        if (isset($transaction['ok']) && $transaction['ok'] === false) {
            return $transaction;
        }
        /** @var Transaction $transaction */
        $result = $this->photos->saveFromBase64($transaction, $input, $actorId);
        if (! ($result['ok'] ?? false)) {
            return $this->fail((string) ($result['message'] ?? 'บันทึกรูปไม่สำเร็จ'), 422);
        }

        $this->touchSyncMetadata($transaction, $actorId);

        return $this->ok([
            'photo_id' => (int) (($result['photo']['id'] ?? 0)),
            'server_transaction_id' => (int) $transaction->id,
            'sync_status' => $this->currentSyncStatus($transaction->fresh()),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message?: string, http_status?: int, data?: array<string, mixed>}
     */
    public function saveSignature(string $clientTxnId, array $input, int $actorId): array
    {
        $transaction = $this->requireWritableTransaction($clientTxnId);
        if (isset($transaction['ok']) && $transaction['ok'] === false) {
            return $transaction;
        }
        /** @var Transaction $transaction */
        $signImage = trim((string) ($input['sign_image'] ?? $input['base64'] ?? ''));
        $signName = trim((string) ($input['sign_name'] ?? ''));
        $signTypeRaw = $input['sign_type'] ?? '';
        $signType = is_string($signTypeRaw) ? strtolower(trim($signTypeRaw)) : '';
        $allowed = ['tes', 'hos', 'fac'];
        if (! in_array($signType, $allowed, true)) {
            return $this->fail('sign_type ต้องเป็น tes, hos หรือ fac', 422);
        }

        $signModes = app(MobileSignModeService::class);
        $isAuto = ($input['auto_confirm'] ?? false) === true
            || $signImage === MobileSignModeService::AUTO_SIGN_IMAGE_PLACEHOLDER;

        if ($isAuto) {
            if (! in_array($signType, ['tes', 'fac'], true)) {
                return $this->fail('auto-confirm รองรับเฉพาะ tes หรือ fac', 422);
            }
            $expectedMode = $signType === 'fac' ? $signModes->facMode() : $signModes->tesMode();
            if ($expectedMode !== MobileSignModeService::MODE_NONE) {
                return $this->fail('ระบบไม่ได้ตั้งโหมดไม่ต้องลงชื่อสำหรับจุดนี้', 422);
            }
            if ($signName === '' && $actorId > 0) {
                $user = User::query()->find($actorId);
                $signName = trim((string) ($user?->full_name ?? $user?->uname ?? 'ผู้ใช้แอป'));
            }
            $signImage = MobileSignModeService::AUTO_SIGN_IMAGE_PLACEHOLDER;
        }

        if ($signImage === '' || $signName === '') {
            return $this->fail('กรุณาระบุ base64 และ sign_name', 422);
        }

        $transactionId = (int) $transaction->id;
        $now = now();
        $payload = [
            'sign_name' => $signName,
            'sign_image' => $signImage,
            'latitude' => $input['latitude'] ?? null,
            'longitude' => $input['longitude'] ?? null,
            'chk_address' => $input['chk_address'] ?? null,
            'inactive' => 0,
            'sign_type' => $signType,
            'update_by' => $actorId > 0 ? $actorId : 1,
            'updated_at' => $now,
        ];

        $signatureId = DB::transaction(function () use ($transactionId, $signType, $payload, $now) {
            $existing = DB::table('tb_transaction_sign')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->where('sign_type', $signType)
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                DB::table('tb_transaction_sign')->where('id', $existing->id)->update($payload);

                return (int) $existing->id;
            }

            $nextSeq = (int) (DB::table('tb_transaction_sign')->where('transaction_id', $transactionId)->max('seq') ?? 0) + 1;

            return (int) DB::table('tb_transaction_sign')->insertGetId(array_merge($payload, [
                'transaction_id' => $transactionId,
                'seq' => $nextSeq,
                'created_at' => $now,
            ]));
        });

        if ($signType === 'hos') {
            app(TransactionCustomerConfirmationService::class)
                ->markConfirmedFromSignature($transaction, $actorId);
        }

        if ($signType === 'fac') {
            app(MobileTransactionSignatureService::class)
                ->applyFacCompletion($transaction, $actorId);
        }

        if ($actorId > 0) {
            $this->listCache->forgetForUser($actorId);
            $gateUser = User::query()->find($actorId);
            $this->factoryListCache->forget($gateUser instanceof User ? $gateUser : null);
        }

        $this->touchSyncMetadata($transaction, $actorId);

        return $this->ok([
            'signature_id' => $signatureId,
            'sign_type' => $signType,
            'server_transaction_id' => $transactionId,
            'sync_status' => $this->currentSyncStatus($transaction->fresh()),
        ]);
    }

    public function findByClientId(string $clientTxnId): ?Transaction
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'offline_client_id')) {
            return null;
        }

        return Transaction::query()
            ->where('offline_client_id', $clientTxnId)
            ->where('inactive', 0)
            ->first();
    }

    /**
     * @return Transaction|array{ok: false, message: string, http_status: int}
     */
    private function requireWritableTransaction(string $clientTxnId): Transaction|array
    {
        $normalized = $this->normalizeClientTxnId($clientTxnId);
        if ($normalized === null) {
            return $this->fail('client_txn_id ไม่ถูกต้อง', 422);
        }

        $transaction = $this->findByClientId($normalized);
        if ($transaction === null) {
            return $this->fail('ไม่พบรายการ offline — ส่ง create ก่อน', 404);
        }

        if ((int) ($transaction->merged_into_transaction_id ?? 0) > 0) {
            return $this->fail('รายการถูกรวมหรือแก้ไขบนระบบแล้ว — ติดต่อออฟฟิศ', 409);
        }

        if ($this->currentSyncStatus($transaction) === OfflineTransactionSyncStatus::SYNCED
            && $this->hasPortalMutationConflict($transaction)) {
            return $this->fail('รายการถูกแก้ไขบนระบบแล้ว — ติดต่อออฟฟิศ', 409);
        }

        return $transaction;
    }

    private function hasPortalMutationConflict(Transaction $transaction): bool
    {
        if ($transaction->customer_confirmed_at !== null) {
            return true;
        }

        return (int) ($transaction->completed_at ? 1 : 0) === 1;
    }

    private function touchSyncMetadata(Transaction $transaction, int $actorId): void
    {
        $fresh = $transaction->fresh();
        if (! $fresh instanceof Transaction) {
            return;
        }

        $updates = [
            'updated_at' => now(),
        ];
        if ($actorId > 0 && SchemaCache::hasColumn('tb_transaction', 'update_by')) {
            $updates['update_by'] = $actorId;
        }

        if ($this->isReadyToMarkSynced($fresh)) {
            $updates['sync_status'] = OfflineTransactionSyncStatus::SYNCED;
            $updates['offline_synced_at'] = now();
        } elseif (SchemaCache::hasColumn('tb_transaction', 'sync_status')) {
            $updates['sync_status'] = OfflineTransactionSyncStatus::PENDING;
        }

        DB::table('tb_transaction')->where('id', $fresh->id)->update($updates);
    }

    private function isReadyToMarkSynced(Transaction $transaction): bool
    {
        $transactionId = (int) $transaction->id;
        $hasWeights = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->exists();
        if (! $hasWeights) {
            return false;
        }

        if (! $this->photos->hasRequiredPhotos($transactionId)) {
            return false;
        }

        return DB::table('tb_transaction_sign')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->where('sign_type', 'tes')
            ->exists();
    }

    private function currentSyncStatus(Transaction $transaction): string
    {
        $status = trim((string) ($transaction->sync_status ?? ''));
        if ($status !== '' && in_array($status, OfflineTransactionSyncStatus::all(), true)) {
            return $status;
        }

        return OfflineTransactionSyncStatus::PENDING;
    }

    /**
     * @return array<string, mixed>
     */
    private function createResponseData(Transaction $transaction): array
    {
        return [
            'client_txn_id' => (string) ($transaction->offline_client_id ?? ''),
            'server_transaction_id' => (int) $transaction->id,
            'sync_status' => $this->currentSyncStatus($transaction),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function normalizeWorkers(mixed $workers): array
    {
        if (! is_array($workers)) {
            return [];
        }

        $normalized = [];
        foreach ($workers as $seq => $userId) {
            $seq = (int) $seq;
            $userId = (int) $userId;
            if ($seq >= 1 && $seq <= 5 && $userId > 0) {
                $normalized[$seq] = $userId;
            }
        }

        return $normalized;
    }

    private function normalizeClientTxnId(mixed $value): ?string
    {
        $id = strtolower(trim((string) ($value ?? '')));
        if ($id === '' || ! Str::isUuid($id)) {
            return null;
        }

        return $id;
    }

    private function normalizeTime(mixed $value): ?string
    {
        $time = trim((string) ($value ?? ''));
        if ($time === '') {
            return null;
        }
        if (preg_match('/^\d{2}:\d{2}$/', $time) === 1) {
            return $time;
        }
        if (preg_match('/^\d{4}$/', $time) === 1) {
            return substr($time, 0, 2).':'.substr($time, 2, 2);
        }

        return null;
    }

    private function dtlHasQrcodeColumn(): bool
    {
        return SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: true, data: array<string, mixed>}
     */
    private function ok(array $data): array
    {
        return ['ok' => true, 'data' => $data];
    }

    /**
     * @return array{ok: false, message: string, http_status: int}
     */
    private function fail(string $message, int $httpStatus): array
    {
        return ['ok' => false, 'message' => $message, 'http_status' => $httpStatus];
    }
}
