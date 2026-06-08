<?php

namespace App\Services\Mobile;

use App\Models\Dashboard;
use App\Models\User;
use App\Services\Dashboard\DashboardStatsService;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mobile executive home BI — scoped summary, status breakdown, weight trend, top hospitals.
 */
class MobileExecutiveOverviewService
{
    public function __construct(
        private readonly MobileHomeCollectionStatsService $statsScope,
        private readonly MobileHomeLayoutResolver $homeLayout,
        private readonly DashboardStatsService $dashboardStats,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overviewForUser(int $userId): array
    {
        $user = User::query()->find($userId);
        $today = now()->format('Y-m-d');

        if ($user === null) {
            return $this->emptyPayload($today, $userId);
        }

        $scope = $this->statsScope->resolveStatsScope($user);
        $routeIds = $this->resolveRouteIds($user, $scope);
        $layout = $this->homeLayout->resolveForUser($user);
        $stats = $this->dashboardStats->forPeriod('today', $routeIds);

        $weekStart = Carbon::parse($today)->subDays(6)->toDateString();
        $weightTrend = $this->dailyWeightTrend($weekStart, $today, $routeIds);
        $topHospitals = $this->topHospitalsByWeight($today, $today, $routeIds, 5);
        $hospitalCount = $this->distinctHospitals($today, $today, $routeIds);

        $pending = (int) ($stats['pending'] ?? 0);
        $inProgress = (int) ($stats['in_progress'] ?? 0);
        $completed = (int) ($stats['completed'] ?? 0);
        $overdue = (int) ($stats['overdue'] ?? 0);
        $totalJobs = $pending + $inProgress + $completed;

        return [
            'stat_date' => $today,
            'user_id' => $userId,
            'stats_scope' => $scope,
            'layout_code' => $layout['code'],
            'summary' => [
                'completion_rate' => (int) ($stats['completion_rate'] ?? 0),
                'completed' => $completed,
                'in_progress' => $inProgress,
                'pending' => $pending,
                'overdue' => $overdue,
                'total_jobs' => $totalJobs,
                'total_weight_kg' => round((float) ($stats['total_weight_completed'] ?? 0), 1),
                'hospital_count' => $hospitalCount,
            ],
            'status_breakdown' => [
                ['key' => 'completed', 'label' => 'เสร็จแล้ว', 'value' => $completed],
                ['key' => 'in_progress', 'label' => 'กำลังดำเนินการ', 'value' => $inProgress],
                ['key' => 'pending', 'label' => 'คงเหลือ', 'value' => $pending],
                ['key' => 'overdue', 'label' => 'งานค้าง', 'value' => $overdue],
            ],
            'weight_trend' => $weightTrend,
            'top_hospitals' => array_map(
                fn ($row) => [
                    'hospital_id' => (int) $row->id,
                    'name' => (string) $row->hospital_name,
                    'kg' => round((float) $row->total_kg, 1),
                ],
                $topHospitals
            ),
        ];
    }

    /**
     * @return list<int>|null
     */
    private function resolveRouteIds(User $user, string $scope): ?array
    {
        if ($scope === MobileHomeCollectionStatsService::SCOPE_ORGANIZATION) {
            return null;
        }

        if ($scope === MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES) {
            $ids = $user->workRouteIds();

            return $ids === [] ? null : $ids;
        }

        return null;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array{date: string, kg: float}>
     */
    private function dailyWeightTrend(string $start, string $end, ?array $routeIds): array
    {
        $table = TransactionTables::allTransactions();

        $query = DB::table($table)
            ->selectRaw('doc_date as date, SUM(CASE WHEN completed_at IS NOT NULL THEN COALESCE(qty, 0) ELSE 0 END) as kg')
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end]);

        $this->applyRouteFilter($query, $routeIds);

        $byDate = $query
            ->groupBy('doc_date')
            ->orderBy('doc_date')
            ->get()
            ->keyBy(fn ($row) => (string) $row->date);

        $rows = [];
        $cursor = Carbon::parse($start);
        $endDate = Carbon::parse($end);

        while ($cursor->lte($endDate)) {
            $day = $cursor->toDateString();
            $rows[] = [
                'date' => $day,
                'kg' => round((float) ($byDate->get($day)?->kg ?? 0), 1),
            ];
            $cursor->addDay();
        }

        return $rows;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<object>
     */
    private function topHospitalsByWeight(string $start, string $end, ?array $routeIds, int $limit): array
    {
        $table = TransactionTables::allTransactions();

        $query = DB::table($table.' as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->selectRaw('h.id, h.hospital_name, SUM(CASE WHEN t.completed_at IS NOT NULL THEN COALESCE(t.qty, 0) ELSE 0 END) as total_kg')
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$start, $end]);

        $this->applyRouteFilter($query, $routeIds, 't');

        return $query
            ->groupBy('h.id', 'h.hospital_name')
            ->orderByDesc('total_kg')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * @param  list<int>|null  $routeIds
     */
    private function distinctHospitals(string $start, string $end, ?array $routeIds): int
    {
        $table = TransactionTables::allTransactions();

        $query = DB::table($table)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end]);

        $this->applyRouteFilter($query, $routeIds);

        return (int) $query->distinct()->count('hospital_id');
    }

    /**
     * @param  list<int>|null  $routeIds
     */
    private function applyRouteFilter(\Illuminate\Database\Query\Builder $query, ?array $routeIds, string $alias = ''): void
    {
        if ($routeIds === null || $routeIds === []) {
            return;
        }

        $column = $alias !== '' ? $alias.'.route_parent_zone_id' : 'route_parent_zone_id';
        $query->whereIn($column, $routeIds);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(string $today, int $userId): array
    {
        return [
            'stat_date' => $today,
            'user_id' => $userId,
            'stats_scope' => MobileHomeCollectionStatsService::SCOPE_EMPLOYEE,
            'layout_code' => Dashboard::CODE_DEFAULT,
            'summary' => [
                'completion_rate' => 0,
                'completed' => 0,
                'in_progress' => 0,
                'pending' => 0,
                'overdue' => 0,
                'total_jobs' => 0,
                'total_weight_kg' => 0.0,
                'hospital_count' => 0,
            ],
            'status_breakdown' => [
                ['key' => 'completed', 'label' => 'เสร็จแล้ว', 'value' => 0],
                ['key' => 'in_progress', 'label' => 'กำลังดำเนินการ', 'value' => 0],
                ['key' => 'pending', 'label' => 'คงเหลือ', 'value' => 0],
                ['key' => 'overdue', 'label' => 'งานค้าง', 'value' => 0],
            ],
            'weight_trend' => [],
            'top_hospitals' => [],
        ];
    }
}
