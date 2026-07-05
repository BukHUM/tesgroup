<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileTransactionSignatureController extends Controller
{
    use RespondsWithMobileJson;

    /**
     * Save signature (mobile Flutter: transection_id, base64, sign_type tes|hos|fac).
     */
    public function saveSignature(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $transactionId = $request->input('transaction_id') ?? $request->input('transection_id');
            $signImage = $request->input('sign_image') ?? $request->input('base64');
            $signName = $request->input('sign_name');
            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');
            $chkAddress = $request->input('chk_address');
            $signTypeRaw = $request->input('sign_type');
            $signType = is_string($signTypeRaw) ? strtolower(trim($signTypeRaw)) : '';
            $allowed = ['tes', 'hos', 'fac'];
            if (! in_array($signType, $allowed, true)) {
                $signType = null;
            }

            if (! $transactionId || ! $signImage || ! $signName) {
                throw new \Exception('Missing required fields: transaction_id (or transection_id), sign_image (or base64), sign_name');
            }

            $transactionCheck = DB::select('SELECT id FROM tb_transaction WHERE id = ? AND inactive = 0', [$transactionId]);
            if (empty($transactionCheck)) {
                throw new \Exception('Transaction not found or inactive');
            }

            DB::beginTransaction();

            $now = now();
            $payload = [
                'sign_name' => $signName,
                'sign_image' => $signImage,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'chk_address' => $chkAddress,
                'inactive' => 0,
                'update_by' => 1,
                'updated_at' => $now,
            ];
            if ($signType !== null) {
                $payload['sign_type'] = $signType;
            }

            $existing = null;
            if ($signType !== null) {
                $existing = DB::table('tb_transaction_sign')
                    ->where('transaction_id', $transactionId)
                    ->where('inactive', 0)
                    ->where('sign_type', $signType)
                    ->orderByDesc('id')
                    ->first();
            }

            if ($existing) {
                DB::table('tb_transaction_sign')->where('id', $existing->id)->update($payload);
                $signatureId = $existing->id;
            } else {
                $nextSeq = (int) (DB::table('tb_transaction_sign')->where('transaction_id', $transactionId)->max('seq') ?? 0) + 1;
                $signatureId = DB::table('tb_transaction_sign')->insertGetId(array_merge($payload, [
                    'transaction_id' => $transactionId,
                    'seq' => $nextSeq,
                    'created_at' => $now,
                ]));
            }

            DB::commit();

            if ($signType === 'fac') {
                $transaction = Transaction::find($transactionId);
                if ($transaction) {
                    $statusService = app(\App\Services\TransactionCollectionStatusService::class);
                    $tx = $transaction->fresh();
                    if ($tx->checked_in_at && ! $tx->hospital_checked_out_at && ! $tx->completed_at) {
                        $statusService->checkOutHospital($tx, $request->user()?->id ?? 1);
                        $tx = $tx->fresh();
                    }
                    $statusService->completeAtFactory($tx, $request->user()?->id ?? 1);
                }
            }

            $actorId = (int) ($request->user()?->id ?? 0);
            if ($actorId > 0) {
                app(MobileHospitalBuiltListCache::class)->forgetForUser($actorId);
                app(MobileHomeCollectionStatsCache::class)->forgetForUser($actorId);
                $gateUser = MobileAuthUserResolver::toUser($request->user());
                app(MobileFactoryBuiltListCache::class)->forget($gateUser);
                app(\App\Services\Mobile\MobileTransactionEmpEnvelopeCache::class)->forget((int) $transactionId);
            }

            $data = [
                'signature_id' => $signatureId,
                'transaction_id' => $transactionId,
                'status' => $signType === 'fac' ? 'completed' : 'signed',
            ];
            $msg = 'Signature saved successfully';
        } catch (\Throwable $e) {
            DB::rollBack();
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

    /**
     * Load signature PNGs for preview (mobile Flutter: transection_id).
     */
    public function getSignature(Request $request)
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

            $map = ['tes' => '', 'hos' => '', 'fac' => ''];
            foreach ($signs as $s) {
                $type = strtolower((string) ($s->sign_type ?? ''));
                if (! isset($map[$type]) || $map[$type] !== '') {
                    continue;
                }
                $map[$type] = (string) ($s->sign_image ?? '');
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
}
