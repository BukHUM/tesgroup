<?php

namespace App\Services\Mobile;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionCollectionPhoto;
use App\Models\TransactionCustomerConfirmation;
use App\Services\LineCollectionNotificationService;
use App\Support\GeoMaps;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class TransactionCustomerConfirmationService
{
    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
        private readonly MobileEquipmentScanGuard $equipmentGuard,
        private readonly MobileSignModeService $signModes,
        private readonly LineCollectionNotificationService $lineNotifications,
    ) {}

    public function statusForTransaction(int $transactionId): array
    {
        $confirmation = $this->findOrCreate($transactionId);
        $photoCounts = $this->photos->statusCounts($transactionId);
        $photosComplete = $photoCounts['complete'];
        $confirmed = $confirmation->isConfirmed();
        $customerMode = $this->signModes->customerModeForTransactionId($transactionId);
        $pinActive = $this->customerPinActive(
            $customerMode,
            $this->hospitalHasCustomerPin($transactionId),
        );
        $allowPortalDefer = $this->transactionAllowsPortalDefer($transactionId);
        $portalDeferred = $confirmation->isPortalDeferred();

        return [
            'photo_count' => $photoCounts['count'],
            'photos_required' => $photoCounts['required'],
            'photos_max' => $photoCounts['max'],
            'photos_complete' => $photosComplete,
            'photos_at_max' => $photoCounts['at_max'],
            'confirmed' => $confirmed,
            'confirmed_at' => $confirmation->confirmed_at?->toIso8601String(),
            'confirmed_via' => $confirmation->confirmed_via,
            'customer_sign_mode' => $customerMode,
            'global_customer_sign_mode' => $this->signModes->customerMode(),
            'pin_active' => $pinActive,
            'awaiting_customer_confirm' => $photosComplete && ! $confirmed && $this->awaitingCustomerAction($customerMode, $pinActive),
            'portal_confirm_ready' => $photosComplete && ! $confirmed && $pinActive,
            'allow_portal_defer' => $allowPortalDefer,
            'portal_deferred' => $portalDeferred,
            'portal_deferred_at' => $confirmation->portal_deferred_at?->toIso8601String(),
            'can_defer_portal' => $photosComplete && ! $confirmed && ! $portalDeferred && $allowPortalDefer && $pinActive,
            'customer_step_ready_for_checkout' => $this->customerStepSatisfied($confirmed, $portalDeferred),
            'equipment_on_truck' => $confirmation->equipment_on_truck_at !== null,
            'equipment_on_truck_at' => $confirmation->equipment_on_truck_at?->toIso8601String(),
        ];
    }

    /**
     * อ่านสถานะยืนยันแบบ batch สำหรับ list view — ไม่สร้างแถวใหม่ (read-only)
     *
     * @param  array<int, int>  $transactionIds
     * @return array<int, array<string, mixed>>
     */
    public function batchReadOnlyStatusForTransactions(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if ($transactionIds === []) {
            return [];
        }

        $confirmations = TransactionCustomerConfirmation::query()
            ->whereIn('transaction_id', $transactionIds)
            ->get()
            ->keyBy('transaction_id');

        $photoCounts = DB::table('tb_transaction_collection_photo')
            ->whereIn('transaction_id', $transactionIds)
            ->where('inactive', 0)
            ->groupBy('transaction_id')
            ->selectRaw('transaction_id, COUNT(*) as photo_count')
            ->pluck('photo_count', 'transaction_id');

        $txnSelect = ['id', 'hospital_id'];
        if (SchemaCache::hasColumn('tb_transaction', 'allow_portal_defer')) {
            $txnSelect[] = 'allow_portal_defer';
        }

        $txnMeta = DB::table('tb_transaction')
            ->whereIn('id', $transactionIds)
            ->where('inactive', 0)
            ->get($txnSelect)
            ->keyBy('id');

        $hospitalIds = $txnMeta->pluck('hospital_id')->unique()->filter()->map(fn ($id) => (int) $id)->all();
        $hospitalsWithPin = $hospitalIds === []
            ? collect()
            : Hospital::query()
                ->whereIn('id', $hospitalIds)
                ->where('inactive', 0)
                ->whereNotNull('customer_confirm_pin_hash')
                ->pluck('id')
                ->flip();

        $customerModes = [];
        foreach ($hospitalIds as $hospitalId) {
            $customerModes[$hospitalId] = $this->signModes->customerModeForHospitalId($hospitalId);
        }

        $globalMode = $this->signModes->customerMode();
        $minPhotos = TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED;
        $maxPhotos = TransactionCollectionPhotoService::MAX_PHOTOS_ALLOWED;
        $out = [];

        foreach ($transactionIds as $transactionId) {
            $confirmation = $confirmations->get($transactionId);
            $photoCount = (int) ($photoCounts[$transactionId] ?? 0);
            $photosComplete = $photoCount >= $minPhotos;
            $confirmed = $confirmation !== null && $confirmation->isConfirmed();
            $hospitalId = (int) ($txnMeta->get($transactionId)?->hospital_id ?? 0);
            $customerMode = $customerModes[$hospitalId] ?? $globalMode;
            $pinActive = $this->customerPinActive(
                $customerMode,
                $hospitalsWithPin->has($hospitalId),
            );
            $allowPortalDefer = (int) ($txnMeta->get($transactionId)?->allow_portal_defer ?? 0) === 1;
            $portalDeferred = $confirmation !== null && $confirmation->isPortalDeferred();

            $out[$transactionId] = [
                'photo_count' => $photoCount,
                'photos_required' => $minPhotos,
                'photos_max' => $maxPhotos,
                'photos_complete' => $photosComplete,
                'photos_at_max' => $photoCount >= $maxPhotos,
                'confirmed' => $confirmed,
                'confirmed_at' => $confirmation?->confirmed_at?->toIso8601String(),
                'confirmed_via' => $confirmation?->confirmed_via,
                'customer_sign_mode' => $customerMode,
                'global_customer_sign_mode' => $globalMode,
                'pin_active' => $pinActive,
                'awaiting_customer_confirm' => $photosComplete && ! $confirmed && $this->awaitingCustomerAction($customerMode, $pinActive),
                'portal_confirm_ready' => $photosComplete && ! $confirmed && $pinActive,
                'allow_portal_defer' => $allowPortalDefer,
                'portal_deferred' => $portalDeferred,
                'portal_deferred_at' => $confirmation?->portal_deferred_at?->toIso8601String(),
                'can_defer_portal' => $photosComplete && ! $confirmed && ! $portalDeferred && $allowPortalDefer && $pinActive,
                'customer_step_ready_for_checkout' => $this->customerStepSatisfied($confirmed, $portalDeferred),
                'equipment_on_truck' => $confirmation?->equipment_on_truck_at !== null,
                'equipment_on_truck_at' => $confirmation?->equipment_on_truck_at?->toIso8601String(),
            ];
        }

        return $out;
    }

    private function customerStepSatisfied(bool $confirmed, bool $portalDeferred): bool
    {
        return $confirmed || $portalDeferred;
    }

    private function transactionAllowsPortalDefer(int $transactionId): bool
    {
        if ($transactionId < 1 || ! SchemaCache::hasColumn('tb_transaction', 'allow_portal_defer')) {
            return false;
        }

        return (int) (DB::table('tb_transaction')
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->value('allow_portal_defer') ?? 0) === 1;
    }

    /**
     * PIN โรงพยาบาลใช้ได้ทั้งโหมด PIN และลายเซ็น (ปลดล็อกเซ็น / ยืนยันผ่านพอร์ทัล)
     */
    private function customerPinActive(string $customerMode, bool $hospitalHasPin): bool
    {
        if (! $hospitalHasPin) {
            return false;
        }

        return in_array($customerMode, [
            MobileSignModeService::MODE_PIN,
            MobileSignModeService::MODE_SIGNATURE,
        ], true);
    }

    private function awaitingCustomerAction(string $customerMode, bool $pinActive): bool
    {
        return match ($customerMode) {
            MobileSignModeService::MODE_PIN,
            MobileSignModeService::MODE_SIGNATURE => $pinActive,
            MobileSignModeService::MODE_NONE => true,
            default => false,
        };
    }

    private function allowsPortalPinConfirm(string $customerMode): bool
    {
        return in_array($customerMode, [
            MobileSignModeService::MODE_PIN,
            MobileSignModeService::MODE_SIGNATURE,
        ], true);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function generatePin(Transaction $transaction): array
    {
        return [
            'ok' => false,
            'message' => 'PIN ตั้งที่ข้อมูลโรงพยาบาลแล้ว — ให้ลูกค้ากรอก PIN ที่เจ้าหน้าที่โรงกำจัดตั้งไว้',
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
        ?float $latitude = null,
        ?float $longitude = null,
    ): array {
        $customerMode = $this->signModes->customerModeForHospital($this->hospitalForTransaction($transaction));
        if (! $this->allowsPortalPinConfirm($customerMode)) {
            return ['ok' => false, 'message' => 'โรงพยาบาลนี้ไม่ได้ตั้งให้ลูกค้ายืนยันด้วย PIN'];
        }

        // โหมดลายเซ็นบนเครื่องใช้ verifyPin + แผ่นเซ็น — ยืนยันด้วย PIN ตรง ๆ ได้เฉพาะผ่านพอร์ทัล (ลูกค้าไม่อยู่หน้างาน)
        if ($customerMode === MobileSignModeService::MODE_SIGNATURE && $via !== 'portal') {
            return [
                'ok' => false,
                'message' => 'โหมดลายเซ็น: ให้ลูกค้าลงลายเซ็นบนเครื่อง หรือยืนยันผ่านพอร์ทัลเมื่อไม่อยู่หน้างาน',
            ];
        }

        $rateKey = 'customer-pin:'.$transaction->id.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return ['ok' => false, 'message' => 'ลองผิดเกินจำนวนที่กำหนด กรุณารอสักครู่'];
        }

        if (! $this->photos->hasRequiredPhotos((int) $transaction->id)) {
            return ['ok' => false, 'message' => 'ยังไม่มีรูปหลักฐานครบ'];
        }

        $confirmation = $this->findOrCreate((int) $transaction->id);
        if ($confirmation->isConfirmed()) {
            $this->notifyCustomerConfirmedViaLine($transaction);

            return ['ok' => true, 'message' => 'ยืนยันแล้วก่อนหน้า'];
        }

        $hospital = $this->hospitalForTransaction($transaction);
        if ($hospital === null || ! $hospital->hasCustomerConfirmPin()) {
            return [
                'ok' => false,
                'message' => 'โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า — ติดต่อเจ้าหน้าที่โรงกำจัด',
            ];
        }

        if (! Hash::check($pin, (string) $hospital->customer_confirm_pin_hash)) {
            RateLimiter::hit($rateKey, 900);

            return ['ok' => false, 'message' => 'PIN ไม่ถูกต้อง'];
        }

        $now = now();
        $confirmation->confirmed_at = $now;
        $confirmation->confirmed_via = $via;
        $confirmation->confirmed_by_line_user_id = $lineUserId;
        $confirmation->confirmed_by_user_id = $userId;
        $this->applyConfirmedCoordinates($confirmation, $latitude, $longitude);
        $confirmation->pin_hash = null;
        $confirmation->pin_expires_at = null;
        if (SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
            $confirmation->signature_pin_verified_at = null;
        }
        if (SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'portal_deferred_at')) {
            $confirmation->portal_deferred_at = null;
        }
        $confirmation->save();

        $transaction->customer_confirmed_at = $now;
        $transaction->customer_confirmed_via = $via;
        $transaction->save();

        RateLimiter::clear($rateKey);

        $this->notifyCustomerConfirmedViaLine($transaction);

        return ['ok' => true, 'message' => 'ยืนยันน้ำหนักสำเร็จ'];
    }

    /**
     * พนักงาน mark ลูกค้าจะยืนยันพอร์ทัลทีหลัง — ปลดล็อก checkout โดยยังไม่ confirmed
     *
     * @return array{ok: bool, message: string}
     */
    public function deferPortalConfirm(Transaction $transaction, ?int $userId = null): array
    {
        $transactionId = (int) $transaction->id;
        if (! $this->transactionAllowsPortalDefer($transactionId)) {
            return [
                'ok' => false,
                'message' => 'รายการนี้ยังไม่ได้รับอนุญาตจากโรงกำจัดให้ยืนยันพอร์ทัลทีหลัง',
            ];
        }

        $customerMode = $this->signModes->customerModeForHospital($this->hospitalForTransaction($transaction));
        if (! $this->allowsPortalPinConfirm($customerMode)) {
            return ['ok' => false, 'message' => 'โรงพยาบาลนี้ไม่ได้ตั้งให้ลูกค้ายืนยันด้วย PIN/พอร์ทัล'];
        }

        if (! $this->photos->hasRequiredPhotos($transactionId)) {
            return ['ok' => false, 'message' => 'ยังไม่มีรูปหลักฐานครบ'];
        }

        $hospital = $this->hospitalForTransaction($transaction);
        if ($hospital === null || ! $hospital->hasCustomerConfirmPin()) {
            return [
                'ok' => false,
                'message' => 'โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า — ติดต่อเจ้าหน้าที่โรงกำจัด',
            ];
        }

        $confirmation = $this->findOrCreate($transactionId);
        if ($confirmation->isConfirmed()) {
            return ['ok' => true, 'message' => 'ยืนยันแล้วก่อนหน้า'];
        }

        if (! SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'portal_deferred_at')) {
            return ['ok' => false, 'message' => 'ระบบยังไม่รองรับการยืนยันพอร์ทัลทีหลัง'];
        }

        if ($confirmation->portal_deferred_at !== null) {
            return ['ok' => true, 'message' => 'บันทึกรอยืนยันพอร์ทัลทีหลังแล้ว'];
        }

        $confirmation->portal_deferred_at = now();
        $confirmation->save();

        try {
            $this->lineNotifications->sendAwaitingCustomerConfirmation($transaction->fresh());
        } catch (\Throwable $e) {
            Log::warning('deferPortalConfirm LINE notify failed', [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage(),
            ]);
        }

        return ['ok' => true, 'message' => 'บันทึกแล้ว — ลูกค้ายืนยันผ่านพอร์ทัลทีหลังได้'];
    }

    /**
     * โหมดลายเซ็น: ตรวจ PIN โรงพยาบาลก่อนเปิดแผ่นเซ็น — ยังไม่ปิดงานยืนยัน
     *
     * @return array{ok: bool, message: string}
     */
    public function verifyPinForSignature(
        Transaction $transaction,
        string $pin,
        ?float $latitude = null,
        ?float $longitude = null,
    ): array {
        if ($this->signModes->customerModeForHospital($this->hospitalForTransaction($transaction)) !== MobileSignModeService::MODE_SIGNATURE) {
            return ['ok' => false, 'message' => 'โรงพยาบาลนี้ไม่ได้ตั้งให้ลูกค้าลงลายเซ็น'];
        }

        $rateKey = 'customer-sign-pin:'.$transaction->id.':'.request()->ip();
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

        $hospital = $this->hospitalForTransaction($transaction);
        if ($hospital === null || ! $hospital->hasCustomerConfirmPin()) {
            return [
                'ok' => false,
                'message' => 'โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า — ติดต่อเจ้าหน้าที่ตั้งค่า PIN ก่อนใช้โหมดลายเซ็น',
            ];
        }

        if (! Hash::check($pin, (string) $hospital->customer_confirm_pin_hash)) {
            RateLimiter::hit($rateKey, 900);

            return ['ok' => false, 'message' => 'PIN ไม่ถูกต้อง'];
        }

        if (SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
            $confirmation->signature_pin_verified_at = now();
            $confirmation->save();
        }

        $this->recordPinReadyLocation($transaction, $latitude, $longitude);
        RateLimiter::clear($rateKey);

        return ['ok' => true, 'message' => 'PIN ถูกต้อง — ให้ลูกค้าลงลายเซ็นได้'];
    }

    public function hasRecentSignaturePinVerification(int $transactionId, int $withinMinutes = 15): bool
    {
        if (! SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
            return false;
        }

        $confirmation = TransactionCustomerConfirmation::query()
            ->where('transaction_id', $transactionId)
            ->first();

        if ($confirmation === null || $confirmation->signature_pin_verified_at === null) {
            return false;
        }

        return $confirmation->signature_pin_verified_at->greaterThan(now()->subMinutes($withinMinutes));
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function confirmAuto(Transaction $transaction, int $userId, ?float $latitude = null, ?float $longitude = null): array
    {
        if ($this->signModes->customerModeForHospital($this->hospitalForTransaction($transaction)) !== MobileSignModeService::MODE_NONE) {
            return ['ok' => false, 'message' => 'โรงพยาบาลนี้ไม่ได้ตั้งโหมดไม่ต้องลงชื่อสำหรับลูกค้า'];
        }

        if (! $this->photos->hasRequiredPhotos((int) $transaction->id)) {
            return ['ok' => false, 'message' => 'ยังไม่มีรูปหลักฐานครบ'];
        }

        return $this->markConfirmed($transaction, 'app_user', null, $userId, $latitude, $longitude);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function markConfirmedFromSignature(Transaction $transaction, int $userId): array
    {
        if ($this->signModes->customerModeForHospital($this->hospitalForTransaction($transaction)) !== MobileSignModeService::MODE_SIGNATURE) {
            return ['ok' => true, 'message' => ''];
        }

        $confirmation = $this->findOrCreate((int) $transaction->id);
        if ($confirmation->isConfirmed()) {
            return ['ok' => true, 'message' => 'ยืนยันแล้วก่อนหน้า'];
        }

        if (! $this->hasRecentSignaturePinVerification((int) $transaction->id)) {
            return [
                'ok' => false,
                'message' => 'ต้องให้ลูกค้าใส่ PIN ก่อนลงลายเซ็น',
            ];
        }

        $result = $this->markConfirmed($transaction, 'signature', null, $userId);
        if (($result['ok'] ?? false) && SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
            TransactionCustomerConfirmation::query()
                ->where('transaction_id', (int) $transaction->id)
                ->update(['signature_pin_verified_at' => null]);
        }

        return $result;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function markConfirmed(
        Transaction $transaction,
        string $via,
        ?string $lineUserId,
        ?int $userId,
        ?float $latitude = null,
        ?float $longitude = null,
    ): array {
        $confirmation = $this->findOrCreate((int) $transaction->id);
        if ($confirmation->isConfirmed()) {
            return ['ok' => true, 'message' => 'ยืนยันแล้วก่อนหน้า'];
        }

        $now = now();
        $confirmation->confirmed_at = $now;
        $confirmation->confirmed_via = $via;
        $confirmation->confirmed_by_line_user_id = $lineUserId;
        $confirmation->confirmed_by_user_id = $userId;
        $this->applyConfirmedCoordinates($confirmation, $latitude, $longitude);
        $confirmation->pin_hash = null;
        $confirmation->pin_expires_at = null;
        if (SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'portal_deferred_at')) {
            $confirmation->portal_deferred_at = null;
        }
        $confirmation->save();

        $transaction->customer_confirmed_at = $now;
        $transaction->customer_confirmed_via = $via;
        $transaction->save();

        return ['ok' => true, 'message' => 'ยืนยันน้ำหนักสำเร็จ'];
    }

    public function recordPinReadyLocation(Transaction $transaction, ?float $latitude, ?float $longitude): void
    {
        if ($latitude === null || $longitude === null) {
            return;
        }

        if (! SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'pin_ready_latitude')) {
            return;
        }

        $transactionId = (int) $transaction->id;
        if ($transactionId <= 0) {
            return;
        }

        if (! $this->photos->hasRequiredPhotos($transactionId)) {
            return;
        }

        $totalKg = (float) (DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->sum('tank_waste_weight') ?? 0);
        if ($totalKg <= 0) {
            return;
        }

        $customerMode = $this->signModes->customerModeForTransactionId($transactionId);
        if (! $this->customerPinActive($customerMode, $this->hospitalHasCustomerPin($transactionId))) {
            return;
        }

        $confirmation = $this->findOrCreate($transactionId);
        if (trim((string) ($confirmation->pin_ready_latitude ?? '')) !== ''
            && trim((string) ($confirmation->pin_ready_longitude ?? '')) !== '') {
            return;
        }

        $confirmation->pin_ready_latitude = (string) $latitude;
        $confirmation->pin_ready_longitude = (string) $longitude;
        $confirmation->save();
    }

    private function applyConfirmedCoordinates(
        TransactionCustomerConfirmation $confirmation,
        ?float $latitude,
        ?float $longitude,
    ): void {
        if ($latitude === null || $longitude === null) {
            return;
        }

        if (! SchemaCache::hasColumn('tb_transaction_customer_confirmation', 'confirmed_latitude')) {
            return;
        }

        $confirmation->confirmed_latitude = (string) $latitude;
        $confirmation->confirmed_longitude = (string) $longitude;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function markEquipmentOnTruck(
        Transaction $transaction,
        ?string $qrcode = null,
        ?int $driverUserId = null,
    ): array {
        $confirmation = $this->findOrCreate((int) $transaction->id);
        if (! $this->customerStepSatisfied($confirmation->isConfirmed(), $confirmation->isPortalDeferred())) {
            return ['ok' => false, 'message' => 'กรุณาให้ลูกค้ายืนยันก่อนสแกนอุปกรณ์ขึ้นรถ'];
        }

        $qrcode = trim((string) ($qrcode ?? ''));
        if ($qrcode === '') {
            return ['ok' => false, 'message' => 'กรุณาสแกน QR อุปกรณ์ขึ้นรถ'];
        }

        $equipment = app(MobileEquipmentQrResolver::class)->resolve($qrcode);
        if ($equipment === null) {
            return ['ok' => false, 'message' => 'ไม่พบอุปกรณ์ในระบบ — สแกน QR อุปกรณ์ที่ถูกต้อง'];
        }

        $driverUserId = (int) ($driverUserId ?? 0);
        if ($driverUserId > 0) {
            $kind = MobileAssetWorkRouteGuard::kindFromEquipmentTable(
                (string) ($equipment['table'] ?? '')
            );
            if ($kind !== null) {
                $gateUser = SchemaCache::hasTable('tb_user')
                    ? \App\Models\User::query()->find($driverUserId)
                    : null;
                $routeMsg = app(MobileAssetWorkRouteGuard::class)->validateUserCanUse(
                    $gateUser,
                    $kind,
                    (int) ($equipment['id'] ?? 0),
                    (string) ($equipment['label'] ?? ''),
                );
                if ($routeMsg !== null) {
                    return ['ok' => false, 'message' => $routeMsg];
                }
            }

            $blockMsg = $this->equipmentGuard->assertAvailableForUse(
                (int) ($equipment['id'] ?? 0),
                (string) ($equipment['label'] ?? ''),
                $driverUserId,
                (string) ($equipment['table'] ?? '') ?: null,
            );
            if ($blockMsg !== null) {
                $holder = $this->equipmentGuard->activeHolderForEquipment(
                    (int) ($equipment['id'] ?? 0),
                    null,
                    (string) ($equipment['table'] ?? '') ?: null,
                );

                return [
                    'ok' => false,
                    'message' => $blockMsg,
                    'equipment_conflict' => [
                        'holder_name' => (string) ($holder['driver_name'] ?? ''),
                    ],
                ];
            }
        }

        $confirmation->equipment_on_truck_at = now();
        $confirmation->save();

        return ['ok' => true, 'message' => 'บันทึกการสแกนอุปกรณ์ขึ้นรถแล้ว'];
    }

    public function isReadyForHospitalCheckout(Transaction $transaction): bool
    {
        return $this->checkoutHintForTransaction((int) $transaction->id) === '';
    }

    public function checkoutHintForTransaction(int $transactionId): string
    {
        if ($transactionId <= 0) {
            return 'ไม่พบรายการ';
        }

        $sumWg = (float) (DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->sum('tank_waste_weight') ?? 0);

        if ($sumWg <= 0) {
            $hasDetails = DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->exists();
            if (! $hasDetails) {
                return 'ยังไม่ชั่งน้ำหนัก';
            }
        }

        if (! $this->photos->hasRequiredPhotos($transactionId)) {
            return 'ยังไม่ถ่ายรูปครบ';
        }

        $tankcar = DB::table('tb_transaction')
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->value('tankcar');
        $isBagOnly = TransactionCollectionMode::isBagOnly(is_string($tankcar) ? $tankcar : null);

        // เก็บถุง (tankcar=N) — ไม่บังคับยืนยัน PIN/ลูกค้า
        if (! $isBagOnly) {
            $confirmation = TransactionCustomerConfirmation::query()
                ->where('transaction_id', $transactionId)
                ->first();

            if ($confirmation === null || ! $this->customerStepSatisfied(
                $confirmation->isConfirmed(),
                $confirmation->isPortalDeferred(),
            )) {
                return match ($this->signModes->customerModeForTransactionId($transactionId)) {
                    MobileSignModeService::MODE_SIGNATURE => 'รอลูกค้าลงลายเซ็น',
                    MobileSignModeService::MODE_NONE => 'รอยืนยันลูกค้า',
                    default => 'รอลูกค้ายืนยัน PIN',
                };
            }
        }

        if (! $this->hasTesSign($transactionId)) {
            return match ($this->signModes->tesMode()) {
                MobileSignModeService::MODE_NONE => 'รอยืนยัน TES',
                default => 'รอพนักงานลงชื่อ TES',
            };
        }

        return '';
    }

    private function hasTesSign(int $transactionId): bool
    {
        if ($transactionId <= 0 || ! SchemaCache::hasTable('tb_transaction_sign')) {
            return false;
        }

        return DB::table('tb_transaction_sign')
            ->where('transaction_id', $transactionId)
            ->where('sign_type', 'tes')
            ->where('inactive', 0)
            ->exists();
    }

    /**
     * Batch checkout readiness for list screens (bounded queries, no per-id N+1).
     *
     * @param  array<int, int>  $transactionIds
     * @return array<int, array{checkout_ready: bool, checkout_hint: string}>
     */
    public function batchCheckoutStatus(array $transactionIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $transactionIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [];
        }

        $txs = DB::table('tb_transaction')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->get(['id', 'hospital_id', 'tankcar'])
            ->keyBy('id');

        $weightRows = DB::table('tb_transaction_dtl')
            ->selectRaw('transaction_id, COALESCE(SUM(tank_waste_weight), 0) as sum_wg, COUNT(*) as dtl_count')
            ->whereIn('transaction_id', $ids)
            ->where('inactive', 0)
            ->groupBy('transaction_id')
            ->get()
            ->keyBy('transaction_id');

        $photoCounts = TransactionCollectionPhoto::query()
            ->selectRaw('transaction_id, COUNT(*) as c')
            ->whereIn('transaction_id', $ids)
            ->where('inactive', 0)
            ->groupBy('transaction_id')
            ->pluck('c', 'transaction_id');

        $confirmations = TransactionCustomerConfirmation::query()
            ->whereIn('transaction_id', $ids)
            ->get()
            ->keyBy('transaction_id');

        $tesSignIds = [];
        if (SchemaCache::hasTable('tb_transaction_sign')) {
            $tesSignIds = DB::table('tb_transaction_sign')
                ->whereIn('transaction_id', $ids)
                ->where('sign_type', 'tes')
                ->where('inactive', 0)
                ->pluck('transaction_id')
                ->map(static fn ($id): int => (int) $id)
                ->flip()
                ->all();
        }

        $hospitalIds = $txs->pluck('hospital_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $hospitals = $hospitalIds === []
            ? collect()
            : Hospital::query()
                ->select(['id', 'customer_sign_mode'])
                ->whereIn('id', $hospitalIds)
                ->where('inactive', 0)
                ->get()
                ->keyBy('id');

        $tesMode = $this->signModes->tesMode();
        $minPhotos = TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED;
        $out = [];

        foreach ($ids as $id) {
            $tx = $txs->get($id);
            if ($tx === null) {
                $out[$id] = ['checkout_ready' => false, 'checkout_hint' => 'ไม่พบรายการ'];

                continue;
            }

            $sumWg = (float) ($weightRows[$id]->sum_wg ?? 0);
            $dtlCount = (int) ($weightRows[$id]->dtl_count ?? 0);
            if ($sumWg <= 0 && $dtlCount < 1) {
                $out[$id] = ['checkout_ready' => false, 'checkout_hint' => 'ยังไม่ชั่งน้ำหนัก'];

                continue;
            }

            if ((int) ($photoCounts[$id] ?? 0) < $minPhotos) {
                $out[$id] = ['checkout_ready' => false, 'checkout_hint' => 'ยังไม่ถ่ายรูปครบ'];

                continue;
            }

            $isBagOnly = TransactionCollectionMode::isBagOnly(is_string($tx->tankcar) ? $tx->tankcar : null);
            if (! $isBagOnly) {
                $confirmation = $confirmations->get($id);
                $confirmed = $confirmation !== null && $confirmation->isConfirmed();
                $deferred = $confirmation !== null && $confirmation->isPortalDeferred();
                if (! $this->customerStepSatisfied($confirmed, $deferred)) {
                    $mode = $this->signModes->customerModeForHospital($hospitals->get((int) $tx->hospital_id));
                    $out[$id] = [
                        'checkout_ready' => false,
                        'checkout_hint' => match ($mode) {
                            MobileSignModeService::MODE_SIGNATURE => 'รอลูกค้าลงลายเซ็น',
                            MobileSignModeService::MODE_NONE => 'รอยืนยันลูกค้า',
                            default => 'รอลูกค้ายืนยัน PIN',
                        },
                    ];

                    continue;
                }
            }

            if (! isset($tesSignIds[$id])) {
                $out[$id] = [
                    'checkout_ready' => false,
                    'checkout_hint' => match ($tesMode) {
                        MobileSignModeService::MODE_NONE => 'รอยืนยัน TES',
                        default => 'รอพนักงานลงชื่อ TES',
                    },
                ];

                continue;
            }

            $out[$id] = [
                'checkout_ready' => true,
                'checkout_hint' => 'แจ้ง LINE ประเมิน',
            ];
        }

        return $out;
    }

    private function findOrCreate(int $transactionId): TransactionCustomerConfirmation
    {
        return TransactionCustomerConfirmation::query()->firstOrCreate(
            ['transaction_id' => $transactionId],
            [],
        );
    }

    private function hospitalHasCustomerPin(int $transactionId): bool
    {
        $hospitalId = (int) (DB::table('tb_transaction')
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->value('hospital_id') ?? 0);

        if ($hospitalId < 1) {
            return false;
        }

        return Hospital::query()
            ->where('id', $hospitalId)
            ->where('inactive', 0)
            ->whereNotNull('customer_confirm_pin_hash')
            ->exists();
    }

    private function hospitalForTransaction(Transaction $transaction): ?Hospital
    {
        $hospitalId = (int) ($transaction->hospital_id ?? 0);
        if ($hospitalId < 1) {
            return null;
        }

        return Hospital::query()
            ->where('id', $hospitalId)
            ->where('inactive', 0)
            ->first();
    }

    private function notifyCustomerConfirmedViaLine(Transaction $transaction): void
    {
        try {
            $this->lineNotifications->sendAfterCustomerConfirmed($transaction->fresh());
        } catch (\Throwable $e) {
            Log::warning('LINE notify after customer PIN confirm failed', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
