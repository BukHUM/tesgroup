<?php

namespace App\Services\Mobile;

use App\Models\Dashboard;
use App\Models\User;
use App\Services\CollectionCancelRequestService;
use App\Support\FactoryOpsIndexTransactions;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use App\Support\TransactionBacklogScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * สถิติหน้าแรกแอปมือถือ — scope ให้ตรงกับรายการเก็บขน
 * (employee / work_routes สำหรับโรงกำจัด / organization สำหรับ Super Admin).
 *
 * มุมมองคนขับรถ/เก็บขน: ชั่งทั้งคันเสร็จ (tare / รออนุมัติ) = งานของเค้าเสร็จ → นับใน「เสร็จสิ้น」
 * ไม่นับใน「กำลังดำเนินการ」อีก — ฝ่ายปฏิบัติการดูคิวอนุมัติจาก factory_ops_stats
 */
class MobileHomeCollectionStatsService
{
    public const SCOPE_EMPLOYEE = 'employee';

    public const SCOPE_WORK_ROUTES = 'work_routes';

    public const SCOPE_ORGANIZATION = 'organization';

    public function __construct(
        private readonly MobileHomeLayoutResolver $homeLayout,
    ) {}

    /**
     * @return array<string, int|string|bool|array<int, int>>
     */
    public function statsForUser(int $userId): array
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return $this->emptyStats(now()->format('Y-m-d'), $userId, self::SCOPE_EMPLOYEE);
        }

        $today = now()->format('Y-m-d');
        $scope = $this->resolveStatsScope($user);
        $superUser = $user->bypassesMobileEmployeeScope();
        $bypassWorkRouteScope = app(MobileRemoteConfigService::class)
            ->shouldBypassWorkRouteScopeForUser($user);
        $personnelScoped = $scope === self::SCOPE_EMPLOYEE
            && MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user);

        $todayBase = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->whereDate('doc_date', $today);
        self::constrainActiveHospital($todayBase);
        $this->applyScope($todayBase, $user, $scope);

        $driverDoneSql = $this->driverWeighCompleteSql('tb_transaction');

        $row = (clone $todayBase)->selectRaw("
                COALESCE(SUM(CASE
                    WHEN completed_at IS NOT NULL OR ({$driverDoneSql}) THEN 1
                    ELSE 0 END), 0) as completed,
                COALESCE(SUM(CASE
                    WHEN completed_at IS NULL
                        AND NOT ({$driverDoneSql})
                        AND (
                            departure_started_at IS NOT NULL
                            OR checked_in_at IS NOT NULL
                            OR hospital_checked_out_at IS NOT NULL
                        ) THEN 1 ELSE 0 END), 0) as in_progress,
                COALESCE(SUM(CASE
                    WHEN completed_at IS NULL
                        AND NOT ({$driverDoneSql})
                        AND departure_started_at IS NULL
                        AND checked_in_at IS NULL
                        AND hospital_checked_out_at IS NULL
                    THEN 1 ELSE 0 END), 0) as remaining
            ")->first();

        $overdueBase = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->where('doc_date', '<', $today)
            ->whereNull('completed_at')
            ->whereNull('checked_in_at')
            ->whereNull('time_out');
        self::constrainActiveHospital($overdueBase);
        $this->applyScope($overdueBase, $user, $scope);

        $overdue = (int) ((clone $overdueBase)->count());

        $hospitalsBase = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->whereDate('doc_date', $today)
            ->whereNull('time_out')
            ->whereNull('completed_at');
        self::constrainActiveHospital($hospitalsBase);
        $this->applyScope($hospitalsBase, $user, $scope);

        $hospitalsDue = (int) ((clone $hospitalsBase)
            ->distinct()
            ->count('hospital_id'));

        $listQuery = app(MobileOpenTransactionListQuery::class);
        if ($scope === self::SCOPE_EMPLOYEE) {
            $scheduledDue = $listQuery->countHospitalScheduledDueForUser($user);
            $pendingBacklog = $listQuery->countHospitalPastPendingForUser($user);
        } else {
            $scheduledDue = $this->countScheduledDueForScope($user, $scope);
            $pendingBacklog = $this->countPastPendingForScope($user, $scope);
        }

        $factoryOps = $this->factoryOpsCounts($user, $scope, $today);

        $completed = (int) ($row->completed ?? 0);
        $inProgress = (int) ($row->in_progress ?? 0);
        $remaining = (int) ($row->remaining ?? 0);
        $total = $completed + $inProgress + $remaining;

        return [
            'stat_date' => $today,
            'user_id' => $userId,
            'stats_scope' => $scope,
            'layout_code' => $this->homeLayout->resolveForUser($user)['code'],
            'scoped' => $personnelScoped,
            'mobile_super_user' => $superUser,
            'bypass_work_route_scope' => $bypassWorkRouteScope,
            'work_route_ids' => $bypassWorkRouteScope ? [] : $user->workRouteIds(),
            'total' => $total,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'remaining' => $remaining,
            'pending' => $inProgress + $remaining,
            'overdue' => $overdue,
            'hospitals_due' => $hospitalsDue,
            'scheduled_due' => $scheduledDue,
            'pending_backlog' => $pendingBacklog,
            'pending_factory_approval_visits' => $factoryOps['visits'],
            'pending_factory_approval_transactions' => $factoryOps['transactions'],
            'factory_approved_visits_today' => $factoryOps['approved_today'],
            'pending_collection_cancel_requests' => app(CollectionCancelRequestService::class)
                ->pendingCountForUser($user),
        ];
    }

    /**
     * SQL fragment: true when driver finished full-truck weigh (tare / pending approval+).
     */
    public function driverWeighCompleteSql(string $transactionAlias = 'tb_transaction'): string
    {
        if (
            ! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            return '0';
        }

        $statuses = implode(',', array_map(
            static fn (string $s): string => "'".$s."'",
            [
                FactoryVisitStatus::TARE_WEIGHED,
                FactoryVisitStatus::PENDING_APPROVAL,
                FactoryVisitStatus::APPROVED,
                FactoryVisitStatus::CLOSED,
            ],
        ));

        return "EXISTS (
            SELECT 1
            FROM tb_factory_visit_transaction fvt_stats
            INNER JOIN tb_factory_visit fv_stats
                ON fv_stats.id = fvt_stats.factory_visit_id
                AND fv_stats.inactive = 0
            WHERE fvt_stats.transaction_id = {$transactionAlias}.id
              AND (
                fv_stats.tare_weight_kg IS NOT NULL
                OR fv_stats.status IN ({$statuses})
              )
        )";
    }

    /**
     * @return array{visits: int, transactions: int, approved_today: int}
     */
    private function factoryOpsCounts(User $user, string $scope, string $today): array
    {
        $empty = ['visits' => 0, 'transactions' => 0, 'approved_today' => 0];
        if (
            ! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
            || ! SchemaCache::hasTable('tb_transaction')
        ) {
            return $empty;
        }

        $pendingStatuses = [
            FactoryVisitStatus::TARE_WEIGHED,
            FactoryVisitStatus::PENDING_APPROVAL,
        ];

        $visitsQ = DB::table('tb_factory_visit as fv')
            ->join('tb_factory_visit_transaction as fvt', 'fvt.factory_visit_id', '=', 'fv.id')
            ->join('tb_transaction as t', 't.id', '=', 'fvt.transaction_id')
            ->where('fv.inactive', 0)
            ->whereDate('fv.visit_date', '<=', $today)
            ->whereIn('fv.status', $pendingStatuses);
        FactoryOpsIndexTransactions::constrainVisibleOnDate($visitsQ, $today, 't');
        $this->applyFactoryVisitScope($visitsQ, $user, $scope, 'fv');
        $visits = (int) $visitsQ->distinct()->count('fv.id');

        $txQ = DB::table('tb_factory_visit_transaction as fvt')
            ->join('tb_factory_visit as fv', 'fv.id', '=', 'fvt.factory_visit_id')
            ->join('tb_transaction as t', 't.id', '=', 'fvt.transaction_id')
            ->where('fv.inactive', 0)
            ->whereDate('fv.visit_date', '<=', $today)
            ->whereIn('fv.status', $pendingStatuses)
            ->where('fvt.approval_status', FactoryVisitStatus::APPROVAL_PENDING);
        FactoryOpsIndexTransactions::constrainVisibleOnDate($txQ, $today, 't');
        $this->applyFactoryVisitScope($txQ, $user, $scope, 'fv');
        $transactions = (int) $txQ->count();

        $approvedQ = DB::table('tb_factory_visit')
            ->where('inactive', 0)
            ->whereDate('visit_date', $today)
            ->whereIn('status', [
                FactoryVisitStatus::APPROVED,
                FactoryVisitStatus::CLOSED,
            ]);
        $this->applyFactoryVisitScope($approvedQ, $user, $scope);
        $approvedToday = (int) $approvedQ->count();

        return [
            'visits' => $visits,
            'transactions' => $transactions,
            'approved_today' => $approvedToday,
        ];
    }

    private function applyFactoryVisitScope(
        Builder $query,
        User $user,
        string $scope,
        string $alias = 'tb_factory_visit',
    ): void {
        if ($scope === self::SCOPE_ORGANIZATION) {
            return;
        }

        if ($scope === self::SCOPE_WORK_ROUTES || $scope === self::SCOPE_EMPLOYEE) {
            $routeIds = $user->workRouteIds();
            if ($routeIds !== []) {
                $query->whereIn($alias.'.route_parent_zone_id', $routeIds);
            }
        }
    }

    public function resolveStatsScope(User $user): string
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return self::SCOPE_ORGANIZATION;
        }

        // ให้ตรงกับรายการเก็บขน — โรงกำจัดดูตามสายงาน · คนขับ/ปฏิบัติการตามงานของตัวเอง
        if (MobileOpenTransactionListQuery::appliesWorkRouteListScope($user)) {
            return self::SCOPE_WORK_ROUTES;
        }

        return self::SCOPE_EMPLOYEE;
    }

    private function applyScope(Builder $query, User $user, string $scope, string $alias = 'tb_transaction'): void
    {
        if ($scope === self::SCOPE_EMPLOYEE) {
            if (MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user)) {
                MobileEmployeeTransactionScope::constrainForUser($query, $user, $alias);
            }

            return;
        }

        if ($scope === self::SCOPE_WORK_ROUTES) {
            $routeIds = $user->workRouteIds();
            if ($routeIds !== []) {
                $query->whereIn($alias.'.route_parent_zone_id', $routeIds);
            }
        }
    }

    private function countPastPendingForScope(User $user, string $scope): int
    {
        $today = now()->format('Y-m-d');

        $query = DB::table('tb_transaction as a');
        TransactionBacklogScope::applyPastBacklogConstraints($query, $today, 'a');

        MobileOpenTransactionListQuery::constrainActiveHospital($query, 'a');
        $this->applyScope($query, $user, $scope, 'a');

        return (int) $query->count();
    }

    private function countScheduledDueForScope(User $user, string $scope): int
    {
        $today = now()->format('Y-m-d');
        $isoDay = (int) now()->isoWeekday();
        $dayPath = '$.days."'.$isoDay.'"';
        $enabledPath = $dayPath.'.enabled';
        $slotsPath = $dayPath.'.slots';
        $scheduleEnabledSql = "LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.collection_schedule, '{$enabledPath}')), 'false'))";
        $scheduleSlotsSql = 'COALESCE(JSON_LENGTH(JSON_EXTRACT(b.collection_schedule, \''.$slotsPath.'\')), 0)';

        $query = DB::table('tb_transaction as a')
            ->join('tb_hospital as b', function ($join): void {
                $join->on('a.hospital_id', '=', 'b.id')
                    ->where('b.inactive', 0);
            })
            ->where('a.inactive', 0)
            ->whereNull('a.completed_at')
            ->where('a.hospital_id', '>', 0)
            ->whereDate('a.doc_date', '<', $today)
            ->whereRaw("{$scheduleEnabledSql} IN ('true', '1')")
            ->whereRaw("{$scheduleSlotsSql} > 0");

        $this->applyScope($query, $user, $scope, 'a');

        return (int) $query->count();
    }

    private static function constrainActiveHospital(Builder $query): Builder
    {
        return MobileOpenTransactionListQuery::constrainActiveHospital($query, 'tb_transaction');
    }

    /**
     * @return array<string, int|string|bool|array<int, int>>
     */
    private function emptyStats(string $today, int $userId, string $scope): array
    {
        return [
            'stat_date' => $today,
            'user_id' => $userId,
            'stats_scope' => $scope,
            'layout_code' => Dashboard::CODE_DEFAULT,
            'scoped' => false,
            'mobile_super_user' => false,
            'work_route_ids' => [],
            'total' => 0,
            'completed' => 0,
            'in_progress' => 0,
            'remaining' => 0,
            'pending' => 0,
            'overdue' => 0,
            'hospitals_due' => 0,
            'scheduled_due' => 0,
            'pending_backlog' => 0,
            'pending_factory_approval_visits' => 0,
            'pending_factory_approval_transactions' => 0,
            'factory_approved_visits_today' => 0,
            'pending_collection_cancel_requests' => 0,
        ];
    }
}
