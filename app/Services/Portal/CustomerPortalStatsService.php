<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Support\PortalCustomerCompletion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CustomerPortalStatsService
{
    /**
     * @return array{
     *   months: int,
     *   range_label: string,
     *   total_jobs: int,
     *   completed: int,
     *   completion_rate: float|null,
     *   overdue_open: int,
     *   avg_score: float|null,
     *   rated_count: int,
     *   chart_labels: list<string>,
     *   chart_completed: list<int>,
     *   chart_total: list<int>,
     *   chart_scores: list<float|null>
     * }
     */
    public function report(int $hospitalId, int $months = 6): array
    {
        $months = max(1, min(24, $months));
        $ttl = (int) config('portal.cache_seconds', 45);
        if ($ttl > 0) {
            return Cache::remember(
                "portal:stats_report:{$hospitalId}:{$months}",
                $ttl,
                fn () => $this->buildReport($hospitalId, $months),
            );
        }

        return $this->buildReport($hospitalId, $months);
    }

    /**
     * @return array{
     *   months: int,
     *   range_label: string,
     *   total_jobs: int,
     *   completed: int,
     *   completion_rate: float|null,
     *   overdue_open: int,
     *   avg_score: float|null,
     *   rated_count: int,
     *   chart_labels: list<string>,
     *   chart_completed: list<int>,
     *   chart_total: list<int>,
     *   chart_scores: list<float|null>
     * }
     */
    private function buildReport(int $hospitalId, int $months): array
    {
        $months = max(1, min(24, $months));
        $end = now()->startOfMonth();
        $start = $end->copy()->subMonths($months - 1);
        $startDate = $start->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        $base = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$startDate, $endDate]);

        $totalJobs = (clone $base)->count();
        $completed = (clone $base)->tap(fn ($q) => PortalCustomerCompletion::applyCompletedScope($q))->count();
        $today = now()->startOfDay()->toDateString();
        $overdueOpen = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
            ->where('doc_date', '<', $today)
            ->count();

        $rated = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate]);

        $ratedCount = (clone $rated)->count();
        $avgScore = $ratedCount > 0 ? round((float) (clone $rated)->avg('cs.score'), 2) : null;

        $monthly = DB::table('tb_transaction as t')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->selectRaw("DATE_FORMAT(t.doc_date, '%Y-%m') as ym")
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN t.customer_confirmed_at IS NOT NULL AND t.hospital_checked_out_at IS NOT NULL THEN 1 ELSE 0 END) as completed')
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        $scoresMonthly = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->selectRaw("DATE_FORMAT(t.doc_date, '%Y-%m') as ym")
            ->selectRaw('AVG(cs.score) as avg_score')
            ->groupBy('ym')
            ->pluck('avg_score', 'ym');

        $labels = [];
        $chartCompleted = [];
        $chartTotal = [];
        $chartScores = [];
        $exportRows = [];

        $cursor = $start->copy();
        while ($cursor <= $end) {
            $ym = $cursor->format('Y-m');
            $row = $monthly->get($ym);
            $label = $cursor->locale('th')->translatedFormat('M Y');
            $total = (int) ($row->total ?? 0);
            $done = (int) ($row->completed ?? 0);
            $avg = $scoresMonthly->get($ym);
            $avgRounded = $avg !== null ? round((float) $avg, 2) : null;

            $labels[] = $label;
            $chartTotal[] = $total;
            $chartCompleted[] = $done;
            $chartScores[] = $avgRounded;
            $exportRows[] = [
                'month' => $label,
                'total' => $total,
                'completed' => $done,
                'avg_score' => $avgRounded,
            ];
            $cursor->addMonth();
        }

        return [
            'months' => $months,
            'export_rows' => $exportRows,
            'range_label' => $start->format('d/m/Y').' – '.now()->format('d/m/Y'),
            'total_jobs' => $totalJobs,
            'completed' => $completed,
            'completion_rate' => $totalJobs > 0 ? round(($completed / $totalJobs) * 100, 1) : null,
            'overdue_open' => $overdueOpen,
            'avg_score' => $avgScore,
            'rated_count' => $ratedCount,
            'chart_labels' => $labels,
            'chart_completed' => $chartCompleted,
            'chart_total' => $chartTotal,
            'chart_scores' => $chartScores,
        ];
    }
}
