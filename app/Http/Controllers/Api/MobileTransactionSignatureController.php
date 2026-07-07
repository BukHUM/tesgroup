<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileTransactionSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileTransactionSignatureController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly MobileTransactionSignatureService $signatures,
    ) {}

    /**
     * Save signature (mobile Flutter: transection_id, base64, sign_type tes|hos|fac).
     */
    public function saveSignature(Request $request): JsonResponse
    {
        try {
            $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id') ?? 0);
            $signImage = trim((string) ($request->input('sign_image') ?? $request->input('base64') ?? ''));
            $signName = trim((string) $request->input('sign_name', ''));
            $signType = strtolower(trim((string) $request->input('sign_type', '')));

            $transaction = $this->findTransaction($transactionId);
            if ($transaction === null) {
                throw new \Exception('Transaction not found or inactive');
            }

            $actorId = (int) ($request->user()?->id ?? 0);
            $result = $this->signatures->saveFromRequest(
                $transaction,
                $signType,
                $signName,
                $signImage,
                $actorId,
                $request->input('latitude'),
                $request->input('longitude'),
                $request->input('chk_address'),
            );

            if (! ($result['ok'] ?? false)) {
                throw new \Exception((string) ($result['message'] ?? 'บันทึกไม่สำเร็จ'));
            }

            $this->signatures->forgetCaches($transactionId, $actorId, MobileAuthUserResolver::toUser($request->user()));

            return response()->json([
                'fnsuccess' => 'true',
                'data' => $result['data'] ?? [],
                'message' => (string) ($result['message'] ?? 'Signature saved successfully'),
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }
    }

    public function autoConfirmSignature(Request $request, int $transactionId): JsonResponse
    {
        $request->validate([
            'sign_type' => 'required|string|in:tes,fac',
        ]);

        $transaction = $this->findTransaction($transactionId);
        if ($transaction === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรายการขนส่ง',
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบผู้ใช้',
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        $signType = strtolower(trim((string) $request->input('sign_type')));
        $result = $this->signatures->autoConfirm($transaction, $signType, $user);

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => (string) ($result['message'] ?? 'ยืนยันไม่สำเร็จ'),
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        $this->signatures->forgetCaches($transactionId, (int) $user->id, $user);

        return response()->json([
            'fnsuccess' => 'true',
            'message' => (string) ($result['message'] ?? 'ยืนยันสำเร็จ'),
            'data' => $result['data'] ?? [],
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

    /**
     * Load signature PNGs for preview (mobile Flutter: transection_id).
     */
    public function getSignature(Request $request): JsonResponse
    {
        $msg = '';
        $success = 'true';
        $base64Tes = '';
        $base64Hos = '';
        $base64Fac = '';
        $rows = [];
        $totalWasteWeight = 0.0;

        try {
            $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id') ?? 0);
            if ($transactionId < 1) {
                throw new \Exception('Missing transaction_id (or transection_id)');
            }

            $transactionCheck = DB::select(
                'SELECT id FROM tb_transaction WHERE id = ? AND inactive = 0',
                [$transactionId]
            );
            if (empty($transactionCheck)) {
                throw new \Exception('Transaction not found or inactive');
            }

            $signs = DB::table('tb_transaction_sign')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->orderByDesc('id')
                ->get(['sign_type', 'sign_name', 'sign_image', 'created_at']);

            $signModes = app(\App\Services\Mobile\MobileSignModeService::class);
            $map = ['tes' => '', 'hos' => '', 'fac' => ''];
            foreach ($signs as $s) {
                $type = strtolower((string) ($s->sign_type ?? ''));
                if (! isset($map[$type]) || $map[$type] !== '') {
                    continue;
                }
                $image = (string) ($s->sign_image ?? '');
                $map[$type] = $signModes->isAutoSignImage($image) ? 'Y' : $image;
            }

            $base64Tes = $map['tes'];
            $base64Hos = $map['hos'];
            $base64Fac = $map['fac'];
            $rows = $signs->map(fn ($s) => [
                'sign_type' => (string) ($s->sign_type ?? ''),
                'sign_name' => (string) ($s->sign_name ?? ''),
            ])->values()->all();

            $totalWasteWeight = (float) (DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->sum('tank_waste_weight') ?? 0);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'message' => $msg,
            'base64_tes' => $base64Tes,
            'base64_hos' => $base64Hos,
            'base64_fac' => $base64Fac,
            'total_waste_weight' => $totalWasteWeight,
            'data' => $rows,
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

    private function findTransaction(int $transactionId): ?Transaction
    {
        if ($transactionId < 1) {
            return null;
        }

        return Transaction::query()
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->first();
    }
}
