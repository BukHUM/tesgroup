<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileEmployeeTransactionScope;
use App\Services\TransactionBacklogResolutionService;
use App\Support\BacklogResolutionPolicy;
use App\Support\TransactionBacklogReason;
use App\Support\TransactionBacklogScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class MobileBacklogResolutionController extends Controller
{
    public function __construct(
        private readonly TransactionBacklogResolutionService $resolution,
    ) {}

    public function reasonOptions(): JsonResponse
    {
        $options = [];
        foreach (TransactionBacklogReason::options() as $code => $label) {
            $options[] = ['code' => $code, 'label' => $label];
        }

        return response()->json([
            'success' => true,
            'max_batch' => TransactionBacklogScope::MAX_BATCH,
            'reasons' => $options,
            'actions' => [
                ['code' => 'cancel', 'label' => TransactionBacklogReason::actionLabel('cancel')],
                ['code' => 'merge_to_today', 'label' => TransactionBacklogReason::actionLabel('merge_to_today')],
                ['code' => 'merge_to_date', 'label' => TransactionBacklogReason::actionLabel('merge_to_date')],
            ],
        ]);
    }

    public function resolve(Request $request): JsonResponse
    {
        $maxBatch = TransactionBacklogScope::MAX_BATCH;
        $request->validate(
            [
                'ids' => "required|array|min:1|max:{$maxBatch}",
                'ids.*' => 'integer',
                'action' => 'required|in:'.implode(',', TransactionBacklogScope::RESOLVE_ACTIONS),
                'reason_code' => 'required|string|max:64',
                'reason_note' => 'nullable|string|max:1000',
                'target_doc_date' => 'nullable|date|required_if:action,merge_to_date',
            ],
            [
                'ids.max' => "เลือกได้สูงสุด {$maxBatch} รายการต่อครั้ง — แบ่งทำเป็นชุด หรือลดจำนวนที่เลือก",
                'ids.required' => 'กรุณาเลือกรายการอย่างน้อย 1 รายการ',
                'ids.min' => 'กรุณาเลือกรายการอย่างน้อย 1 รายการ',
            ],
        );

        $user = MobileAuthUserResolver::toUser($request->user());
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));
        $action = $request->string('action')->toString();
        $reasonCode = $request->string('reason_code')->toString();

        if ($user === null) {
            Log::warning('[BACKLOG_RESOLVE] auth user unresolved', [
                'auth_id' => $request->user()?->getAuthIdentifier(),
                'ids_count' => count($ids),
                'action' => $action,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลผู้ใช้ — ออกจากระบบแล้วเข้าใหม่',
            ], 401);
        }

        if (! BacklogResolutionPolicy::canResolve($user)) {
            Log::warning('[BACKLOG_RESOLVE] permission denied', [
                'user_id' => $user->id,
                'ids_count' => count($ids),
                'action' => $action,
                'reason_code' => $reasonCode,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'ไม่มีสิทธิ์จัดการงานค้าง — ติดต่อเจ้าหน้าที่โรงกำจัดหรือผู้ดูแลระบบ',
            ], 403);
        }

        if (! $this->userCanAccessTransactions($user, $ids)) {
            Log::warning('[BACKLOG_RESOLVE] scope denied', [
                'user_id' => $user->id,
                'ids' => $ids,
                'action' => $action,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'ไม่มีสิทธิ์จัดการรายการที่เลือก (อยู่นอกสายงาน/ขอบเขตของคุณ)',
            ], 403);
        }

        try {
            $result = $this->resolution->apply(
                $ids,
                $action,
                $reasonCode,
                $request->input('reason_note'),
                $request->input('target_doc_date'),
                $user,
                'mobile',
            );
        } catch (InvalidArgumentException $e) {
            Log::warning('[BACKLOG_RESOLVE] invalid argument', [
                'user_id' => $user->id,
                'ids' => $ids,
                'action' => $action,
                'reason_code' => $reasonCode,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            Log::error('[BACKLOG_RESOLVE] failed', [
                'user_id' => $user->id,
                'ids' => $ids,
                'action' => $action,
                'reason_code' => $reasonCode,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'จัดการงานค้างไม่สำเร็จ: '.$e->getMessage(),
            ], 500);
        }

        if (($result['processed'] ?? 0) === 0) {
            $skipReasons = collect($result['skipped'] ?? [])
                ->map(fn ($row) => trim((string) ($row['reason'] ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();
            $detail = $skipReasons !== []
                ? implode('; ', $skipReasons)
                : 'ไม่มีรายการที่จัดการได้';

            Log::warning('[BACKLOG_RESOLVE] none processed', [
                'user_id' => $user->id,
                'ids' => $ids,
                'action' => $action,
                'skipped' => $result['skipped'] ?? [],
            ]);

            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถจัดการงานค้างได้ — '.$detail,
                'processed' => 0,
                'skipped' => $result['skipped'] ?? [],
            ], 422);
        }

        $message = "จัดการงานค้างสำเร็จ {$result['processed']} รายการ";
        if (($result['skipped'] ?? []) !== []) {
            $message .= ' · ข้าม '.count($result['skipped']).' รายการ';
        }

        Log::info('[BACKLOG_RESOLVE] ok', [
            'user_id' => $user->id,
            'action' => $action,
            'processed' => $result['processed'],
            'skipped_count' => count($result['skipped'] ?? []),
            'batch_id' => $result['batch_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'batch_id' => $result['batch_id'],
            'processed' => $result['processed'],
            'skipped' => $result['skipped'],
            'resolutions' => $result['resolutions'],
        ]);
    }

    /**
     * @param  list<int>  $ids
     */
    private function userCanAccessTransactions(User $user, array $ids): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        $query = DB::table('tb_transaction')->whereIn('id', $ids);
        MobileEmployeeTransactionScope::constrainForUser($query, $user, 'tb_transaction');

        return (int) $query->count() === count($ids);
    }
}
