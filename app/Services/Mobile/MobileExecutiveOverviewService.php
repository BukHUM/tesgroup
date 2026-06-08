<?php

namespace App\Services\Mobile;

use App\Models\Dashboard;
use App\Models\User;
use App\Services\Billing\BillingCalculationService;
use App\Services\Dashboard\DashboardStatsService;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mobile executive home BI — scoped summary, revenue, complaints, charts.
 */
class MobileExecutiveOverviewService
{
    public const PERIOD_TODAY = 'today';

    public const PERIOD_WEEK = 'week';

    public const PERIOD_MONTH = 'month';

    public const PERIOD_YEAR = 'year';

    /** @var list<string> */
    public const PERIOD_KEYS = [
        self::PERIOD_TODAY,
        self::PERIOD_WEEK,
        self::PERIOD_MONTH,
        self::PERIOD_YEAR,
    ];

    public function __construct(
        private readonly MobileHomeCollectionStatsService $statsScope,
        private readonly MobileHomeLayoutResolver $homeLayout,
        private readonly DashboardStatsService $dashboardStats,
        private readonly BillingCalculationService $billing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overviewForUser(
        int $userId,
        string $period = self::PERIOD_TODAY,
        ?string $startDate = null,
        ?string $endDate = null,
    ): array {
        $user = User::query()->find($userId);
        $today = now()->format('Y-m-d');

        if ($user === null) {
            return $this->emptyPayload($today, $userId);
        }

        [$start, $end, $resolvedPeriod] = $this->resolveBounds($period, $startDate, $endDate);
        $scope = $this->statsScope->resolveStatsScope($user);
        $routeIds = $this->resolveRouteIds($user, $scope);
        $layout = $this->homeLayout->resolveForUser($user);
        $stats = $this->dashboardStats->forDateRange($start, $end, $routeIds);
        $revenue = $this->billing->summarizePeriod($start, $end, $routeIds);
        $complaintCount = $this->lowCsatCount($start, $end, $routeIds);
        $granularity = $this->resolveTrendGranularity($start, $end);
        $weightTrend = $this->weightTrend($start, $end, $routeIds, $granularity);
        $revenueTrend = $this->revenueTrend($start, $end, $routeIds, $granularity);
        $topHospitals = $this->topHospitalsByWeight($start, $end, $routeIds, 5);
        $hospitalCount = $this->distinctHospitals($start, $end, $routeIds);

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
            'period' => $resolvedPeriod,
            'period_label' => $this->periodLabel($resolvedPeriod),
            'start_date' => $start,
            'end_date' => $end,
            'trend_granularity' => $granularity,
            'summary' => [
                'completion_rate' => (int) ($stats['completion_rate'] ?? 0),
                'completed' => $completed,
                'in_progress' => $inProgress,
                'pending' => $pending,
                'overdue' => $overdue,
                'total_jobs' => $totalJobs,
                'total_weight_kg' => round((float) ($stats['total_weight_completed'] ?? 0), 1),
                'hospital_count' => $hospitalCount,
                'complaint_count' => $complaintCount,
                'has_complaints' => $complaintCount > 0,
            ],
            'revenue' => [
                'gross' => round((float) ($revenue['gross'] ?? 0), 2),
                'deductions' => round((float) ($revenue['deductions'] ?? 0), 2),
                'low_csat_deductions' => round((float) ($revenue['low_csat_deductions'] ?? 0), 2),
                'net' => round((float) ($revenue['net'] ?? 0), 2),
            ],
            'status_breakdown' => [
                ['key' => 'completed', 'label' => 'เสร็จแล้ว', 'value' => $completed],
                ['key' => 'in_progress', 'label' => 'กำลังดำเนินการ', 'value' => $inProgress],
                ['key' => 'pending', 'label' => 'คงเหลือ', 'value' => $pending],
                ['key' => 'overdue', 'label' => 'งานค้าง', 'value' => $overdue],
            ],
            'weight_trend' => $weightTrend,
            'revenue_trend' => $revenueTrend,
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
     * @return array{0: string, 1: string, 2: string}
     */
    public function resolveBounds(string $period, ?string $startDate, ?string $endDate): array
    {
        $today = now()->format('Y-m-d');

        if ($this->isValidDate($startDate) && $this->isValidDate($endDate)) {
            $start = $startDate;
            $end = $endDate;
            if ($start > $end) {
                [$start, $end] = [$end, $start];
            }

            return [$start, $end, 'custom'];
        }

        $key = in_array($period, self::PERIOD_KEYS, true) ? $period : self::PERIOD_TODAY;
        $now = Carbon::parse($today);

        [$start, $end] = match ($key) {
            self::PERIOD_WEEK => [$now->copy()->startOfWeek()->toDateString(), $today],
            self::PERIOD_MONTH => [$now->copy()->startOfMonth()->toDateString(), $today],
            self::PERIOD_YEAR => [$now->copy()->startOfYear()->toDateString(), $today],
            default => [$today, $today],
        };

        return [$start, $end, $key];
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
     */
    private function lowCsatCount(string $start, string $end, ?array $routeIds): int
    {
        $query = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->where('cs.score', '<=', 2)
            ->whereBetween('t.doc_date', [$start, $end]);

        $this->applyRouteFilter($query, $routeIds, 't');

        return (int) $query->count();
    }

    private function resolveTrendGranularity(string $start, string $end): string
    {
        $days = Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;

        return $days > 31 ? 'monthly' : 'daily';
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array{date: string, kg: float}>
     */
    private function weightTrend(string $start, string $end, ?array $routeIds, string $granularity): array
    {
        if ($granularity === 'monthly') {
            return $this->monthlyWeightTrend($start, $end, $routeIds);
        }

        return $this->dailyWeightTrend($start, $end, $routeIds);
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array{date: string, net: float, gross: float}>
     */
    private function revenueTrend(string $start, string $end, ?array $routeIds, string $granularity): array
    {
        if ($granularity === 'monthly') {
            return $this->monthlyRevenueTrend($start, $end, $routeIds);
        }

        $rows = [];
        $cursor = Carbon::parse($start);
        $endDate = Carbon::parse($end);

        while ($cursor->lte($endDate)) {
            $day = $cursor->toDateString();
            $summary = $this->billing->summarizePeriod($day, $day, $routeIds);
            $rows[] = [
                'date' => $day,
                'net' => round((float) ($summary['net'] ?? 0), 2),
                'gross' => round((float) ($summary['gross'] ?? 0), 2),
            ];
            $cursor->addDay();
        }

        return $rows;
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
     * @return list<array{date: string, kg: float}>
     */
    private function monthlyWeightTrend(string $start, string $end, ?array $routeIds): array
    {
        $table = TransactionTables::allTransactions();

        $query = DB::table($table)
            ->selectRaw("DATE_FORMAT(doc_date, '%Y-%m-01') as date, SUM(CASE WHEN completed_at IS NOT NULL THEN COALESCE(qty, 0) ELSE 0 END) as kg")
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end]);

        $this->applyRouteFilter($query, $routeIds);

        $byMonth = $query
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy(fn ($row) => (string) $row->date);

        $rows = [];
        $cursor = Carbon::parse($start)->startOfMonth();
        $endMonth = Carbon::parse($end)->startOfMonth();

        while ($cursor->lte($endMonth)) {
            $key = $cursor->toDateString();
            $rows[] = [
                'date' => $key,
                'kg' => round((float) ($byMonth->get($key)?->kg ?? 0), 1),
            ];
            $cursor->addMonth();
        }

        return $rows;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array{date: string, net: float, gross: float}>
     */
    private function monthlyRevenueTrend(string $start, string $end, ?array $routeIds): array
    {
        $rows = [];
        $cursor = Carbon::parse($start)->startOfMonth();
        $endMonth = Carbon::parse($end)->startOfMonth();

        while ($cursor->lte($endMonth)) {
            $monthStart = $cursor->copy()->startOfMonth()->toDateString();
            $monthEnd = $cursor->copy()->endOfMonth()->toDateString();
            if ($monthEnd > $end) {
                $monthEnd = $end;
            }
            if ($monthStart < $start) {
                $monthStart = $start;
            }

            $summary = $this->billing->summarizePeriod($monthStart, $monthEnd, $routeIds);
            $rows[] = [
                'date' => $cursor->format('Y-m-01'),
                'net' => round((float) ($summary['net'] ?? 0), 2),
                'gross' => round((float) ($summary['gross'] ?? 0), 2),
            ];
            $cursor->addMonth();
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

    private function periodLabel(string $period): string
    {
        return match ($period) {
            self::PERIOD_WEEK => 'สัปดาห์นี้',
            self::PERIOD_MONTH => 'เดือนนี้',
            self::PERIOD_YEAR => 'ปีนี้',
            'custom' => 'ช่วงที่เลือก',
            default => 'วันนี้',
        };
    }

    private function isValidDate(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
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
            'period' => self::PERIOD_TODAY,
            'period_label' => 'วันนี้',
            'start_date' => $today,
            'end_date' => $today,
            'trend_granularity' => 'daily',
            'summary' => [
                'completion_rate' => 0,
                'completed' => 0,
                'in_progress' => 0,
                'pending' => 0,
                'overdue' => 0,
                'total_jobs' => 0,
                'total_weight_kg' => 0.0,
                'hospital_count' => 0,
                'complaint_count' => 0,
                'has_complaints' => false,
            ],
            'revenue' => [
                'gross' => 0.0,
                'deductions' => 0.0,
                'low_csat_deductions' => 0.0,
                'net' => 0.0,
            ],
            'status_breakdown' => [
                ['key' => 'completed', 'label' => 'เสร็จแล้ว', 'value' => 0],
                ['key' => 'in_progress', 'label' => 'กำลังดำเนินการ', 'value' => 0],
                ['key' => 'pending', 'label' => 'คงเหลือ', 'value' => 0],
                ['key' => 'overdue', 'label' => 'งานค้าง', 'value' => 0],
            ],
            'weight_trend' => [],
            'revenue_trend' => [],
            'top_hospitals' => [],
        ];
    }
}
