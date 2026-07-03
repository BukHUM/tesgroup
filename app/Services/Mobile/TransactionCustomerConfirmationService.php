<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use App\Models\TransactionCustomerConfirmation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class TransactionCustomerConfirmationService
{
    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
    ) {}

    public function statusForTransaction(int $transactionId): array
    {
        $confirmation = $this->findOrCreate($transactionId);
        $photoCount = $this->photos->countActive($transactionId);

        return [
            'photo_count' => $photoCount,
            'photos_required' => TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED,
            'photos_complete' => $photoCount >= TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED,
            'confirmed' => $confirmation->isConfirmed(),
            'confirmed_at' => $confirmation->confirmed_at?->toIso8601String(),
            'confirmed_via' => $confirmation->confirmed_via,
            'pin_active' => $confirmation->pinIsActive(),
            'equipment_on_truck' => $confirmation->equipment_on_truck_at !== null,
            'equipment_on_truck_at' => $confirmation->equipment_on_truck_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{ok: bool, message: string, pin?: string, expires_at?: string}
     */
    public function generatePin(Transaction $transaction): array
    {
        if (! $this->photos->hasRequiredPhotos((int) $transaction->id)) {
            return ['ok' => false, 'message' => 'กรุณาถ่ายรูปหลักฐานก่อนยืนยัน'];
        }

        if ((float) $transaction->details()->where('inactive', 0)->sum('tank_waste_weight') <= 0) {
            $hasDetails = DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transaction->id)
                ->where('inactive', 0)
                ->exists();
            if (! $hasDetails) {
                return ['ok' => false, 'message' => 'กรุณาชั่งน้ำหนักก่อนยืนยัน'];
            }
        }

        $confirmation = $this->findOrCreate((int) $transaction->id);
        if ($confirmation->isConfirmed()) {
            return ['ok' => false, 'message' => 'ลูกค้ายืนยันแล้ว'];
        }

        $pin = (string) random_int(100000, 999999);
        $confirmation->pin_hash = Hash::make($pin);
        $confirmation->pin_expires_at = now()->addMinutes(15);
        $confirmation->save();

        return [
            'ok' => true,
            'message' => '',
            'pin' => $pin,
            'expires_at' => $confirmation->pin_expires_at->toIso8601String(),
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function confirmWithPin(
        Transaction $transaction,
        string $pin,
        string $via,
        ?string $lineUserId = null,
        ?int $userId = null,
    ): array {
        $rateKey = 'customer-pin:'.$transaction->id.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return ['ok' => false, 'message' => 'ลองผิดเกินจำนวนที่กำหนด กรุณารอสักครู่'];
        }

        if (! $this->photos->hasRequiredPhotos((int) $transaction->id)) {
            return ['ok' => false, 'message' => 'ยังไม่มีรูปหลักฐานครบ'];
        }

        $confirmation = $this->findOrCreate((int) $transaction->id);
        if ($confirmation->isConfirmed()) {
            return ['ok' => true, 'message' => 'ยืนยันแล้วก่อนหน้า'];
        }

        if (! $confirmation->pinIsActive() || $confirmation->pin_hash === null) {
            return ['ok' => false, 'message' => 'PIN หมดอายุหรือยังไม่ได้สร้าง กรุณาสร้าง PIN ใหม่'];
        }

        if (! Hash::check($pin, $confirmation->pin_hash)) {
            RateLimiter::hit($rateKey, 900);

            return ['ok' => false, 'message' => 'PIN ไม่ถูกต้อง'];
        }

        $now = now();
        $confirmation->confirmed_at = $now;
        $confirmation->confirmed_via = $via;
        $confirmation->confirmed_by_line_user_id = $lineUserId;
        $confirmation->confirmed_by_user_id = $userId;
        $confirmation->pin_hash = null;
        $confirmation->pin_expires_at = null;
        $confirmation->save();

        $transaction->customer_confirmed_at = $now;
        $transaction->customer_confirmed_via = $via;
        $transaction->save();

        RateLimiter::clear($rateKey);

        return ['ok' => true, 'message' => 'ยืนยันน้ำหนักสำเร็จ'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function markEquipmentOnTruck(Transaction $transaction): array
    {
        $confirmation = $this->findOrCreate((int) $transaction->id);
        if (! $confirmation->isConfirmed()) {
            return ['ok' => false, 'message' => 'กรุณาให้ลูกค้ายืนยันก่อนสแกนอุปกรณ์ขึ้นรถ'];
        }

        $confirmation->equipment_on_truck_at = now();
        $confirmation->save();

        return ['ok' => true, 'message' => 'บันทึกการสแกนอุปกรณ์ขึ้นรถแล้ว'];
    }

    public function isReadyForHospitalCheckout(Transaction $transaction): bool
    {
        $confirmation = TransactionCustomerConfirmation::query()
            ->where('transaction_id', (int) $transaction->id)
            ->first();

        if ($confirmation === null || ! $confirmation->isConfirmed()) {
            return false;
        }

        if (! $this->photos->hasRequiredPhotos((int) $transaction->id)) {
            return false;
        }

        return $confirmation->equipment_on_truck_at !== null;
    }

    private function findOrCreate(int $transactionId): TransactionCustomerConfirmation
    {
        return TransactionCustomerConfirmation::query()->firstOrCreate(
            ['transaction_id' => $transactionId],
            [],
        );
    }
}
