<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Mobile\TransactionCollectionPhotoService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileTransactionCollectionController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
        private readonly TransactionCustomerConfirmationService $confirmation,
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

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => array_merge(
                (array) ($result['photo'] ?? []),
                ['status' => $this->confirmation->statusForTransaction($transactionId)],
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

        $result = $this->confirmation->confirmWithPin(
            $transaction,
            (string) $request->input('pin'),
            'mobile',
            null,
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
            'message' => (string) ($result['message'] ?? 'ยืนยันสำเร็จ'),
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

    public function markEquipmentOnTruck(Request $request, int $transactionId): JsonResponse
    {
        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return $this->notFound();
        }

        $result = $this->confirmation->markEquipmentOnTruck(
            $transaction,
            $request->input('qrcode') ?? $request->input('qr'),
        );
        if (! ($result['ok'] ?? false)) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? ''),
            ]);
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
