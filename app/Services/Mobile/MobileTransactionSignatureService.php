<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionCollectionStatusService;
use Illuminate\Support\Facades\DB;

class MobileTransactionSignatureService
{
    public function __construct(
        private readonly MobileSignModeService $signModes,
        private readonly TransactionCustomerConfirmationService $customerConfirmation,
    ) {}

    /**
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function saveFromRequest(
        Transaction $transaction,
        string $signType,
        string $signName,
        string $signImage,
        int $actorId,
        ?string $latitude = null,
        ?string $longitude = null,
        ?string $chkAddress = null,
    ): array {
        $allowed = ['tes', 'hos', 'fac'];
        if (! in_array($signType, $allowed, true)) {
            return ['ok' => false, 'message' => 'sign_type ไม่ถูกต้อง'];
        }

        if ($signName === '' || $signImage === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุ sign_name และ sign_image'];
        }

        if ($signType === 'hos') {
            $transaction->loadMissing('hospital:id,customer_sign_mode,inactive');
            if ($this->signModes->customerModeForHospital($transaction->hospital) !== MobileSignModeService::MODE_SIGNATURE) {
                return ['ok' => false, 'message' => 'โรงพยาบาลนี้ไม่ได้ตั้งให้ลูกค้าลงลายเซ็น'];
            }
            $alreadyConfirmed = ($this->customerConfirmation->statusForTransaction((int) $transaction->id)['confirmed'] ?? false) === true;
            if (! $alreadyConfirmed
                && ! $this->customerConfirmation->hasRecentSignaturePinVerification((int) $transaction->id)) {
                return ['ok' => false, 'message' => 'ต้องให้ลูกค้าใส่ PIN ก่อนลงลายเซ็น'];
            }
        }

        if ($signType === 'tes' && $this->signModes->tesMode() !== MobileSignModeService::MODE_SIGNATURE) {
            return ['ok' => false, 'message' => 'ระบบไม่ได้ตั้งให้พนักงาน TES ลงลายเซ็น'];
        }

        if ($signType === 'fac' && $this->signModes->facMode() !== MobileSignModeService::MODE_SIGNATURE) {
            return ['ok' => false, 'message' => 'ระบบไม่ได้ตั้งให้โรงกำจัดลงลายเซ็น'];
        }

        $signatureId = $this->upsertSignature(
            (int) $transaction->id,
            $signType,
            $signName,
            $signImage,
            $actorId,
            $latitude,
            $longitude,
            $chkAddress,
        );

        if ($signType === 'hos') {
            $this->customerConfirmation->markConfirmedFromSignature($transaction, $actorId);
        }

        if ($signType === 'fac') {
            $this->applyFacCompletion($transaction, $actorId);
        }

        return [
            'ok' => true,
            'message' => 'บันทึกลายเซ็นเรียบร้อย',
            'data' => [
                'signature_id' => $signatureId,
                'transaction_id' => (int) $transaction->id,
                'status' => $signType === 'fac' ? 'completed' : 'signed',
            ],
        ];
    }

    /**
     * @return array{ok: bool, message: string, data?: array<string, mixed>}
     */
    public function autoConfirm(Transaction $transaction, string $signType, User $user): array
    {
        $allowed = ['tes', 'fac'];
        if (! in_array($signType, $allowed, true)) {
            return ['ok' => false, 'message' => 'sign_type ไม่รองรับ auto-confirm'];
        }

        $expectedMode = $signType === 'fac'
            ? $this->signModes->facMode()
            : $this->signModes->tesMode();

        if ($expectedMode !== MobileSignModeService::MODE_NONE) {
            return ['ok' => false, 'message' => 'ระบบไม่ได้ตั้งโหมดไม่ต้องลงชื่อสำหรับจุดนี้'];
        }

        $signName = trim((string) ($user->full_name ?? ''));
        if ($signName === '') {
            $signName = trim((string) ($user->uname ?? 'ผู้ใช้แอป'));
        }

        $signatureId = $this->upsertSignature(
            (int) $transaction->id,
            $signType,
            $signName,
            MobileSignModeService::AUTO_SIGN_IMAGE_PLACEHOLDER,
            (int) $user->id,
        );

        if ($signType === 'fac') {
            $this->applyFacCompletion($transaction, (int) $user->id);
        }

        return [
            'ok' => true,
            'message' => 'ยืนยันด้วยบัญชีผู้ใช้เรียบร้อย',
            'data' => [
                'signature_id' => $signatureId,
                'transaction_id' => (int) $transaction->id,
                'sign_name' => $signName,
                'status' => $signType === 'fac' ? 'completed' : 'signed',
            ],
        ];
    }

    public function upsertSignature(
        int $transactionId,
        string $signType,
        string $signName,
        string $signImage,
        int $actorId,
        ?string $latitude = null,
        ?string $longitude = null,
        ?string $chkAddress = null,
    ): int {
        $now = now();
        $payload = [
            'sign_name' => $signName,
            'sign_image' => $signImage,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'chk_address' => $chkAddress,
            'inactive' => 0,
            'sign_type' => $signType,
            'update_by' => $actorId > 0 ? $actorId : 1,
            'updated_at' => $now,
        ];

        return (int) DB::transaction(function () use ($transactionId, $signType, $payload, $now) {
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
    }

    public function applyFacCompletion(Transaction $transaction, int $actorId): void
    {
        $statusService = app(TransactionCollectionStatusService::class);
        $tx = $transaction->fresh();
        if ($tx === null) {
            return;
        }

        if ($tx->checked_in_at && ! $tx->hospital_checked_out_at && ! $tx->completed_at) {
            $statusService->checkOutHospital($tx, $actorId > 0 ? $actorId : 1);
            $tx = $tx->fresh();
        }

        if ($tx !== null) {
            $statusService->completeAtFactory($tx, $actorId > 0 ? $actorId : 1);
        }
    }

    public function forgetCaches(int $transactionId, int $actorId, ?User $gateUser = null): void
    {
        if ($actorId > 0) {
            app(MobileHospitalBuiltListCache::class)->forgetForUser($actorId);
            app(MobileHomeCollectionStatsCache::class)->forgetForUser($actorId);
            app(MobileFactoryBuiltListCache::class)->forget($gateUser);
            app(MobileTransactionEmpEnvelopeCache::class)->forget($transactionId);
        }
    }
}
