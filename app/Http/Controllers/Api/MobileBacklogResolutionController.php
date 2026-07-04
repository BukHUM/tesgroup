<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mobile\MobileEmployeeTransactionScope;
use App\Services\TransactionBacklogResolutionService;
use App\Support\BacklogResolutionPolicy;
use App\Support\TransactionBacklogReason;
use App\Support\TransactionBacklogScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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
        $request->validate([
            'ids' => 'required|array|min:1|max:'.TransactionBacklogScope::MAX_BATCH,
            'ids.*' => 'integer',
            'action' => 'required|in:'.implode(',', TransactionBacklogScope::RESOLVE_ACTIONS),
            'reason_code' => 'required|string|max:64',
            'reason_note' => 'nullable|string|max:1000',
            'target_doc_date' => 'nullable|date|required_if:action,merge_to_date',
        ]);

        /** @var User $user */
        $user = $request->user();
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));

        if (! BacklogResolutionPolicy::canResolve($user)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่มีสิทธิ์จัดการงานค้าง — ติดต่อเจ้าหน้าที่โรงกำจัดหรือผู้ดูแลระบบ',
            ], 403);
        }

        if (! $this->userCanAccessTransactions($user, $ids)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่มีสิทธิ์จัดการรายการที่เลือก',
            ], 403);
        }

        try {
            $result = $this->resolution->apply(
                $ids,
                $request->string('action')->toString(),
                $request->string('reason_code')->toString(),
                $request->input('reason_note'),
                $request->input('target_doc_date'),
                $user,
                'mobile',
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "จัดการงานค้างสำเร็จ {$result['processed']} รายการ",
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
