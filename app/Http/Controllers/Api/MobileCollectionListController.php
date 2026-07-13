<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileFactoryBuiltListCache;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Services\Mobile\MobileHospitalCollectionListBuilder;
use App\Services\Mobile\MobileListIncludeFlags;
use App\Services\Mobile\MobileListPagination;
use App\Services\Mobile\MobileMenuGate;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MobileCollectionListController extends Controller
{
    use RespondsWithMobileJson;

/**
     * Get transactions for hospital (matching old version)
     */
    public function getTransactionsHOS(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $listQuery = app(MobileOpenTransactionListQuery::class);
            $listBuilder = app(MobileHospitalCollectionListBuilder::class);
            $builtListCache = app(MobileHospitalBuiltListCache::class);
            $include = MobileListIncludeFlags::fromRequest($request);

            $pagination = MobileListPagination::fromRequest($request);
            $userLat = $request->filled('lat') ? (float) $request->input('lat') : null;
            $userLng = $request->filled('lng') ? (float) $request->input('lng') : null;
            $forceRefresh = in_array($request->input('refresh'), [1, '1', true, 'true'], true);
            $authUser = $request->user();
            $user = MobileAuthUserResolver::toUser($authUser);
            if ($user === null) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'data' => [],
                    'hoscode' => [],
                    'message' => 'กรุณาเข้าสู่ระบบใหม่',
                    'server_today' => now()->format('Y-m-d'),
                    'user_id' => 0,
                    'employee_scoped' => false,
                    'mobile_super_user' => false,
                ], 401);
            }

            $diagFetchRows = 0;
            $diagBuiltRows = 0;
            $diagScheduledDueBuilt = 0;
            $listCacheHit = false;
            [$data, $total, $listCacheHit] = $builtListCache->paginate(
                $user,
                $userLat,
                $userLng,
                $pagination,
                $forceRefresh,
                function () use (
                    $listQuery,
                    $listBuilder,
                    $user,
                    $userLat,
                    $userLng,
                    &$diagFetchRows,
                    &$diagBuiltRows,
                    &$diagScheduledDueBuilt,
                ): array {
                    $rows = $listQuery->fetchHospitalRows($user);
                    $rows = $listQuery->enrichFactoryRowsWithVisitLock($rows);
                    $diagFetchRows = count($rows);
                    $built = $listBuilder->build($rows, $userLat, $userLng);
                    $diagBuiltRows = count($built);
                    foreach ($built as $item) {
                        if (! empty($item->scheduled_due)) {
                            $diagScheduledDueBuilt++;
                        }
                    }

                    return $built;
                },
            );

            $hoscode = $include->includeHoscode ? $listQuery->fetchHospitalCodes() : [];
            $superUser = $user->bypassesMobileEmployeeScope();
            $bypassWorkRouteScope = app(MobileRemoteConfigService::class)
                ->shouldBypassWorkRouteScopeForUser($user);
            $personnelScoped = MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user);
            $todayStats = null;
            if ($include->includeStats) {
                try {
                    $forceStatsRefresh = $forceRefresh;
                    $todayStats = app(MobileHomeCollectionStatsCache::class)
                        ->statsForUser((int) $user->id, $forceStatsRefresh);
                } catch (\Throwable $statsEx) {
                    \Log::warning('mobile hos today_stats failed', [
                        'user_id' => $user->id,
                        'message' => $statsEx->getMessage(),
                    ]);
                }
            }

            $diagBacklogLive = null;
            $diagFetchLive = null;
            if ($total === 0 && is_array($todayStats)) {
                $backlog = (int) ($todayStats['pending_backlog'] ?? 0);
                $todayTotal = (int) ($todayStats['total'] ?? 0);
                if ($backlog > 0 || $todayTotal > 0) {
                    $diagBacklogLive = $listQuery->countHospitalPastPendingForUser($user);
                    if ($listCacheHit || $diagFetchRows === 0) {
                        $diagFetchLive = count($listQuery->fetchHospitalRows($user));
                    }
                    \Log::warning('mobile hos list empty but stats present', [
                        'user_id' => $user->id,
                        'pending_backlog' => $backlog,
                        'pending_backlog_live' => $diagBacklogLive,
                        'total' => $todayTotal,
                        'fetch_rows' => $diagFetchRows,
                        'fetch_rows_live' => $diagFetchLive,
                        'built_rows' => $diagBuiltRows,
                        'list_cache_hit' => $listCacheHit,
                        'force_refresh' => $forceRefresh,
                    ]);
                }
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => $success,
                'data' => $data,
                'hoscode' => $hoscode,
                'message' => $msg,
                'server_today' => now()->format('Y-m-d'),
                'user_id' => (int) $user->id,
                'employee_scoped' => $personnelScoped,
                'bypass_work_route_scope' => $bypassWorkRouteScope,
                'mobile_super_user' => $superUser,
                'today_stats' => $todayStats ?? (object) [],
                'pagination' => $pagination->meta($total),
                'list_diag' => [
                    'fetch_rows' => $diagFetchRows,
                    'built_rows' => $diagBuiltRows,
                    'returned' => count($data),
                    'cache_hit' => $listCacheHit,
                    'backlog_live' => $diagBacklogLive,
                    'fetch_live' => $diagFetchLive,
                    'scheduled_due_built' => $diagScheduledDueBuilt,
                    'query_rev' => 'hos_open_v6',
                ],
            ]);

        } catch (\Throwable $e) {
            \Log::error('mobile hos list failed', ['message' => $e->getMessage()]);
            $msg = 'ไม่สามารถโหลดรายการได้';
            $success = 'false';

            return $this->mobileJsonResponse([
                'fnsuccess' => $success,
                'data' => [],
                'hoscode' => [],
                'message' => $msg,
            ]);
        }
    }

/**
     * Get transactions for factory (Flutter ใช้โมเดลเดียวกับ HOS — ต้องคืนคอลัมน์เดียวกัน)
     */
    public function getTransactionsFAC(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        $truckLoadSummary = [
            'car_id' => 0,
            'car_no' => '',
            'bin_count' => 0,
            'bag_count' => 0,
            'tank_weight_kg' => 0.0,
            'waste_weight_kg' => 0.0,
        ];

        try {
            $authUser = $request->user();
            $user = MobileAuthUserResolver::toUser($authUser);
            if ($user === null) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'data' => [],
                    'hoscode' => [],
                    'message' => 'กรุณาเข้าสู่ระบบใหม่',
                    'truck_load_summary' => $truckLoadSummary,
                ], 401);
            }

            $pagination = MobileListPagination::fromRequest($request);
            $include = MobileListIncludeFlags::fromRequest($request);
            $listQuery = app(MobileOpenTransactionListQuery::class);
            $builtListCache = app(MobileFactoryBuiltListCache::class);
            $forceRefresh = in_array($request->input('refresh'), [1, '1', true, 'true'], true);

            $fullRows = [];
            [$data, $total] = $builtListCache->paginate(
                $user,
                $pagination,
                $forceRefresh,
                function () use ($listQuery, $user, &$fullRows): array {
                    $fullRows = $listQuery->fetchAllFactoryRowsForUser($user);

                    return $fullRows;
                },
            );

            if ($fullRows === []) {
                $fullRows = $listQuery->fetchAllFactoryRowsForUser($user);
            }

            $data = $listQuery->enrichFactoryRowsWithVisitLock($data);
            $fullRows = $listQuery->enrichFactoryRowsWithVisitLock($fullRows);
            $truckLoadSummary = $listQuery->buildTruckLoadSummaryForUser($user, $fullRows);

            $hoscode = $include->includeHoscode ? $listQuery->fetchHospitalCodes() : [];

            return $this->mobileJsonResponse([
                'fnsuccess' => $success,
                'data' => $data,
                'hoscode' => $hoscode,
                'message' => $msg,
                'pagination' => $pagination->meta($total),
                'truck_load_summary' => $truckLoadSummary,
            ]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'truck_load_summary' => $truckLoadSummary,
        ]);
    }

/**
     * Get factory and check-in data
     */
    public function getFactoryAndCheckIN(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $gateUser = MobileAuthUserResolver::toUser($request->user());
            if ($gateUser !== null) {
                $data = app(\App\Services\Mobile\MobileStartWorkFactoryService::class)
                    ->legacyFactoryListForUser($gateUser);
            } else {
                $data = Cache::remember('mobile_factory_checkin_list:v1', 600, static fn () => DB::select("
                    SELECT id, shot_name as fac_name, 'fac' as dt_group
                    FROM tb_factory
                    WHERE inactive = 0
                    ORDER BY shot_name
                "));
            }
        } catch (\Throwable $e) {
            $msg = 'โหลดโรงงานไม่สำเร็จ';
            $success = 'false';
            report($e);
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $success,
            'data' => $data,
            'tankcar' => [],
            'message' => $msg,
        ]);
    }

/**
     * Get date time server
     */
    public function getDateTimeServer(Request $request)
    {
        $msg = '';
        $success = 'true';
        $nowStr = now()->format('Y-m-d H:i:s');

        // Plain object shape so mobile can read list[0].server_datetime or serverDate (MySQL-safe; no GETDATE()).
        $data = [(object) [
            'server_datetime' => $nowStr,
            'serverDate' => $nowStr,
        ]];

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

/**
     * Home dashboard: collection stats (tb_transaction).
     *
     * Today (doc_date = today): total, completed (completed_at at factory), in_progress
     * (departure / at hospital / en route to factory), remaining (not started). Also overdue and
     * distinct hospitals with open jobs today.
     */
    public function getHomeCollectionStats(Request $request)
    {
        $msg = '';
        $success = 'true';
        $data = [];

        try {
            $gateUser = MobileAuthUserResolver::toUser($request->user());
            if ($gateUser === null) {
                return response()->json([
                    'fnsuccess' => 'false',
                    'data' => [],
                    'message' => 'ไม่พบข้อมูลผู้ใช้',
                    'appver' => $this->mobileApiAppVersion(),
                ], 200);
            }

            $menuGate = app(MobileMenuGate::class);
            // อนุญาตถ้ามี widget สถิติ หรือมีเมนูรายการเก็บขน (หน้า hub ใช้ today_stats อยู่แล้ว)
            $canViewStats = $menuGate->allowsWidget($gateUser, 'collection_stats')
                || $menuGate->allows($gateUser, 'collection');
            if (! $canViewStats) {
                return $menuGate->denyWidgetResponse('collection_stats');
            }

            $forceRefresh = in_array($request->input('refresh'), [1, '1', true, 'true'], true);
            $stats = app(MobileHomeCollectionStatsCache::class)
                ->statsForUser((int) $gateUser->id, $forceRefresh);
            $data = [(object) $stats];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ]);
    }

}
