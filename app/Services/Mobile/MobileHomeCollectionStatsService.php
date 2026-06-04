<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * สถิติหน้าแรกแอปมือถือ — เฉพาะรายการที่พนักงานเป็นคนขับ/ลูกทีม (Admin เห็นทั้งหมด).
 */
class MobileHomeCollectionStatsService
{
    /**
     * @return array<string, int|string>
     */
    public function statsForUser(int $userId): array
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return $this->emptyStats(now()->format('Y-m-d'), $userId);
        }

        $today = now()->format('Y-m-d');
        $superUser = $user->bypassesMobileEmployeeScope();
        $bypassWorkRouteScope = app(MobileRemoteConfigService::class)
            ->shouldBypassWorkRouteScopeForUser($user);
        $personnelScoped = MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user);

        $todayBase = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->whereDate('doc_date', $today);
        self::constrainActiveHospital($todayBase);
        if ($personnelScoped) {
            MobileEmployeeTransactionScope::constrainForUser($todayBase, $user);
        }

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
        if ($personnelScoped) {
            MobileEmployeeTransactionScope::constrainForUser($overdueBase, $user);
        }

        $overdue = (int) ((clone $overdueBase)->count());

        $hospitalsBase = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->whereDate('doc_date', $today)
            ->whereNull('time_out')
            ->whereNull('completed_at');
        self::constrainActiveHospital($hospitalsBase);
        if ($personnelScoped) {
            MobileEmployeeTransactionScope::constrainForUser($hospitalsBase, $user);
        }

        $hospitalsDue = (int) ((clone $hospitalsBase)
            ->distinct()
            ->count('hospital_id'));

        $listQuery = app(MobileOpenTransactionListQuery::class);
        $scheduledDue = $listQuery->countHospitalScheduledDueForUser($user);
        $pendingBacklog = $listQuery->countHospitalPastPendingForUser($user);

        $completed = (int) ($row->completed ?? 0);
        $inProgress = (int) ($row->in_progress ?? 0);
        $remaining = (int) ($row->remaining ?? 0);
        $total = $completed + $inProgress + $remaining;

        return [
            'stat_date' => $today,
            'user_id' => $userId,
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

    /**
     * @return array<string, int|string|bool|array<int, int>>
     */
    private static function constrainActiveHospital(Builder $query): Builder
    {
        return MobileOpenTransactionListQuery::constrainActiveHospital($query, 'tb_transaction');
    }

    private function emptyStats(string $today, int $userId): array
    {
        return [
            'stat_date' => $today,
            'user_id' => $userId,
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
