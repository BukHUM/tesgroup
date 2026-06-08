<?php

namespace App\Services\Mobile;

use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * สถิติหน้าแรกแอปมือถือ — scope ตาม mobile home layout (employee / work_routes / organization).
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

        $row = (clone $todayBase)->selectRaw("
                COALESCE(SUM(CASE WHEN completed_at IS NOT NULL THEN 1 ELSE 0 END), 0) as completed,
                COALESCE(SUM(CASE
                    WHEN completed_at IS NULL AND (
                        departure_started_at IS NOT NULL
                        OR checked_in_at IS NOT NULL
                        OR hospital_checked_out_at IS NOT NULL
                    ) THEN 1 ELSE 0 END), 0) as in_progress,
                COALESCE(SUM(CASE
                    WHEN completed_at IS NULL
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
        ];
    }

    public function resolveStatsScope(User $user): string
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return self::SCOPE_ORGANIZATION;
        }

        $code = $this->homeLayout->resolveForUser($user)['code'];

        return match ($code) {
            Dashboard::CODE_EXECUTIVE, Dashboard::CODE_ADMIN => self::SCOPE_WORK_ROUTES,
            default => self::SCOPE_EMPLOYEE,
        };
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

        $query = DB::table('tb_transaction as a')
            ->where('a.inactive', 0)
            ->whereNull('a.completed_at')
            ->whereNull('a.time_out')
            ->where('a.hospital_id', '>', 0)
            ->whereDate('a.doc_date', '<', $today);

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

    /**
     * @return array<string, int|string|bool|array<int, int>>
     */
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
        ];
    }
}
