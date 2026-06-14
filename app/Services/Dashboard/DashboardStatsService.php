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
        $periods = ['today', 'week', 'month', 'year', 'all'];
        $out = [];
        foreach ($periods as $period) {
            $stats = $this->forPeriod($period, $routeIds);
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
