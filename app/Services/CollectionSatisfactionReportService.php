<?php

namespace App\Services;

use App\Models\CollectionSatisfaction;
use App\Models\Hospital;
use App\Support\TransactionRefNo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CollectionSatisfactionReportService
{
    /**
     * @return array{
     *   total_rated: int,
     *   avg_score: float|null,
     *   low_count: int,
     *   completed_count: int,
     *   response_rate: float|null
     * }
     */
    public function summary(Request $request): array
    {
        [$start, $end] = $this->dateRange($request);

        $ratedStats = $this->baseQuery($request)
            ->select(DB::raw('
                COUNT(*) as total_rated,
                AVG(cs.score) as avg_score,
                SUM(CASE WHEN cs.score <= 2 THEN 1 ELSE 0 END) as low_count
            '))
            ->first();

        $totalRated = (int) ($ratedStats->total_rated ?? 0);
        $avgScore = $ratedStats->avg_score ?? null;
        $lowCount = (int) ($ratedStats->low_count ?? 0);

        $completedCount = DB::table('tb_transaction as t')
            ->where('t.inactive', 0)
            ->whereNotNull('t.completed_at')
            ->whereBetween('t.doc_date', [$start, $end])
            ->when($request->filled('hospital_id'), fn ($q) => $q->where('t.hospital_id', $request->integer('hospital_id')))
            ->count();

        $responseRate = $completedCount > 0
            ? round(($totalRated / $completedCount) * 100, 1)
            : null;

        return [
            'total_rated' => $totalRated,
            'avg_score' => $avgScore !== null ? round((float) $avgScore, 2) : null,
            'low_count' => $lowCount,
            'completed_count' => $completedCount,
            'response_rate' => $responseRate,
        ];
    }

    /**
     * @return array{pending: int, rated: int, low: int}
     */
    public function surveyStatusCounts(Request $request): array
    {
        [$start, $end] = $this->dateRange($request);
        $hospitalId = $request->filled('hospital_id') ? $request->integer('hospital_id') : null;

        $row = DB::table('tb_transaction as t')
            ->where('t.inactive', 0)
            ->whereNotNull('t.hospital_checked_out_at')
            ->whereBetween('t.doc_date', [$start, $end])
            ->when($hospitalId, fn ($q) => $q->where('t.hospital_id', $hospitalId))
            ->selectRaw('
                SUM(CASE WHEN NOT EXISTS (
                    SELECT 1 FROM tb_collection_satisfaction AS cs
                    WHERE cs.transaction_id = t.id
                ) THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN EXISTS (
                    SELECT 1 FROM tb_collection_satisfaction AS cs
                    WHERE cs.transaction_id = t.id
                ) THEN 1 ELSE 0 END) AS rated,
                SUM(CASE WHEN EXISTS (
                    SELECT 1 FROM tb_collection_satisfaction AS cs
                    WHERE cs.transaction_id = t.id AND cs.score <= 2
                ) THEN 1 ELSE 0 END) AS low
            ')
            ->first();

        return [
            'pending' => (int) ($row->pending ?? 0),
            'rated' => (int) ($row->rated ?? 0),
            'low' => (int) ($row->low ?? 0),
        ];
    }

    public function paginate(Request $request, int $perPage = 20, ?int $knownTotal = null): LengthAwarePaginator
    {
        $status = $request->input('survey_status', 'rated');

        if ($status === 'survey_pending') {
            return $this->paginatePending($request, $perPage, $knownTotal);
        }

        $query = $this->baseQuery($request);

        if ($status === 'survey_low' || $request->boolean('low_only')) {
            $query->where('cs.score', '<=', 2);
        }

        if ($knownTotal !== null) {
            $page = max(1, (int) $request->input('page', 1));
            $items = (clone $query)
                ->orderByDesc('cs.submitted_at')
                ->forPage($page, $perPage)
                ->get();

            return (new Paginator(
                $items,
                $knownTotal,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            ))->withQueryString();
        }

        return $query
            ->orderByDesc('cs.submitted_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginatePending(Request $request, int $perPage = 20, ?int $knownTotal = null): LengthAwarePaginator
    {
        [$start, $end] = $this->dateRange($request);

        $query = DB::table('tb_transaction as t')
            ->leftJoin('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_user as u', 'u.id', '=', 't.driver_id')
            ->where('t.inactive', 0)
            ->whereNotNull('t.hospital_checked_out_at')
            ->whereBetween('t.doc_date', [$start, $end])
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('tb_collection_satisfaction as cs')
                    ->whereColumn('cs.transaction_id', 't.id');
            })
            ->select([
                't.id as transaction_id',
                't.ref_no',
                't.doc_date',
                't.hospital_checked_out_at',
                't.completed_at',
                'h.hospital_name',
                DB::raw('COALESCE(u.full_name, u.uname) as driver_name'),
            ])
            ->orderByDesc('t.hospital_checked_out_at');

        if ($request->filled('hospital_id')) {
            $query->where('t.hospital_id', $request->integer('hospital_id'));
        }

        if ($knownTotal !== null) {
            $page = max(1, (int) $request->input('page', 1));
            $items = (clone $query)->forPage($page, $perPage)->get();

            return (new Paginator(
                $items,
                $knownTotal,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            ))->withQueryString();
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Total for the current list tab when it matches summary / surveyCounts (skip twin COUNT).
     */
    public function knownListTotal(Request $request, array $summary, array $surveyCounts): ?int
    {
        if ($request->filled('score_min') || $request->filled('score_max')) {
            return null;
        }

        $status = $request->input('survey_status', 'rated');

        // Rated/low list totals come from summary (same baseQuery as paginate).
        // Pending total comes from surveyCounts (same eligible set as paginatePending).
        return match ($status) {
            'survey_pending' => $surveyCounts['pending'],
            'survey_low' => $summary['low_count'],
            default => $request->boolean('low_only')
                ? $summary['low_count']
                : $summary['total_rated'],
        };
    }

    public function isPendingView(Request $request): bool
    {
        return $request->input('survey_status', 'rated') === 'survey_pending';
    }

    /**
     * @return Collection<int, object>
     */
    public function exportRows(Request $request)
    {
        return $this->baseQuery($request)
            ->orderByDesc('cs.submitted_at')
            ->get();
    }

    /**
     * @return Builder<CollectionSatisfaction>
     */
    private function baseQuery(Request $request)
    {
        [$start, $end] = $this->dateRange($request);

        $query = CollectionSatisfaction::query()
            ->from('tb_collection_satisfaction as cs')
            ->join('tb_transaction as t', 't.id', '=', 'cs.transaction_id')
            ->leftJoin('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_user as u', 'u.id', '=', 't.driver_id')
            ->whereBetween('t.doc_date', [$start, $end])
            ->select([
                'cs.*',
                't.ref_no',
                't.id as transaction_id',
                't.doc_date',
                't.completed_at',
                'h.hospital_name',
                DB::raw('COALESCE(u.full_name, u.uname) as driver_name'),
            ]);

        if ($request->filled('hospital_id')) {
            $query->where('t.hospital_id', $request->integer('hospital_id'));
        }

        if ($request->filled('score_min')) {
            $query->where('cs.score', '>=', (int) $request->input('score_min'));
        }

        if ($request->filled('score_max')) {
            $query->where('cs.score', '<=', (int) $request->input('score_max'));
        }

        if ($request->boolean('low_only')) {
            $query->where('cs.score', '<=', 2);
        }

        return $query;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dateRange(Request $request): array
    {
        $start = $request->input('start_date', now()->format('Y-m-d'));
        $end = $request->input('end_date', now()->format('Y-m-d'));

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    public function displayRefNo(?string $refNo, int $transactionId): string
    {
        return TransactionRefNo::display($refNo, $transactionId);
    }

    /** @return Collection<int, Hospital> */
    public function hospitalsForFilter()
    {
        return Hospital::query()
            ->where('inactive', 0)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name']);
    }
}
