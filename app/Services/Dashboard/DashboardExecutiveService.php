<?php

namespace App\Services\Dashboard;

use App\Services\Billing\BillingCalculationService;
use App\Services\CollectionSatisfactionReportService;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardExecutiveService
{
    public function __construct(
        private readonly DashboardStatsService $stats,
        private readonly CollectionSatisfactionReportService $satisfaction,
        private readonly BillingCalculationService $billing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $period = 'today'): array
    {
        $stats = $this->stats->forPeriod($period);
        $today = now()->format('Y-m-d');
        [$start, $end] = $this->periodBounds($period, $today);

        $hospitalCount = $this->distinctHospitals($start, $end);
        $csat = $this->satisfaction->summary($this->requestForRange($start, $end));
        $topHospitals = $this->topHospitalsByWeight($start, $end, 10);
        $weightTrend = $this->dailyWeightTrend($start, $end);
        $lowCsatRows = $this->recentLowCsat($start, $end, 5);
        $revenue = $this->billing->summarizePeriod($start, $end);
        $revenueTrend = $this->dailyRevenueTrend($start, $end);

        return [
            'stats' => $stats,
            'hospital_count' => $hospitalCount,
            'low_csat_count' => $csat['low_count'],
            'avg_csat_score' => $csat['avg_score'],
            'top_hospitals' => $topHospitals,
            'weight_trend' => $weightTrend,
            'revenue' => $revenue,
            'revenue_trend' => $revenueTrend,
            'low_csat_rows' => $lowCsatRows,
            'satisfaction_url' => route('collection-satisfaction.index', [
                'start_date' => $start,
                'end_date' => $end,
                'survey_status' => 'survey_low',
            ], false),
        ];
    }

    private function requestForRange(string $start, string $end): Request
    {
        return Request::create('/', 'GET', [
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    private function distinctHospitals(string $start, string $end): int
    {
        $table = TransactionTables::allTransactions();

        return (int) DB::table($table)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end])
            ->distinct()
            ->count('hospital_id');
    }

    /**
     * @return list<object>
     */
    private function topHospitalsByWeight(string $start, string $end, int $limit): array
    {
        $table = TransactionTables::allTransactions();

        return DB::table($table.' as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->selectRaw('h.id, h.hospital_name, SUM(CASE WHEN t.completed_at IS NOT NULL THEN COALESCE(t.qty, 0) ELSE 0 END) as total_kg')
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$start, $end])
            ->groupBy('h.id', 'h.hospital_name')
            ->orderByDesc('total_kg')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * @return list<array{date: string, kg: float}>
     */
    private function dailyWeightTrend(string $start, string $end): array
    {
        $table = TransactionTables::allTransactions();

        return DB::table($table)
            ->selectRaw('doc_date as date, SUM(CASE WHEN completed_at IS NOT NULL THEN COALESCE(qty, 0) ELSE 0 END) as kg')
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$start, $end])
            ->groupBy('doc_date')
            ->orderBy('doc_date')
            ->get()
            ->map(fn ($row) => ['date' => (string) $row->date, 'kg' => (float) $row->kg])
            ->values()
            ->all();
    }

    /**
     * @return list<object>
     */
    private function recentLowCsat(string $start, string $end, int $limit): array
    {
        return DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->select([
                'cs.id', 'cs.score', 'cs.created_at', 't.doc_date', 't.ref_no',
                'h.hospital_name',
            ])
            ->where('cs.score', '<=', 2)
            ->whereBetween('t.doc_date', [$start, $end])
            ->orderByDesc('cs.created_at')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * @return list<array{date: string, net: float, gross: float}>
     */
    private function dailyRevenueTrend(string $start, string $end): array
    {
        $cursor = Carbon::parse($start);
        $endDate = Carbon::parse($end);
        $rows = [];

        while ($cursor->lte($endDate)) {
            $day = $cursor->toDateString();
            $summary = $this->billing->summarizePeriod($day, $day);
            $rows[] = [
                'date' => $day,
                'net' => $summary['net'],
                'gross' => $summary['gross'],
            ];
            $cursor->addDay();
        }

        return $rows;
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
