<?php

namespace App\Services;

use App\Models\CollectionSatisfaction;
use App\Models\Hospital;
use App\Support\TransactionRefNo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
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

        $ratedQuery = $this->baseQuery($request);
        $totalRated = (clone $ratedQuery)->count();
        $avgScore = (clone $ratedQuery)->avg('cs.score');
        $lowCount = (clone $ratedQuery)->where('cs.score', '<=', 2)->count();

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

        $eligible = DB::table('tb_transaction as t')
            ->where('t.inactive', 0)
            ->whereNotNull('t.hospital_checked_out_at')
            ->whereBetween('t.doc_date', [$start, $end])
            ->when($hospitalId, fn ($q) => $q->where('t.hospital_id', $hospitalId));

        $pending = (clone $eligible)->whereNotExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('tb_collection_satisfaction as cs')
                ->whereColumn('cs.transaction_id', 't.id');
        })->count();

        $rated = (clone $eligible)->whereExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('tb_collection_satisfaction as cs')
                ->whereColumn('cs.transaction_id', 't.id');
        })->count();

        $low = (clone $eligible)->whereExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('tb_collection_satisfaction as cs')
                ->whereColumn('cs.transaction_id', 't.id')
                ->where('cs.score', '<=', 2);
        })->count();

        return [
            'pending' => $pending,
            'rated' => $rated,
            'low' => $low,
        ];
    }

    public function paginate(Request $request, int $perPage = 20): LengthAwarePaginator
    {
        $status = $request->input('survey_status', 'rated');

        if ($status === 'survey_pending') {
            return $this->paginatePending($request, $perPage);
        }

        $query = $this->baseQuery($request);

        if ($status === 'survey_low' || $request->boolean('low_only')) {
            $query->where('cs.score', '<=', 2);
        }

        return $query
            ->orderByDesc('cs.submitted_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginatePending(Request $request, int $perPage = 20): LengthAwarePaginator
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

        return $query->paginate($perPage)->withQueryString();
    }

    public function isPendingView(Request $request): bool
    {
        return $request->input('survey_status', 'rated') === 'survey_pending';
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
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

    /** @return \Illuminate\Support\Collection<int, Hospital> */
    public function hospitalsForFilter()
    {
        return Hospital::query()
            ->where('inactive', 0)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name']);
    }
}
