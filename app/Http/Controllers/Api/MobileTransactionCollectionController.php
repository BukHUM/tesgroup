<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\LineCollectionNotificationService;
use App\Services\Mobile\TransactionCollectionPhotoService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Mobile\MobileBagWeighService;
use App\Support\GeoMaps;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileTransactionCollectionController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
        private readonly TransactionCustomerConfirmationService $confirmation,
        private readonly LineCollectionNotificationService $lineNotifications,
        private readonly MobileBagWeighService $bagWeigh,
    ) {}

    public function photoList(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => [
                'photos' => $this->photos->listForTransaction($transactionId),
                'status' => $this->confirmation->statusForTransaction($transactionId),
            ],
        ]);
    }

    public function photoSave(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->photos->saveFromBase64(
            $transaction,
            $request->all(),
            (int) ($request->user()?->id ?? 0),
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? 'บันทึกไม่สำเร็จ'),
                'data' => [],
            ]);
        }

        $coords = GeoMaps::fromInput($request->all());
        if ($coords !== null) {
            $this->confirmation->recordPinReadyLocation(
                $transaction,
                $coords['lat'],
                $coords['lng'],
            );
        }

        $status = $this->confirmation->statusForTransaction($transactionId);
        if (($status['awaiting_customer_confirm'] ?? false) === true) {
            $this->lineNotifications->sendAwaitingCustomerConfirmation($transaction->fresh());
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => array_merge(
                (array) ($result['photo'] ?? []),
                ['status' => $status],
            ),
        ]);
    }

    public function photoDelete(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $photoId = (int) ($request->input('photo_id') ?? $request->input('id') ?? 0);
        $result = $this->photos->delete($photoId, (int) ($request->user()?->id ?? 0));

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? 'ลบไม่สำเร็จ'),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    public function generatePin(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->confirmation->generatePin($transaction);
        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => [
                'pin' => (string) ($result['pin'] ?? ''),
                'expires_at' => (string) ($result['expires_at'] ?? ''),
                'status' => $this->confirmation->statusForTransaction($transactionId),
            ],
        ]);
    }

    public function confirmPin(Request $request, int $transactionId): JsonResponse
    {
        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $coords = GeoMaps::fromInput($request->all());
        $result = $this->confirmation->confirmWithPin(
            $transaction,
            (string) $request->input('pin'),
            'mobile',
            null,
            $request->user()?->id,
            $coords !== null ? $coords['lat'] : null,
            $coords !== null ? $coords['lng'] : null,
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => (string) ($result['message'] ?? 'ยืนยันสำเร็จ'),
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    public function verifyPinForSignature(Request $request, int $transactionId): JsonResponse
    {
        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $coords = GeoMaps::fromInput($request->all());
        $result = $this->confirmation->verifyPinForSignature(
            $transaction,
            (string) $request->input('pin'),
            $coords !== null ? $coords['lat'] : null,
            $coords !== null ? $coords['lng'] : null,
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => (string) ($result['message'] ?? 'PIN ถูกต้อง'),
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    public function confirmAuto(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $coords = GeoMaps::fromInput($request->all());
        $result = $this->confirmation->confirmAuto(
            $transaction,
            (int) ($request->user()?->id ?? 0),
            $coords !== null ? $coords['lat'] : null,
            $coords !== null ? $coords['lng'] : null,
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => (string) ($result['message'] ?? 'ยืนยันสำเร็จ'),
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    public function deferPortal(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->confirmation->deferPortalConfirm(
            $transaction,
            $request->user()?->id,
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => (string) ($result['message'] ?? 'บันทึกแล้ว'),
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    public function confirmationStatus(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => $this->confirmation->statusForTransaction($transactionId),
        ]);
    }

    public function bagWeigh(Request $request, int $transactionId): JsonResponse
    {
        $request->validate([
            'bag_count' => 'required|integer|min:1|max:999',
            'total_weight_kg' => 'required|numeric|min:0.01|max:99999',
        ]);

        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->bagWeigh->save(
            $transaction,
            (int) $request->input('bag_count'),
            (float) $request->input('total_weight_kg'),
            (int) ($request->user()?->id ?? 0),
            $request->all(),
        );

        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? 'บันทึกไม่สำเร็จ'),
                'data' => [],
            ]);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => [
                'lines' => $result['data'] ?? [],
                'bag_count' => $result['bag_count'] ?? null,
                'total_weight_kg' => $result['total_weight_kg'] ?? null,
            ],
        ]);
    }

    public function markEquipmentOnTruck(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->confirmation->markEquipmentOnTruck(
            $transaction,
            $request->input('qrcode') ?? $request->input('qr'),
            (int) ($request->user()?->id ?? 0),
        );
        if (! ($result['ok'] ?? false)) {
            $payload = [
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ];
            if (! empty($result['equipment_conflict'])) {
                $payload['equipment_conflict'] = $result['equipment_conflict'];
            }

            return $this->mobileJsonResponse($payload);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => ['status' => $this->confirmation->statusForTransaction($transactionId)],
        ]);
    }

    private function findTransaction(int $transactionId): ?Transaction
    {
        return Transaction::query()
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->first();
    }

    private function notFound(): JsonResponse
    {
        return $this->mobileJsonResponse([
            'fnsuccess' => 'false',
            'message' => 'ไม่พบรายการขนส่ง',
            'data' => [],
        ]);
    }
}
