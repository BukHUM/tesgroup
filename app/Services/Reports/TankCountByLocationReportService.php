<?php

namespace App\Services\Reports;

use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานจำนวนถังตามสถานที่ — นับจากแถว transaction_dtl ของรายการในช่วงวันที่
 */
class TankCountByLocationReportService
{
    /**
     * @return array{
     *     filters: array<string, mixed>,
     *     rows: Collection<int, object>|LengthAwarePaginator,
     *     totals: array{tank_count: int},
     *     filter_label: string
     * }
     */
    public function build(Request $request, bool $paginate = false): array
    {
        $filters = $this->normalizeFilters($request);

        $totalsRow = DB::query()
            ->fromSub($this->locationQuery($filters), 'loc')
            ->selectRaw('COALESCE(SUM(loc.tank_count), 0) as tank_count')
            ->first();
        $totals = ['tank_count' => (int) ($totalsRow->tank_count ?? 0)];

        if ($paginate) {
            $rows = $this->locationQuery($filters)
                ->paginate($filters['per_page'], ['*'], 'page', max(1, (int) $request->input('page', 1)))
                ->appends($request->query());
        } else {
            $rows = $this->locationQuery($filters)->get();
        }

        return [
            'filters' => $filters,
            'rows' => $rows,
            'totals' => $totals,
            'filter_label' => $this->buildFilterLabel($filters),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizeFilters(Request $request): array
    {
        $defaultFrom = now()->subDays(30)->toDateString();
        $defaultTo = now()->toDateString();
        $dateFrom = Carbon::parse($request->input('date_from', $defaultFrom))->toDateString();
        $dateTo = Carbon::parse($request->input('date_to', $request->filled('date_from') ? $dateFrom : $defaultTo))->toDateString();
        if ($dateTo < $dateFrom) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $routeId = (int) $request->input('route_id', 0);
        $hospitalId = (int) $request->input('hospital_id', 0);
        $narrow = $routeId > 0 || $hospitalId > 0;
        $maxDays = $narrow
            ? CollectionWeightReportService::MAX_RANGE_DAYS_NARROW
            : CollectionWeightReportService::MAX_RANGE_DAYS_BROAD;
        if (Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) > $maxDays) {
            $dateFrom = Carbon::parse($dateTo)->subDays($maxDays)->toDateString();
        }

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'route_id' => $routeId,
            'hospital_id' => $hospitalId,
            'factory_id' => (int) $request->input('factory_id', 0),
            'driver_id' => (int) $request->input('driver_id', 0),
            'car_id' => (int) $request->input('car_id', 0),
            'per_page' => $perPage,
        ];
    }

    private function resolveTables(array $filters): array
    {
        if ($this->canUseLiveOnly($filters)) {
            return [TransactionTables::liveTransactions(), TransactionTables::liveTransactionDtl()];
        }

        return [TransactionTables::allTransactions(), TransactionTables::allTransactionDtl()];
    }

    private function canUseLiveOnly(array $filters): bool
    {
        if (! config('transaction.unified_query.prefer_live_table', true)) {
            return false;
        }
        if (! TransactionTables::hasTransactionArchive()) {
            return true;
        }

        $days = max(1, (int) config('transaction.unified_query.live_only_within_days', 120));
        $cutoff = now()->subDays($days)->format('Y-m-d');

        return $filters['date_from'] >= $cutoff && $filters['date_to'] >= $cutoff;
    }

    private function locationQuery(array $filters): Builder
    {
        [$tx, $dtl] = $this->resolveTables($filters);

        $q = DB::table($tx.' as t')
            ->join($dtl.' as d', function ($join) {
                $join->on('d.transaction_id', '=', 't.id')
                    ->where('d.inactive', 0);
            })
            ->leftJoin('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_factory as f', 'f.id', '=', 't.factory_id')
            ->leftJoin('tb_car as c', 'c.id', '=', 't.car_id')
            ->leftJoin('tb_parent_zone as route', 'route.id', '=', 't.route_parent_zone_id')
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$filters['date_from'], $filters['date_to']]);

        if ($filters['route_id'] > 0) {
            $q->where('t.route_parent_zone_id', $filters['route_id']);
        }
        if ($filters['hospital_id'] > 0) {
            $q->where('t.hospital_id', $filters['hospital_id']);
        }
        if ($filters['factory_id'] > 0) {
            $q->where('t.factory_id', $filters['factory_id']);
        }
        if ($filters['driver_id'] > 0) {
            $q->where('t.driver_id', $filters['driver_id']);
        }
        if ($filters['car_id'] > 0) {
            $q->where('t.car_id', $filters['car_id']);
        }

        $locationExpr = "CASE
            WHEN t.hospital_id IS NOT NULL AND t.hospital_id > 0 THEN COALESCE(h.hospital_name, CONCAT('รพ. #', t.hospital_id))
            WHEN t.factory_id IS NOT NULL AND t.factory_id > 0 THEN COALESCE(f.shot_name, f.full_name, CONCAT('ศูนย์ #', t.factory_id))
            WHEN t.car_id IS NOT NULL AND t.car_id > 0 THEN COALESCE(c.car_no, CONCAT('รถ #', t.car_id))
            ELSE 'ไม่ระบุสถานที่'
        END";

        $locationTypeExpr = "CASE
            WHEN t.hospital_id IS NOT NULL AND t.hospital_id > 0 THEN 'hospital'
            WHEN t.factory_id IS NOT NULL AND t.factory_id > 0 THEN 'factory'
            WHEN t.car_id IS NOT NULL AND t.car_id > 0 THEN 'car'
            ELSE 'unknown'
        END";

        return $q
            ->groupBy([
                't.route_parent_zone_id',
                't.hospital_id',
                't.factory_id',
                't.car_id',
                'route.parent_zone_code',
                'h.hospital_name',
                'f.shot_name',
                'f.full_name',
                'c.car_no',
            ])
            ->select([
                DB::raw('COALESCE(route.parent_zone_code, \'\') as route_tank'),
                DB::raw('COALESCE(route.parent_zone_code, \'\') as route_hospital'),
                DB::raw($locationExpr.' as location_label'),
                DB::raw($locationTypeExpr.' as location_type'),
                DB::raw('COUNT(d.id) as tank_count'),
            ])
            ->orderBy('route_tank')
            ->orderBy('location_label');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildFilterLabel(array $filters): string
    {
        $parts = [
            'ระหว่างวันที่ '.Carbon::parse($filters['date_from'])->format('d/m/Y')
            .' ถึงวันที่ '.Carbon::parse($filters['date_to'])->format('d/m/Y'),
        ];
        if ($filters['route_id'] > 0) {
            $code = DB::table('tb_parent_zone')->where('id', $filters['route_id'])->value('parent_zone_code');
            if ($code) {
                $parts[] = 'ตามสาย '.$code;
            }
        }

        return 'การแสดงข้อมูล'.implode(' ', $parts);
    }
}
