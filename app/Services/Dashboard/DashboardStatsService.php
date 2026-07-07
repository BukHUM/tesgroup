<?php

namespace App\Services\Dashboard;

use App\Support\DashboardTransactionScopes;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardStatsService
{
    /**
     * @param  list<int>|null  $routeIds  null = ทั้งระบบ
     * @return array<string, int|float>
     */
    public function forDateRange(string $start, string $end, ?array $routeIds = null): array
    {
        $today = now()->format('Y-m-d');
        $row = $this->aggregateBetween($start, $end, $today, $routeIds);
        $overdue = DashboardTransactionScopes::countOverdueSnapshot($today, $routeIds);

        $total = (int) $row->pending + (int) $row->in_transit + (int) $row->en_route_factory + (int) $row->completed;
        $completed = (int) $row->completed;

        return [
            'pending' => (int) $row->pending,
            'in_transit' => (int) $row->in_transit,
            'en_route_factory' => (int) $row->en_route_factory,
            'completed' => $completed,
            'overdue' => $overdue,
            'total_weight_completed' => (float) ($row->total_weight_completed ?? 0),
            'completion_rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'pending_today' => (int) $row->pending,
            'in_progress' => (int) $row->in_transit + (int) $row->en_route_factory,
        ];
    }

    /**
     * @param  list<int>|null  $routeIds  null = ทั้งระบบ
     * @return array<string, int|float>
     */
    public function forPeriod(string $period, ?array $routeIds = null): array
    {
        $today = now()->format('Y-m-d');
        [$start, $end] = $this->periodBounds($period, $today);

        return $this->forDateRange($start, $end, $routeIds);
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return array<string, array<string, int|float>>
     */
    public function allPeriods(?array $routeIds = null): array
    {
        $today = now()->format('Y-m-d');
        $overdue = DashboardTransactionScopes::countOverdueSnapshot($today, $routeIds);

        $periodBounds = [];
        foreach (['today', 'week', 'month', 'year', 'all'] as $period) {
            $periodBounds[$period] = $this->periodBounds($period, $today);
        }

        $row = $this->aggregateAllPeriodBounds($periodBounds, $routeIds);

        $out = [];
        foreach ($periodBounds as $period => $_bounds) {
            $stats = $this->statsFromPeriodPrefix($row, $period, $overdue);
            $out[$period] = $stats;
            if ($period === 'today') {
                $out['pending_today'] = $stats['pending'];
                $out['completed'] = $stats['completed'];
                $out['in_progress'] = $stats['in_progress'];
                $out['overdue'] = $stats['overdue'];
                $out['completion_rate'] = $stats['completion_rate'];
            } else {
                $out['completed_'.$period] = $stats['completed'];
                $out['in_progress_'.$period] = $stats['in_progress'];
                $out['pending_'.$period] = $stats['pending'];
                $out['overdue_'.$period] = $stats['overdue'];
            }
        }

        return $out;
    }

    /**
     * @param  list<int>|null  $routeIds
     */
    private function aggregateBetween(string $start, string $end, string $today, ?array $routeIds): object
    {
        $table = TransactionTables::allTransactions();
        $query = DB::table($table)
            ->selectRaw(DashboardTransactionScopes::aggregateSelectSql($today))
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end]);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query->first() ?? (object) [
            'pending' => 0,
            'in_transit' => 0,
            'en_route_factory' => 0,
            'completed' => 0,
            'overdue' => 0,
            'total_weight_completed' => 0,
        ];
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $periodBounds
     * @param  list<int>|null  $routeIds
     */
    private function aggregateAllPeriodBounds(array $periodBounds, ?array $routeIds): object
    {
        $selects = [];
        foreach ($periodBounds as $period => [$start, $end]) {
            $range = "doc_date BETWEEN '{$start}' AND '{$end}'";
            $pending = DashboardTransactionScopes::pendingSql();
            $inTransit = DashboardTransactionScopes::inTransitSql();
            $enRoute = DashboardTransactionScopes::enRouteFactorySql();
            $completed = DashboardTransactionScopes::completedSql();

            $selects[] = "SUM(CASE WHEN {$range} AND {$pending} THEN 1 ELSE 0 END) as {$period}_pending";
            $selects[] = "SUM(CASE WHEN {$range} AND {$inTransit} THEN 1 ELSE 0 END) as {$period}_in_transit";
            $selects[] = "SUM(CASE WHEN {$range} AND {$enRoute} THEN 1 ELSE 0 END) as {$period}_en_route_factory";
            $selects[] = "SUM(CASE WHEN {$range} AND {$completed} THEN 1 ELSE 0 END) as {$period}_completed";
            $selects[] = "SUM(CASE WHEN {$range} AND {$completed} THEN COALESCE(qty, 0) ELSE 0 END) as {$period}_total_weight_completed";
        }

        $table = TransactionTables::allTransactions();
        $query = DB::table($table)
            ->selectRaw(implode(",\n", $selects))
            ->where('inactive', 0);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query->first() ?? (object) [];
    }

    /**
     * @return array<string, int|float>
     */
    private function statsFromPeriodPrefix(object $row, string $period, int $overdue): array
    {
        $pending = (int) ($row->{$period.'_pending'} ?? 0);
        $inTransit = (int) ($row->{$period.'_in_transit'} ?? 0);
        $enRouteFactory = (int) ($row->{$period.'_en_route_factory'} ?? 0);
        $completed = (int) ($row->{$period.'_completed'} ?? 0);
        $total = $pending + $inTransit + $enRouteFactory + $completed;

        return [
            'pending' => $pending,
            'in_transit' => $inTransit,
            'en_route_factory' => $enRouteFactory,
            'completed' => $completed,
            'overdue' => $overdue,
            'total_weight_completed' => (float) ($row->{$period.'_total_weight_completed'} ?? 0),
            'completion_rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'pending_today' => $pending,
            'in_progress' => $inTransit + $enRouteFactory,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function periodBounds(string $period, string $today): array
    {
        $now = Carbon::parse($today);

        return match ($period) {
            'week' => [$now->copy()->startOfWeek()->toDateString(), $today],
            'month' => [$now->copy()->startOfMonth()->toDateString(), $today],
            'year' => [$now->copy()->startOfYear()->toDateString(), $today],
            'all' => ['2000-01-01', $today],
            default => [$today, $today],
        };
    }
}
