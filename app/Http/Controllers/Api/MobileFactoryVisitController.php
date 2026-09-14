<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\MyUser;
use App\Models\User;
use App\Services\Factory\FactoryApprovalService;
use App\Services\Factory\FactoryVisitPresenter;
use App\Services\Factory\FactoryVisitService;
use App\Services\Factory\FactoryWeighingService;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileMenuGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileFactoryVisitController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly FactoryVisitService $visits,
        private readonly FactoryWeighingService $weighing,
        private readonly FactoryApprovalService $approval,
        private readonly MobileMenuGate $menuGate,
    ) {}

    public function list(Request $request): JsonResponse
    {
        $date = $request->input('date', now()->format('Y-m-d'));
        $routeIds = $this->routeIdsForFactoryVisitList($request);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => $this->visits->listForDate((string) $date, $routeIds),
            'message' => '',
        ]);
    }

    public function eligible(Request $request): JsonResponse
    {
        $request->validate([
            'car_id' => 'required|integer|min:1',
            'factory_id' => 'required|integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = $request->input('date', now()->format('Y-m-d'));
        $routeIds = $this->routeIdsForFactoryVisitList($request);

        $rows = $this->visits->findEligibleForCar(
            (int) $request->car_id,
            (int) $request->factory_id,
            (string) $date,
            $routeIds,
        );

        $data = $rows->map(fn ($tx) => [
            'transaction_id' => (int) $tx->id,
            'hospital_name' => $tx->hospital?->hospital_name ?? '',
            'route_parent_zone_id' => (int) $tx->route_parent_zone_id,
        ])->values()->all();

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => $data,
            'message' => '',
        ]);
    }

    public function open(Request $request): JsonResponse
    {
        $request->validate([
            'car_id' => 'required|integer|min:1',
            'factory_id' => 'required|integer|min:1',
            'transaction_ids' => 'required|array|min:1',
            'transaction_ids.*' => 'integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        try {
            $result = $this->visits->openVisit(
                (int) $request->car_id,
                (int) $request->factory_id,
                array_map('intval', $request->input('transaction_ids', [])),
                (int) ($request->user()?->id ?? 0),
                $request->input('date'),
            );
        } catch (\InvalidArgumentException $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($result['ok'] ?? false) {
            $this->forgetFactoryListCache($request);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'data' => $result['visit'] ?? [],
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 422);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $gateUser = MobileAuthUserResolver::toUser($request->user());
            $canMenu = $gateUser !== null && $this->menuGate->allows($gateUser, 'factory_visit');
            $data = $this->detailPayload($id, $gateUser, $canMenu);
        } catch (\InvalidArgumentException $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 404);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => $data,
            'message' => '',
        ]);
    }

    public function weighGross(Request $request, int $id): JsonResponse
    {
        $request->validate(['weight_kg' => 'required|numeric|min:0.01']);

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $visit = $this->weighing->recordGross($visit, (float) $request->weight_kg, (int) ($request->user()?->id ?? 0));
        } catch (\InvalidArgumentException $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        $this->forgetFactoryListCache($request);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => app(FactoryVisitPresenter::class)->listItem($visit),
            'message' => 'บันทึกชั่งรถมีของแล้ว',
        ]);
    }

    public function markUnloaded(Request $request, int $id): JsonResponse
    {
        try {
            $visit = $this->visits->findVisitOrFail($id);
            $visit = $this->visits->markUnloaded($visit, (int) ($request->user()?->id ?? 0));
        } catch (\InvalidArgumentException $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        $this->forgetFactoryListCache($request);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => app(FactoryVisitPresenter::class)->listItem($visit),
            'message' => 'บันทึกลงถังแล้ว',
        ]);
    }

    public function weighTare(Request $request, int $id): JsonResponse
    {
        $weightKg = $request->input('weight_kg');
        if ($weightKg === null || $weightKg === '' || ! is_numeric($weightKg) || (float) $weightKg < 0.01) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'กรุณาระบุน้ำหนักรถเปล่า (กก.) มากกว่า 0',
            ], 422);
        }

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $visit = $this->weighing->recordTare($visit, (float) $weightKg, (int) ($request->user()?->id ?? 0));
        } catch (\InvalidArgumentException $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        $this->forgetFactoryListCache($request);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => app(FactoryVisitPresenter::class)->listItem($visit),
            'message' => 'บันทึกชั่งรถเปล่าแล้ว — พร้อมอนุมัติ',
        ]);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $gateUser = MobileAuthUserResolver::toUser($request->user());
        if ($gateUser === null || ! $this->menuGate->allows($gateUser, 'factory_visit')) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'ไม่มีสิทธิ์อนุมัติรับมอบ — รอเจ้าหน้าที่โรงกำจัด',
            ], 403);
        }

        $request->validate([
            'transaction_ids' => 'nullable|array',
            'transaction_ids.*' => 'integer|min:1',
            'sign_name' => 'required|string|max:255',
            'base64' => 'required_without:sign_image|string',
            'sign_image' => 'required_without:base64|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'chk_address' => 'nullable|string|max:500',
        ]);

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $ids = $request->has('transaction_ids')
                ? array_map('intval', $request->input('transaction_ids', []))
                : null;
            $signImage = trim((string) ($request->input('sign_image') ?? $request->input('base64') ?? ''));
            $result = $this->approval->approve(
                $visit,
                $ids,
                (int) ($request->user()?->id ?? 0),
                trim((string) $request->input('sign_name', '')),
                $signImage,
                $request->filled('latitude') ? (float) $request->input('latitude') : null,
                $request->filled('longitude') ? (float) $request->input('longitude') : null,
                $request->filled('chk_address') ? trim((string) $request->input('chk_address')) : null,
            );
        } catch (\Throwable $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($result['ok'] ?? false) {
            $this->forgetFactoryListCache($request);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'data' => $result['ok']
                ? $this->detailPayload($id, $gateUser, true)
                : [],
            'message' => $result['message'],
            'approved_count' => $result['approved_count'],
        ], $result['ok'] ? 200 : 422);
    }

    public function updateCargoWeights(Request $request, int $id, int $transaction): JsonResponse
    {
        $gateUser = MobileAuthUserResolver::toUser($request->user());
        if ($gateUser === null || ! $this->menuGate->allows($gateUser, 'factory_visit')) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'ไม่มีสิทธิ์แก้ไขน้ำหนักบรรทุก',
            ], 403);
        }

        $request->validate([
            'details' => 'required|array|min:1',
            'details.*.qrcode' => 'nullable|string|max:50',
            'details.*.gross_weight' => 'required|numeric|min:0.01',
        ]);

        $detailRows = array_values(array_filter(
            $request->input('details', []),
            fn ($row) => is_array($row) && ($row['gross_weight'] ?? '') !== '',
        ));

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $result = $this->visits->updatePendingCargoWeights(
                $visit,
                $transaction,
                $detailRows,
                (int) $gateUser->id,
            );
        } catch (\Throwable $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($result['ok'] ?? false) {
            $this->forgetFactoryListCache($request);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => ($result['ok'] ?? false) ? 'true' : 'false',
            'data' => ($result['ok'] ?? false)
                ? $this->detailPayload($id, $gateUser, true)
                : [],
            'message' => $result['message'] ?? '',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    public function requestWeightEdit(Request $request, int $id, int $transaction): JsonResponse
    {
        $gateUser = MobileAuthUserResolver::toUser($request->user());
        if ($gateUser === null || ! $this->menuGate->allows($gateUser, 'factory_visit')) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'ไม่มีสิทธิ์ขอแก้ไขน้ำหนัก',
            ], 403);
        }

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $result = $this->visits->requestWeightEdit(
                $visit,
                $transaction,
                (string) $request->input('reason'),
                (int) $gateUser->id,
            );
        } catch (\Throwable $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => ($result['ok'] ?? false) ? 'true' : 'false',
            'data' => ($result['ok'] ?? false)
                ? $this->detailPayload($id, $gateUser, true)
                : [],
            'message' => $result['message'] ?? '',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    public function reopen(Request $request, int $id, int $transaction): JsonResponse
    {
        $gateUser = MobileAuthUserResolver::toUser($request->user());
        if ($gateUser === null || ! $this->menuGate->allows($gateUser, 'factory_visit')) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'ไม่มีสิทธิ์เปิดแก้ไขรายการ',
            ], 403);
        }

        if (! $gateUser->isAdmin()) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => 'เฉพาะ Super Admin อนุมัติเปิดแก้ไขรายการที่รับมอบแล้วได้',
            ], 403);
        }

        try {
            $visit = $this->visits->findVisitOrFail($id);
            $result = $this->approval->reopenForEdit($visit, $transaction, (int) $gateUser->id);
        } catch (\Throwable $e) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => [],
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($result['ok'] ?? false) {
            $this->forgetFactoryListCache($request);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => ($result['ok'] ?? false) ? 'true' : 'false',
            'data' => ($result['ok'] ?? false)
                ? $this->detailPayload($id, $gateUser, true)
                : [],
            'message' => $result['message'] ?? '',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(int $visitId, ?User $viewer, bool $canUseFactoryVisitMenu): array
    {
        $data = $this->visits->show($visitId, $viewer, $canUseFactoryVisitMenu);
        $data['can_approve'] = $canUseFactoryVisitMenu;

        return $data;
    }

    private function forgetFactoryListCache(Request $request): void
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user !== null) {
            app(MobileFactoryBuiltListCache::class)->forget($user);
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }
    }

    /**
     * Sanctum auth is {@see MyUser} — resolve to {@see User} before workRouteIds().
     * ให้ตรงหน้าเว็บ factory-visits (ไม่ bypass สายงานเพราะ Demo Mode)
     *
     * @return list<int>|null
     */
    private function routeIdsForFactoryVisitList(Request $request): ?array
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return null;
        }

        return $user->workRouteIds();
    }
}
