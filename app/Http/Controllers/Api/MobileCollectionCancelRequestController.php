<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\CollectionCancelRequestService;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Support\CollectionCancelReason;
use App\Support\CollectionCancelStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileCollectionCancelRequestController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly CollectionCancelRequestService $requests,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบข้อมูลผู้ใช้ — ออกจากระบบแล้วเข้าใหม่',
                'data' => [],
            ], 401);
        }

        $validated = $request->validate([
            'transaction_id' => ['required', 'integer', 'min:1'],
            'reason_code' => ['required', 'string', 'max:32'],
            'reason_note' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $result = $this->requests->submit($validated, $user);
        if ($result['ok']) {
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['request'] ?? [],
            'reason_options' => CollectionCancelReason::apiOptions(),
        ], $result['ok'] ? 200 : (int) ($result['http'] ?? 422));
    }

    public function index(Request $request): JsonResponse
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบข้อมูลผู้ใช้ — ออกจากระบบแล้วเข้าใหม่',
                'data' => [],
            ], 401);
        }

        $status = (string) $request->query('status', CollectionCancelStatus::PENDING);
        $rows = $this->requests->listForReviewer($user, $status);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => $rows->map(fn ($row) => $this->requests->toApiRow($row))->values()->all(),
            'pending_count' => $this->requests->pendingCountForUser($user),
            'reason_options' => CollectionCancelReason::apiOptions(),
        ]);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        return $this->review($request, $id, approve: true);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->review(
            $request,
            $id,
            approve: false,
            rejectReason: $request->input('reject_reason'),
        );
    }

    public function withdraw(Request $request, int $id): JsonResponse
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบข้อมูลผู้ใช้ — ออกจากระบบแล้วเข้าใหม่',
                'data' => [],
            ], 401);
        }

        $result = $this->requests->withdraw($id, $user);
        if ($result['ok']) {
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => [],
        ], $result['ok'] ? 200 : (int) ($result['http'] ?? 422));
    }

    private function review(
        Request $request,
        int $id,
        bool $approve,
        ?string $rejectReason = null,
    ): JsonResponse {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบข้อมูลผู้ใช้ — ออกจากระบบแล้วเข้าใหม่',
                'data' => [],
            ], 401);
        }

        $result = $approve
            ? $this->requests->approve($id, $user)
            : $this->requests->reject($id, $user, $rejectReason);

        if ($result['ok']) {
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => [],
        ], $result['ok'] ? 200 : (int) ($result['http'] ?? 422));
    }
}
