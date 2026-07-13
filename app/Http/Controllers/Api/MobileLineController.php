<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Concerns\HandlesMobileIdempotency;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LineCollectionNotificationService;
use App\Services\Mobile\MobileDeparturePrerequisiteService;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\TransactionCollectionStatusService;
use App\Support\GeoDistance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileLineController extends Controller
{
    use HandlesMobileIdempotency;

    public function __construct(
        private readonly LineCollectionNotificationService $lineNotifications,
        private readonly TransactionCollectionStatusService $collectionStatus,
    ) {}

    /**
     * เริ่มเดินทางไปโรงพยาบาล — ส่ง LINE "กำลังจะไป"
     */
    public function startDeparture(Request $request)
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
            'next_hospital_id' => 'nullable|integer|exists:tb_hospital,id',
        ]);

        $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id'));
        $transaction = Transaction::query()->where('id', $transactionId)->where('inactive', 0)->first();

        if (! $transaction) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรายการขนส่ง',
                'line_sent' => false,
            ], 200);
        }

        /** @var User|null $actor */
        $actor = $request->user();
        if ($actor instanceof User) {
            $guard = app(MobileMutationGuard::class);
            if ($violation = $guard->validateCollectionFieldAction($actor)) {
                return response()->json(array_merge($violation, [
                    'line_sent' => false,
                ]), 200);
            }
            $mobileConfig = app(MobileRemoteConfigService::class);
            if (! $mobileConfig->shouldBypassDeparturePrerequisitesForUser($actor)) {
                $block = app(MobileDeparturePrerequisiteService::class)->blockMessageForDriver((int) $actor->id);
                if ($block !== null) {
                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => $block,
                        'line_sent' => false,
                        'departure_blocked' => true,
                        'missing' => app(MobileDeparturePrerequisiteService::class)
                            ->statusForDriver((int) $actor->id)['missing'],
                    ], 200);
                }
            }
        }

        $result = $this->lineNotifications->startDeparture(
            $transaction,
            $request->input('next_hospital_id') ? (int) $request->input('next_hospital_id') : null,
        );

        $this->mobileIdempotencyStore($request, $result);

        return response()->json($result, 200);
    }

    /**
     * รับพิกัดพนักงาน — อาจส่ง LINE "ใกล้จะถึง"
     */
    public function reportLocation(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
            'latitude' => 'required',
            'longitude' => 'required',
        ]);

        $lat = GeoDistance::parseCoordinate($request->input('latitude'));
        $lng = GeoDistance::parseCoordinate($request->input('longitude'));

        if ($lat === null || $lng === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'พิกัดไม่ถูกต้อง',
                'line_sent' => false,
            ], 200);
        }

        $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id'));
        $transaction = Transaction::query()->where('id', $transactionId)->where('inactive', 0)->first();

        if (! $transaction) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรายการขนส่ง',
                'line_sent' => false,
            ], 200);
        }

        $actor = $request->user();
        if ($actor instanceof User) {
            $guard = app(MobileMutationGuard::class);
            if ($violation = $guard->validateCollectionFieldAction($actor)) {
                return response()->json(array_merge($violation, [
                    'line_sent' => false,
                ]), 200);
            }
        }

        $result = $this->lineNotifications->reportLocation($transaction, $lat, $lng);

        return response()->json($result, 200);
    }

    /**
     * ถึงหน้างาน (เช็คอิน) — บันทึก checked_in_at
     */
    public function checkIn(Request $request)
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json(array_merge($cached, [
                'appver' => $this->getAppVersion(),
            ]), 200);
        }

        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
            'latitude' => 'nullable',
            'longitude' => 'nullable',
            'chk_address' => 'nullable|string|max:500',
        ]);

        $transaction = $this->findTransaction($request);
        if (! $transaction) {
            return $this->transactionNotFound();
        }

        $lat = GeoDistance::parseCoordinate($request->input('latitude'));
        $lng = GeoDistance::parseCoordinate($request->input('longitude'));

        $actor = $request->user();
        if ($actor instanceof User) {
            $guard = app(MobileMutationGuard::class);
            if ($violation = $guard->validateCollectionFieldAction($actor)) {
                return response()->json(array_merge($violation, [
                    'appver' => $this->getAppVersion(),
                ]), 200);
            }
            if ($violation = $guard->validateHospitalCheckIn($actor, $transaction, $lat, $lng)) {
                return response()->json(array_merge($violation, [
                    'appver' => $this->getAppVersion(),
                ]), 200);
            }
        }

        $result = $this->collectionStatus->checkIn(
            $transaction,
            $lat,
            $lng,
            $request->input('chk_address'),
            $request->user()?->id,
        );

        $payload = array_merge($result, [
            'appver' => $this->getAppVersion(),
        ]);

        if ($actor instanceof User && ($result['fnsuccess'] ?? '') === 'true') {
            app(MobileMutationGuard::class)->auditDemoMutation($actor, 'hospital_check_in', [
                'transaction_id' => (int) $transaction->id,
            ]);
        }

        $this->mobileIdempotencyStore($request, $payload);

        return response()->json($payload, 200);
    }

    /**
     * เช็คเอาท์จากโรงพยาบาล — สถานะถัดไป: กำลังส่งไปยังศูนย์กำจัด
     */
    public function checkOut(Request $request)
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json(array_merge($cached, [
                'appver' => $this->getAppVersion(),
            ]), 200);
        }

        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
        ]);

        $transaction = $this->findTransaction($request);
        if (! $transaction) {
            return $this->transactionNotFound();
        }

        $actor = $request->user();
        if ($actor instanceof User) {
            $guard = app(MobileMutationGuard::class);
            if ($violation = $guard->validateCollectionFieldAction($actor)) {
                return response()->json(array_merge($violation, [
                    'appver' => $this->getAppVersion(),
                ]), 200);
            }
        }

        $result = $this->collectionStatus->checkOutHospital(
            $transaction,
            $request->user()?->id,
        );

        $payload = array_merge($result, [
            'appver' => $this->getAppVersion(),
        ]);
        $this->mobileIdempotencyStore($request, $payload);

        return response()->json($payload, 200);
    }

    /**
     * รับมอบที่ศูนย์กำจัด — เสร็จสิ้น + LINE ประเมิน
     */
    public function finishAtFactory(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
        ]);

        $transaction = $this->findTransaction($request);
        if (! $transaction) {
            return $this->transactionNotFound();
        }

        $actor = $request->user();
        if ($actor instanceof User) {
            $guard = app(MobileMutationGuard::class);
            if ($violation = $guard->validateCollectionFieldAction($actor)) {
                return response()->json(array_merge($violation, [
                    'appver' => $this->getAppVersion(),
                ]), 200);
            }
        }

        $result = $this->collectionStatus->completeAtFactory(
            $transaction,
            $request->user()?->id,
        );

        return response()->json(array_merge($result, [
            'appver' => $this->getAppVersion(),
        ]), 200);
    }

    private function getAppVersion(): string
    {
        try {
            $data = DB::select('SELECT * FROM tb_appversion LIMIT 1');
            $row = $data[0] ?? null;
            if ($row === null) {
                return '1.0.0';
            }

            return $row->version_id ?? $row->version ?? '1.0.0';
        } catch (\Throwable $e) {
            return '1.0.0';
        }
    }

    private function findTransaction(Request $request): ?Transaction
    {
        $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id'));

        return Transaction::query()->where('id', $transactionId)->where('inactive', 0)->first();
    }

    private function transactionNotFound()
    {
        return response()->json([
            'fnsuccess' => 'false',
            'message' => 'ไม่พบรายการขนส่ง',
            'line_sent' => false,
        ], 200);
    }
}
