<?php

namespace App\Services\Reports;

use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานน้ำหนักเก็บขน — สรุปรวม / ใบตรวจรับ / รายละเอียดต่อ รพ.
 * Aggregate + paginate ใน SQL; ใช้ live table เมื่อช่วงวันอยู่ในหน้าต่างล่าสุด
 */
class CollectionWeightReportService
{
    public const MODE_SUMMARY = 'summary';

    public const MODE_INSPECTION = 'inspection';

    public const MODE_HOSPITAL = 'hospital';

    /** เพดานช่วงวันเมื่อไม่มีฟิลเตอร์สาย/รพ. */
    public const MAX_RANGE_DAYS_BROAD = 90;

    /** เพดานช่วงวันเมื่อมีฟิลเตอร์สายหรือรพ. */
    public const MAX_RANGE_DAYS_NARROW = 366;

    /**
     * @return array{
     *     filters: array<string, mixed>,
     *     mode: string,
     *     rows: Collection<int, object>|LengthAwarePaginator,
     *     totals: array{tank_weight: float, waste_weight: float, total_weight: float, txn_count: int, tank_count: int},
     *     filter_label: string
     * }
     */
    public function build(Request $request, bool $paginate = false): array
    {
        $filters = $this->normalizeFilters($request);
        $mode = $filters['mode'];
        $totals = $this->totalsFromSql($filters);

        if ($paginate) {
            $rows = match ($mode) {
                self::MODE_HOSPITAL => $this->paginateDetailRows($filters, $request, self::MODE_HOSPITAL),
                self::MODE_INSPECTION => $this->paginateDetailRows($filters, $request, self::MODE_INSPECTION),
                default => $this->paginateSummaryRows($filters, $request),
            };
        } else {
            $rows = match ($mode) {
                self::MODE_HOSPITAL => $this->mapDetailRows($this->perTransactionQuery($filters)->get(), self::MODE_HOSPITAL),
                self::MODE_INSPECTION => $this->mapDetailRows($this->perTransactionQuery($filters)->get(), self::MODE_INSPECTION),
                default => $this->summaryQuery($filters)->get(),
            };
        }

        return [
            'filters' => $filters,
            'mode' => $mode,
            'rows' => $rows,
            'totals' => $totals,
            'filter_label' => $this->buildFilterLabel($filters),
        ];
    }

    /**
     * Stream summary/detail rows without hydrating the full collection (CSV export).
     *
     * @return \Illuminate\Support\LazyCollection<int, object>
     */
    public function lazyRows(Request $request)
    {
        $filters = $this->normalizeFilters($request);
        $mode = $filters['mode'];

        $query = match ($mode) {
            self::MODE_HOSPITAL, self::MODE_INSPECTION => $this->perTransactionQuery($filters),
            default => $this->summaryQuery($filters),
        };

        return $query->cursor()->map(function ($row) use ($mode) {
            if ($mode === self::MODE_SUMMARY) {
                return $row;
            }

            return $this->mapDetailRows(collect([$row]), $mode)->first();
        });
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
        $maxDays = $narrow ? self::MAX_RANGE_DAYS_NARROW : self::MAX_RANGE_DAYS_BROAD;
        $span = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo));
        $dateCapped = false;
        if ($span > $maxDays) {
            $dateFrom = Carbon::parse($dateTo)->subDays($maxDays)->toDateString();
            $dateCapped = true;
        }

        $mode = (string) $request->input('mode', self::MODE_SUMMARY);
        if (! in_array($mode, [self::MODE_SUMMARY, self::MODE_INSPECTION, self::MODE_HOSPITAL], true)) {
            $mode = self::MODE_SUMMARY;
        }

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'date_capped' => $dateCapped,
            'max_range_days' => $maxDays,
            'route_id' => $routeId,
            'hospital_id' => $hospitalId,
            'factory_id' => (int) $request->input('factory_id', 0),
            'driver_id' => (int) $request->input('driver_id', 0),
            'worker_id' => (int) $request->input('worker_id', 0),
            'car_id' => (int) $request->input('car_id', 0),
            'waste_type_id' => (int) $request->input('waste_type_id', 0),
            'record_no' => trim((string) $request->input('record_no', '')),
            'mode' => $mode,
            'per_page' => $perPage,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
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

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        [$tx, $dtl] = $this->resolveTables($filters);

        $q = DB::table($tx.' as t')
            ->leftJoin($dtl.' as d', function ($join) {
                $join->on('d.transaction_id', '=', 't.id')
                    ->where('d.inactive', 0);
            })
            ->leftJoin('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_factory as f', 'f.id', '=', 't.factory_id')
            ->leftJoin('tb_user as driver', 'driver.id', '=', 't.driver_id')
            ->leftJoin('tb_car as c', 'c.id', '=', 't.car_id')
            ->leftJoin('tb_parent_zone as route', 'route.id', '=', 't.route_parent_zone_id')
            ->leftJoin('tb_waste_type as wt_header', 'wt_header.id', '=', 't.waste_type_id')
            ->leftJoin('tb_waste_type as wt_dtl', 'wt_dtl.id', '=', 'd.waste_type_id')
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
        if ($filters['worker_id'] > 0) {
            $wid = $filters['worker_id'];
            $q->where(function ($w) use ($wid) {
                $w->where('t.worker_id1', $wid)
                    ->orWhere('t.worker_id2', $wid)
                    ->orWhere('t.worker_id3', $wid)
                    ->orWhere('t.worker_id4', $wid)
                    ->orWhere('t.worker_id5', $wid);
            });
        }
        if ($filters['waste_type_id'] > 0) {
            $wtid = $filters['waste_type_id'];
            $q->where(function ($w) use ($wtid) {
                $w->where('t.waste_type_id', $wtid)
                    ->orWhere('d.waste_type_id', $wtid);
            });
        }
        if ($filters['record_no'] !== '') {
            $no = $filters['record_no'];
            $q->where(function ($w) use ($no) {
                $w->where('t.ref_no', $no);
                if (ctype_digit($no)) {
                    $w->orWhere('t.id', (int) $no);
                }
            });
        }

        return $q;
    }

    /**
     * One row per transaction (weights summed from dtl). GROUP BY t.id + MAX(...) for labels.
     */
    private function perTransactionQuery(array $filters): Builder
    {
        $hasDtlWaste = SchemaCache::hasColumn('tb_transaction_dtl', 'waste_type_id');

        $wasteTypeIdExpr = $hasDtlWaste
            ? 'COALESCE(MAX(d.waste_type_id), MAX(t.waste_type_id))'
            : 'MAX(t.waste_type_id)';
        $wasteNameExpr = $hasDtlWaste
            ? 'COALESCE(MAX(wt_dtl.waste_name), MAX(wt_header.waste_name), \'\')'
            : 'COALESCE(MAX(wt_header.waste_name), \'\')';

        return $this->baseQuery($filters)
            ->groupBy('t.id')
            ->select([
                't.id as transaction_id',
                DB::raw('MAX(t.doc_date) as doc_date'),
                DB::raw('MAX(t.ref_no) as ref_no'),
                DB::raw('MAX(t.hospital_id) as hospital_id'),
                DB::raw('MAX(t.factory_id) as factory_id'),
                DB::raw('MAX(t.driver_id) as driver_id'),
                DB::raw('MAX(t.car_id) as car_id'),
                DB::raw('MAX(t.route_parent_zone_id) as route_parent_zone_id'),
                DB::raw('MAX(t.time_in) as time_in'),
                DB::raw('MAX(t.time_out) as time_out'),
                DB::raw($wasteTypeIdExpr.' as waste_type_id'),
                DB::raw($wasteNameExpr.' as waste_name'),
                DB::raw('MAX(h.hospital_code) as hospital_code'),
                DB::raw('MAX(h.hospital_name) as hospital_name'),
                DB::raw('COALESCE(MAX(f.shot_name), MAX(f.full_name), \'\') as factory_name'),
                DB::raw('COALESCE(MAX(driver.full_name), MAX(driver.uname), \'\') as driver_name'),
                DB::raw('MAX(c.car_no) as car_no'),
                DB::raw('COALESCE(MAX(route.parent_zone_code), \'\') as route_code'),
                DB::raw('COALESCE(MAX(route.parent_zone_name), \'\') as route_name'),
                DB::raw('COALESCE(SUM(d.tank_weight), 0) as tank_weight'),
                DB::raw('COALESCE(SUM(d.waste_weight), 0) as waste_weight'),
                DB::raw('COALESCE(SUM(COALESCE(d.tank_waste_weight, d.tank_weight + d.waste_weight)), 0) as total_weight'),
                DB::raw('COUNT(d.id) as tank_count'),
            ])
            ->orderBy(DB::raw('MAX(t.doc_date)'))
            ->orderBy('t.id');
    }

    private function summaryQuery(array $filters): Builder
    {
        if ($this->canUseRollup($filters)) {
            return DB::table('tb_report_weight_daily')
                ->whereBetween('doc_date', [$filters['date_from'], $filters['date_to']])
                ->select([
                    DB::raw('MAX(route_code) as route_code'),
                    DB::raw('MAX(route_code) as route_name'),
                    'hospital_id',
                    'route_parent_zone_id',
                    DB::raw('MAX(hospital_code) as hospital_code'),
                    DB::raw('MAX(hospital_name) as hospital_name'),
                    'waste_type_id',
                    DB::raw('MAX(waste_name) as waste_name'),
                    DB::raw('ROUND(SUM(tank_weight), 2) as tank_weight'),
                    DB::raw('ROUND(SUM(waste_weight), 2) as waste_weight'),
                    DB::raw('ROUND(SUM(total_weight), 2) as total_weight'),
                    DB::raw('SUM(txn_count) as txn_count'),
                    DB::raw('SUM(tank_count) as tank_count'),
                ])
                ->groupBy('hospital_id', 'waste_type_id', 'route_parent_zone_id')
                ->orderBy(DB::raw('MAX(route_code)'))
                ->orderBy(DB::raw('MAX(hospital_name)'))
                ->orderBy(DB::raw('MAX(waste_name)'));
        }

        $txn = $this->perTransactionQuery($filters);

        return DB::query()
            ->fromSub($txn, 'txn')
            ->select([
                DB::raw('MAX(txn.route_code) as route_code'),
                DB::raw('MAX(txn.route_name) as route_name'),
                'txn.hospital_id',
                'txn.route_parent_zone_id',
                DB::raw('MAX(txn.hospital_code) as hospital_code'),
                DB::raw('MAX(txn.hospital_name) as hospital_name'),
                'txn.waste_type_id',
                DB::raw('MAX(txn.waste_name) as waste_name'),
                DB::raw('ROUND(SUM(txn.tank_weight), 2) as tank_weight'),
                DB::raw('ROUND(SUM(txn.waste_weight), 2) as waste_weight'),
                DB::raw('ROUND(SUM(txn.total_weight), 2) as total_weight'),
                DB::raw('COUNT(*) as txn_count'),
                DB::raw('SUM(txn.tank_count) as tank_count'),
            ])
            ->groupBy('txn.hospital_id', 'txn.waste_type_id', 'txn.route_parent_zone_id')
            ->orderBy(DB::raw('MAX(txn.route_code)'))
            ->orderBy(DB::raw('MAX(txn.hospital_name)'))
            ->orderBy(DB::raw('MAX(txn.waste_name)'));
    }

    private function canUseRollup(array $filters): bool
    {
        if (! SchemaCache::hasTable('tb_report_weight_daily')) {
            return false;
        }
        foreach (['route_id', 'hospital_id', 'factory_id', 'driver_id', 'car_id', 'worker_id', 'waste_type_id'] as $key) {
            if ((int) ($filters[$key] ?? 0) > 0) {
                return false;
            }
        }
        if (($filters['record_no'] ?? '') !== '') {
            return false;
        }

        $coverage = DB::table('tb_report_weight_daily')
            ->whereBetween('doc_date', [$filters['date_from'], $filters['date_to']])
            ->selectRaw('MIN(doc_date) as min_d, MAX(doc_date) as max_d, COUNT(DISTINCT doc_date) as days')
            ->first();
        if (! $coverage || ! $coverage->min_d) {
            return false;
        }

        $expectedDays = Carbon::parse($filters['date_from'])->diffInDays(Carbon::parse($filters['date_to'])) + 1;

        return (int) $coverage->days >= $expectedDays
            && $coverage->min_d <= $filters['date_from']
            && $coverage->max_d >= $filters['date_to'];
    }

    private function paginateSummaryRows(array $filters, Request $request): LengthAwarePaginator
    {
        return $this->summaryQuery($filters)
            ->paginate($filters['per_page'], ['*'], 'page', max(1, (int) $request->input('page', 1)))
            ->appends($request->query());
    }

    private function paginateDetailRows(array $filters, Request $request, string $mode): LengthAwarePaginator
    {
        $paginator = $this->perTransactionQuery($filters)
            ->paginate($filters['per_page'], ['*'], 'page', max(1, (int) $request->input('page', 1)))
            ->appends($request->query());

        $mapped = $this->mapDetailRows(collect($paginator->items()), $mode);
        $paginator->setCollection($mapped);

        return $paginator;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    private function mapDetailRows(Collection $rows, string $mode): Collection
    {
        return $rows->map(function ($row) use ($mode) {
            if ($mode === self::MODE_INSPECTION) {
                $note = trim((string) ($row->waste_name ?? ''));

                return (object) [
                    'doc_date' => $row->doc_date,
                    'transaction_id' => $row->transaction_id,
                    'ref_no' => $row->ref_no,
                    'hospital_id' => $row->hospital_id,
                    'hospital_name' => $row->hospital_name,
                    'waste_name' => $row->waste_name,
                    'tank_weight' => round((float) $row->tank_weight, 2),
                    'waste_weight' => round((float) $row->waste_weight, 2),
                    'total_weight' => round((float) $row->total_weight, 2),
                    'driver_name' => $row->driver_name,
                    'note' => $note !== '' ? $note : '—',
                    'reference_doc' => '',
                ];
            }

            return (object) [
                'doc_date' => $row->doc_date,
                'transaction_id' => $row->transaction_id,
                'ref_no' => $row->ref_no ?: (string) $row->transaction_id,
                'reference_doc' => '',
                'tank_weight' => round((float) $row->tank_weight, 2),
                'waste_weight' => round((float) $row->waste_weight, 2),
                'total_weight' => round((float) $row->total_weight, 2),
                'driver_name' => $row->driver_name,
                'waste_name' => $row->waste_name,
                'hospital_name' => $row->hospital_name,
            ];
        })->values();
    }

    /**
     * @return array{tank_weight: float, waste_weight: float, total_weight: float, txn_count: int, tank_count: int}
     */
    private function totalsFromSql(array $filters): array
    {
        if ($this->canUseRollup($filters)) {
            $row = DB::table('tb_report_weight_daily')
                ->whereBetween('doc_date', [$filters['date_from'], $filters['date_to']])
                ->selectRaw('COALESCE(SUM(tank_weight), 0) as tank_weight')
                ->selectRaw('COALESCE(SUM(waste_weight), 0) as waste_weight')
                ->selectRaw('COALESCE(SUM(total_weight), 0) as total_weight')
                ->selectRaw('COALESCE(SUM(txn_count), 0) as txn_count')
                ->selectRaw('COALESCE(SUM(tank_count), 0) as tank_count')
                ->first();
        } else {
            $row = DB::query()
                ->fromSub($this->perTransactionQuery($filters), 'txn')
                ->selectRaw('COALESCE(SUM(txn.tank_weight), 0) as tank_weight')
                ->selectRaw('COALESCE(SUM(txn.waste_weight), 0) as waste_weight')
                ->selectRaw('COALESCE(SUM(txn.total_weight), 0) as total_weight')
                ->selectRaw('COUNT(*) as txn_count')
                ->selectRaw('COALESCE(SUM(txn.tank_count), 0) as tank_count')
                ->first();
        }

        return [
            'tank_weight' => round((float) ($row->tank_weight ?? 0), 2),
            'waste_weight' => round((float) ($row->waste_weight ?? 0), 2),
            'total_weight' => round((float) ($row->total_weight ?? 0), 2),
            'txn_count' => (int) ($row->txn_count ?? 0),
            'tank_count' => (int) ($row->tank_count ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildFilterLabel(array $filters): string
    {
        $parts = [
            'ระหว่างวันที่ '.$this->thDate($filters['date_from']).' ถึงวันที่ '.$this->thDate($filters['date_to']),
        ];

        if (! empty($filters['date_capped'])) {
            $parts[] = '(จำกัดไม่เกิน '.$filters['max_range_days'].' วัน)';
        }

        if ($filters['route_id'] > 0 && SchemaCache::hasTable('tb_parent_zone')) {
            $route = DB::table('tb_parent_zone')->where('id', $filters['route_id'])->first();
            if ($route) {
                $parts[] = 'ตามสาย '.trim(($route->parent_zone_code ?? '').' '.($route->parent_zone_name ?? ''));
            }
        }
        if ($filters['hospital_id'] > 0) {
            $h = DB::table('tb_hospital')->where('id', $filters['hospital_id'])->value('hospital_name');
            if ($h) {
                $parts[] = 'ตามโรงพยาบาล '.$h;
            }
        }
        if ($filters['driver_id'] > 0) {
            $d = DB::table('tb_user')->where('id', $filters['driver_id'])->first();
            if ($d) {
                $parts[] = 'ตามพนักงานขับรถ '.($d->full_name ?: $d->uname);
            }
        }
        if ($filters['car_id'] > 0) {
            $car = DB::table('tb_car')->where('id', $filters['car_id'])->value('car_no');
            if ($car) {
                $parts[] = 'ตามทะเบียนรถ '.$car;
            }
        }
        if ($filters['factory_id'] > 0) {
            $f = DB::table('tb_factory')->where('id', $filters['factory_id'])->first();
            if ($f) {
                $parts[] = 'ตามศูนย์กำจัด '.($f->shot_name ?: $f->full_name);
            }
        }
        if ($filters['waste_type_id'] > 0) {
            $w = DB::table('tb_waste_type')->where('id', $filters['waste_type_id'])->value('waste_name');
            if ($w) {
                $parts[] = 'ตามประเภทมูลฝอย '.$w;
            }
        }
        if ($filters['record_no'] !== '') {
            $parts[] = 'ตามเลขที่บันทึก '.$filters['record_no'];
        }

        return 'ข้อมูล'.implode(' ', $parts);
    }

    /**
     * Header lines for inspection PDF (hospital above date range).
     *
     * @param  array<string, mixed>  $filters
     * @return array{hospital_name: ?string, date_label: string, extra_label: ?string}
     */
    public function buildInspectionPdfHeader(array $filters): array
    {
        $dateLabel = 'ข้อมูลระหว่างวันที่ '.$this->thDate($filters['date_from']).' ถึงวันที่ '.$this->thDate($filters['date_to']);
        if (! empty($filters['date_capped'])) {
            $dateLabel .= ' (จำกัดไม่เกิน '.$filters['max_range_days'].' วัน)';
        }

        $hospitalName = null;
        if ($filters['hospital_id'] > 0) {
            $hospitalName = DB::table('tb_hospital')->where('id', $filters['hospital_id'])->value('hospital_name');
            $hospitalName = $hospitalName ? (string) $hospitalName : null;
        }

        $extras = [];
        if ($filters['route_id'] > 0 && SchemaCache::hasTable('tb_parent_zone')) {
            $route = DB::table('tb_parent_zone')->where('id', $filters['route_id'])->first();
            if ($route) {
                $extras[] = 'สาย '.trim(($route->parent_zone_code ?? '').' '.($route->parent_zone_name ?? ''));
            }
        }
        if ($filters['driver_id'] > 0) {
            $d = DB::table('tb_user')->where('id', $filters['driver_id'])->first();
            if ($d) {
                $extras[] = 'พนักงานขับรถ '.($d->full_name ?: $d->uname);
            }
        }
        if ($filters['car_id'] > 0) {
            $car = DB::table('tb_car')->where('id', $filters['car_id'])->value('car_no');
            if ($car) {
                $extras[] = 'ทะเบียนรถ '.$car;
            }
        }
        if ($filters['factory_id'] > 0) {
            $f = DB::table('tb_factory')->where('id', $filters['factory_id'])->first();
            if ($f) {
                $extras[] = 'ศูนย์กำจัด '.($f->shot_name ?: $f->full_name);
            }
        }
        if ($filters['waste_type_id'] > 0) {
            $w = DB::table('tb_waste_type')->where('id', $filters['waste_type_id'])->value('waste_name');
            if ($w) {
                $extras[] = 'ประเภทมูลฝอย '.$w;
            }
        }
        if ($filters['record_no'] !== '') {
            $extras[] = 'เลขที่บันทึก '.$filters['record_no'];
        }

        return [
            'hospital_name' => $hospitalName,
            'date_label' => $dateLabel,
            'extra_label' => $extras !== [] ? implode(' · ', $extras) : null,
        ];
    }

    private function thDate(string $ymd): string
    {
        return Carbon::parse($ymd)->format('d/m/Y');
    }
}
