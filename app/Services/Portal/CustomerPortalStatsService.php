<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Support\PortalCustomerCompletion;
use App\Support\PortalTransactionTab;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CustomerPortalStatsService
{
    /**
     * @return array{
     *   months: int,
     *   range_label: string,
     *   range_start: string,
     *   range_end: string,
     *   due_through: string,
     *   total_jobs: int,
     *   scheduled_ahead: int,
     *   completed: int,
     *   completion_rate: float|null,
     *   overdue_open: int,
     *   avg_score: float|null,
     *   rated_count: int,
     *   chart_labels: list<string>,
     *   chart_completed: list<int>,
     *   chart_total: list<int>,
     *   chart_scores: list<float|null>,
     *   stat_links: array<string, string>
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

    public static function dueEndForReport(string $rangeEndDate, string $today): string
    {
        return $rangeEndDate <= $today ? $rangeEndDate : $today;
    }

    public static function dueEndForMonth(Carbon $month, Carbon $today): string
    {
        $monthEnd = $month->copy()->endOfMonth()->toDateString();

        if ($month->isSameMonth($today)) {
            return $today->toDateString();
        }

        return $monthEnd;
    }

    /**
     * @return array{
     *   months: int,
     *   range_label: string,
     *   range_start: string,
     *   range_end: string,
     *   due_through: string,
     *   total_jobs: int,
     *   scheduled_ahead: int,
     *   completed: int,
     *   completion_rate: float|null,
     *   overdue_open: int,
     *   avg_score: float|null,
     *   rated_count: int,
     *   chart_labels: list<string>,
     *   chart_completed: list<int>,
     *   chart_total: list<int>,
     *   chart_scores: list<float|null>,
     *   stat_links: array<string, string>
     * }
     */
    private function buildReport(int $hospitalId, int $months): array
    {
        $months = max(1, min(24, $months));
        $end = now()->startOfMonth();
        $start = $end->copy()->subMonths($months - 1);
        $startDate = $start->toDateString();
        $endDate = now()->endOfMonth()->toDateString();
        $today = now()->toDateString();
        $dueThrough = self::dueEndForReport($endDate, $today);

        $base = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$startDate, $endDate]);

        $dueBase = (clone $base)->where('doc_date', '<=', $dueThrough);

        $totalJobs = (clone $dueBase)->count();
        $scheduledAhead = (clone $base)->where('doc_date', '>', $today)->count();
        $completed = (clone $dueBase)->tap(fn ($q) => PortalCustomerCompletion::applyCompletedScope($q))->count();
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
            ->whereBetween('t.doc_date', [$startDate, $dueThrough]);

        $ratedCount = (clone $rated)->count();
        $avgScore = $ratedCount > 0 ? round((float) (clone $rated)->avg('cs.score'), 2) : null;

        $monthlyCompleted = DB::table('tb_transaction as t')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.doc_date', '<=', $today)
            ->whereNotNull('t.customer_confirmed_at')
            ->whereNotNull('t.hospital_checked_out_at')
            ->selectRaw("DATE_FORMAT(t.doc_date, '%Y-%m') as ym")
            ->selectRaw('COUNT(*) as completed')
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('completed', 'ym');

        $scoresMonthly = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $dueThrough])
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
        $todayCarbon = now()->startOfDay();
        while ($cursor <= $end) {
            $ym = $cursor->format('Y-m');
            $label = $cursor->locale('th')->translatedFormat('M Y');
            $monthStart = $cursor->copy()->startOfMonth()->toDateString();
            $monthDueEnd = self::dueEndForMonth($cursor, $todayCarbon);

            $total = (int) DB::table('tb_transaction')
                ->where('hospital_id', $hospitalId)
                ->where('inactive', 0)
                ->whereBetween('doc_date', [$monthStart, $monthDueEnd])
                ->count();

            $done = (int) ($monthlyCompleted->get($ym) ?? 0);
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

        $rangeQuery = [
            'date_from' => $startDate,
            'date_to' => $dueThrough,
        ];

        return [
            'months' => $months,
            'export_rows' => $exportRows,
            'range_label' => $start->format('d/m/Y').' – '.now()->format('d/m/Y'),
            'range_start' => $startDate,
            'range_end' => $endDate,
            'due_through' => $dueThrough,
            'total_jobs' => $totalJobs,
            'scheduled_ahead' => $scheduledAhead,
            'completed' => $completed,
            'completion_rate' => $totalJobs > 0 ? round(($completed / $totalJobs) * 100, 1) : null,
            'overdue_open' => $overdueOpen,
            'avg_score' => $avgScore,
            'rated_count' => $ratedCount,
            'chart_labels' => $labels,
            'chart_completed' => $chartCompleted,
            'chart_total' => $chartTotal,
            'chart_scores' => $chartScores,
            'stat_links' => [
                'total' => route('portal.transactions.index', array_merge(
                    ['tab' => PortalTransactionTab::ALL],
                    $rangeQuery,
                )),
                'completed' => route('portal.transactions.index', array_merge(
                    ['tab' => PortalTransactionTab::COMPLETED],
                    $rangeQuery,
                )),
                'overdue' => route('portal.transactions.index', ['tab' => PortalTransactionTab::OVERDUE]),
                'upcoming' => route('portal.transactions.index', ['tab' => PortalTransactionTab::UPCOMING]),
            ],
        ];
    }
}
