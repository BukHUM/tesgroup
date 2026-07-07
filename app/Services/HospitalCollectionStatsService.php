<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\Transaction;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HospitalCollectionStatsService
{
    /**
     * @return array{
     *   period: string,
     *   view: string,
     *   start: Carbon,
     *   end: Carbon,
     *   start_date: string,
     *   end_date: string,
     *   range_label: string,
     *   custom: bool
     * }
     */
    public function resolveFilter(Request $request): array
    {
        $period = (string) $request->query('period', '6m');
        $view = (string) $request->query('view', 'month');
        if (! in_array($view, ['month', 'day'], true)) {
            $view = 'month';
        }

        $today = now()->startOfDay();
        $start = $today->copy();
        $end = $today->copy()->endOfDay();
        $custom = false;

        switch ($period) {
            case 'this_month':
                $start = $today->copy()->startOfMonth();
                $end = $today->copy()->endOfMonth();
                break;
            case 'this_year':
                $start = $today->copy()->startOfYear();
                $end = $today->copy()->endOfYear();
                break;
            case '3m':
                $start = $today->copy()->startOfMonth()->subMonths(2);
                $end = $today->copy()->endOfMonth();
                break;
            case '12m':
                $start = $today->copy()->startOfMonth()->subMonths(11);
                $end = $today->copy()->endOfMonth();
                break;
            case 'custom':
                $custom = true;
                $startInput = $request->query('start_date');
                $endInput = $request->query('end_date');
                if (filled($startInput) && filled($endInput)) {
                    $start = Carbon::parse($startInput)->startOfDay();
                    $end = Carbon::parse($endInput)->endOfDay();
                } else {
                    $start = $today->copy()->startOfMonth()->subMonths(5);
                    $end = $today->copy()->endOfMonth();
                }
                break;
            case '6m':
            default:
                $period = '6m';
                $start = $today->copy()->startOfMonth()->subMonths(5);
                $end = $today->copy()->endOfMonth();
                break;
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [
            'period' => $period,
            'view' => $view,
            'start' => $start,
            'end' => $end,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'range_label' => $start->format('d/m/Y').' – '.$end->format('d/m/Y'),
            'custom' => $custom,
        ];
    }

    /**
     * @return array{
     *   tank_count: int,
     *   tank_weight_total: float,
     *   label: string
     * }
     */
    public function linkedTanksSummary(int $hospitalId): array
    {
        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return ['tank_count' => 0, 'tank_weight_total' => 0.0, 'label' => 'ไม่มีถังที่ผูกกับโรงพยาบาล'];
        }

        $directIds = DB::table('tb_tank_qrcde')
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->pluck('id');

        $contractIds = collect();
        if (SchemaCache::hasTable('tb_hospital_contract') && SchemaCache::hasTable('tb_hospital_contract_tank')) {
            $contractIds = DB::table('tb_hospital_contract_tank as ct')
                ->join('tb_hospital_contract as c', 'c.id', '=', 'ct.contract_id')
                ->where('c.hospital_id', $hospitalId)
                ->where('c.inactive', 0)
                ->where('ct.inactive', 0)
                ->where('ct.qr_id', '>', 0)
                ->pluck('ct.qr_id');
        }

        $tankIds = $directIds->merge($contractIds)->unique()->values();
        if ($tankIds->isEmpty()) {
            return ['tank_count' => 0, 'tank_weight_total' => 0.0, 'label' => 'ไม่มีถังที่ผูกกับโรงพยาบาล'];
        }

        $row = DB::table('tb_tank_qrcde')
            ->whereIn('id', $tankIds)
            ->where('inactive', 0)
            ->selectRaw('COUNT(*) as tank_count')
            ->selectRaw('COALESCE(SUM(tank_weight), 0) as tank_weight_total')
            ->first();

        $count = (int) ($row->tank_count ?? 0);
        $weight = round((float) ($row->tank_weight_total ?? 0), 2);

        return [
            'tank_count' => $count,
            'tank_weight_total' => $weight,
            'label' => $count.' ถัง · น้ำหนักถังรวม '.number_format($weight, 2).' กก.',
        ];
    }

    /**
     * @param  array{start: Carbon, end: Carbon, view: string, range_label: string}  $filter
     * @return array{
     *   range_label: string,
     *   view: string,
     *   rows: list<array{
     *     label: string,
     *     key: string,
     *     total_jobs: int,
     *     completed_jobs: int,
     *     tank_weight: float,
     *     waste_weight: float,
     *     total_weight: float
     *   }>,
     *   totals: array{
     *     total_jobs: int,
     *     completed_jobs: int,
     *     tank_weight: float,
     *     waste_weight: float,
     *     total_weight: float
     *   }
     * }
     */
    public function aggregateReport(int $hospitalId, array $filter): array
    {
        $startDate = $filter['start']->toDateString();
        $endDate = $filter['end']->toDateString();
        $view = $filter['view'];

        $format = $view === 'day' ? '%Y-%m-%d' : '%Y-%m';
        $raw = DB::table('tb_transaction as t')
            ->leftJoin('tb_transaction_dtl as d', function ($join) {
                $join->on('d.transaction_id', '=', 't.id')
                    ->where('d.inactive', 0);
            })
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->selectRaw("DATE_FORMAT(t.doc_date, '{$format}') as bucket")
            ->selectRaw('COUNT(DISTINCT t.id) as total_jobs')
            ->selectRaw('COUNT(DISTINCT CASE WHEN t.completed_at IS NOT NULL THEN t.id END) as completed_jobs')
            ->selectRaw('COALESCE(SUM(d.tank_weight), 0) as tank_weight')
            ->selectRaw('COALESCE(SUM(d.waste_weight), 0) as waste_weight')
            ->selectRaw('COALESCE(SUM(d.tank_waste_weight), 0) as total_weight')
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->keyBy('bucket');

        $rows = [];
        $cursor = $view === 'day'
            ? $filter['start']->copy()->startOfDay()
            : $filter['start']->copy()->startOfMonth();
        $endCursor = $view === 'day'
            ? $filter['end']->copy()->startOfDay()
            : $filter['end']->copy()->startOfMonth();

        while ($cursor <= $endCursor) {
            $key = $view === 'day' ? $cursor->format('Y-m-d') : $cursor->format('Y-m');
            $row = $raw->get($key);
            $label = $view === 'day'
                ? $cursor->locale('th')->translatedFormat('d M Y')
                : $cursor->locale('th')->translatedFormat('M Y');

            $rows[] = [
                'label' => $label,
                'key' => $key,
                'total_jobs' => (int) ($row->total_jobs ?? 0),
                'completed_jobs' => (int) ($row->completed_jobs ?? 0),
                'tank_weight' => round((float) ($row->tank_weight ?? 0), 2),
                'waste_weight' => round((float) ($row->waste_weight ?? 0), 2),
                'total_weight' => round((float) ($row->total_weight ?? 0), 2),
            ];

            $view === 'day' ? $cursor->addDay() : $cursor->addMonth();
        }

        $totals = [
            'total_jobs' => array_sum(array_column($rows, 'total_jobs')),
            'completed_jobs' => array_sum(array_column($rows, 'completed_jobs')),
            'tank_weight' => round(array_sum(array_column($rows, 'tank_weight')), 2),
            'waste_weight' => round(array_sum(array_column($rows, 'waste_weight')), 2),
            'total_weight' => round(array_sum(array_column($rows, 'total_weight')), 2),
        ];

        return [
            'range_label' => $filter['range_label'],
            'view' => $view,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * @param  array{start: Carbon, end: Carbon, range_label: string}  $filter
     * @param  array{total_jobs: int, completed_jobs: int, tank_weight: float, waste_weight: float, total_weight: float}  $totals
     * @return array{
     *   completion_rate: float|null,
     *   open_jobs: int,
     *   overdue_open: int,
     *   scheduled_future: int,
     *   avg_score: float|null,
     *   rated_count: int
     * }
     */
    public function dashboardMetrics(int $hospitalId, array $filter, array $totals): array
    {
        $startDate = $filter['start']->toDateString();
        $endDate = $filter['end']->toDateString();
        $today = now()->startOfDay()->toDateString();

        $overdueOpen = (int) DB::table('tb_transaction')
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->where('doc_date', '<', $today)
            ->count();

        $scheduledFuture = (int) DB::table('tb_transaction')
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->where('doc_date', '>', $today)
            ->count();

        $rated = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$startDate, $endDate]);

        $ratedCount = (int) (clone $rated)->count();
        $avgScore = $ratedCount > 0 ? round((float) (clone $rated)->avg('cs.score'), 2) : null;

        $totalJobs = (int) ($totals['total_jobs'] ?? 0);
        $completedJobs = (int) ($totals['completed_jobs'] ?? 0);

        return [
            'completion_rate' => $totalJobs > 0 ? round(($completedJobs / $totalJobs) * 100, 1) : null,
            'open_jobs' => max(0, $totalJobs - $completedJobs),
            'overdue_open' => $overdueOpen,
            'scheduled_future' => $scheduledFuture,
            'avg_score' => $avgScore,
            'rated_count' => $ratedCount,
        ];
    }

    /**
     * @param  array{start: Carbon, end: Carbon}  $filter
     */
    public function jobsForHospital(int $hospitalId, array $filter): Collection
    {
        $startDate = $filter['start']->toDateString();
        $endDate = $filter['end']->toDateString();
        $today = now()->startOfDay()->toDateString();

        $weightSub = DB::table('tb_transaction_dtl')
            ->select('transaction_id')
            ->selectRaw('COALESCE(SUM(tank_weight), 0) as tank_weight')
            ->selectRaw('COALESCE(SUM(waste_weight), 0) as waste_weight')
            ->selectRaw('COALESCE(SUM(tank_waste_weight), 0) as total_weight')
            ->where('inactive', 0)
            ->groupBy('transaction_id');

        return Transaction::query()
            ->from('tb_transaction as t')
            ->leftJoinSub($weightSub, 'w', 'w.transaction_id', '=', 't.id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->where(function ($query) use ($startDate, $endDate, $today) {
                $query->whereBetween('t.doc_date', [$startDate, $endDate])
                    ->orWhere('t.doc_date', '>', $today);
            })
            ->select([
                't.id',
                't.ref_no',
                't.doc_date',
                't.time_in',
                't.time_out',
                't.inactive',
                't.checked_in_at',
                't.hospital_checked_out_at',
                't.completed_at',
                't.departure_started_at',
                't.line_near_arrival_sent_at',
                't.recurrence_series_id',
                't.recurrence_index',
                'w.tank_weight',
                'w.waste_weight',
                'w.total_weight',
            ])
            ->orderBy('t.doc_date')
            ->orderBy('t.time_in')
            ->get()
            ->map(function ($row) {
                $row->tank_weight = round((float) ($row->tank_weight ?? 0), 2);
                $row->waste_weight = round((float) ($row->waste_weight ?? 0), 2);
                $row->total_weight = round((float) ($row->total_weight ?? 0), 2);
                $row->list_status = TransactionListStatus::resolve($row);

                return $row;
            });
    }
}
