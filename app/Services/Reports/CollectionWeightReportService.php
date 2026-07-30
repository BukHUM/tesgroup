<?php

namespace App\Services\Reports;

use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานน้ำหนักเก็บขนแบบระบบเก่า — สรุปรวม / ใบตรวจรับ / รายละเอียดต่อ รพ.
 * ฟิลเตอร์สายงานอย่างเดียว (กับช่วงวันที่) ใช้ได้โดยไม่บังคับโรงพยาบาล
 */
class CollectionWeightReportService
{
    public const MODE_SUMMARY = 'summary';

    public const MODE_INSPECTION = 'inspection';

    public const MODE_HOSPITAL = 'hospital';

    /**
     * @return array{
     *     filters: array<string, mixed>,
     *     mode: string,
     *     rows: Collection<int, object>,
     *     totals: array{tank_weight: float, waste_weight: float, total_weight: float, txn_count: int, tank_count: int},
     *     filter_label: string
     * }
     */
    public function build(Request $request): array
    {
        $filters = $this->normalizeFilters($request);
        $mode = $filters['mode'];

        $base = $this->baseQuery($filters);
        $agg = $this->aggregatedRows($base);

        $rows = match ($mode) {
            self::MODE_HOSPITAL => $this->hospitalDetailRows($agg, $filters),
            self::MODE_INSPECTION => $this->inspectionRows($agg, $filters),
            default => $this->summaryRows($agg),
        };

        return [
            'filters' => $filters,
            'mode' => $mode,
            'rows' => $rows,
            'totals' => $this->totalsFromRows($agg),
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
            'route_id' => (int) $request->input('route_id', 0),
            'hospital_id' => (int) $request->input('hospital_id', 0),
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
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters)
    {
        $tx = TransactionTables::allTransactions();
        $dtl = TransactionTables::allTransactionDtl();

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
     * One row per transaction + effective waste type (header or dtl).
     *
     * @return Collection<int, object>
     */
    private function aggregatedRows($base): Collection
    {
        $hasDtlWaste = SchemaCache::hasColumn('tb_transaction_dtl', 'waste_type_id');

        $wasteTypeIdExpr = $hasDtlWaste
            ? 'COALESCE(MAX(d.waste_type_id), t.waste_type_id)'
            : 't.waste_type_id';
        $wasteNameExpr = $hasDtlWaste
            ? 'COALESCE(MAX(wt_dtl.waste_name), MAX(wt_header.waste_name), \'\')'
            : 'COALESCE(MAX(wt_header.waste_name), \'\')';

        return $base
            ->groupBy([
                't.id',
                't.doc_date',
                't.ref_no',
                't.hospital_id',
                't.factory_id',
                't.driver_id',
                't.car_id',
                't.route_parent_zone_id',
                't.waste_type_id',
                't.time_in',
                't.time_out',
                'h.hospital_code',
                'h.hospital_name',
                'f.full_name',
                'f.shot_name',
                'driver.full_name',
                'driver.uname',
                'c.car_no',
                'route.parent_zone_code',
                'route.parent_zone_name',
            ])
            ->select([
                't.id as transaction_id',
                't.doc_date',
                't.ref_no',
                't.hospital_id',
                't.factory_id',
                't.driver_id',
                't.car_id',
                't.route_parent_zone_id',
                't.time_in',
                't.time_out',
                DB::raw($wasteTypeIdExpr.' as waste_type_id'),
                DB::raw($wasteNameExpr.' as waste_name'),
                'h.hospital_code',
                'h.hospital_name',
                DB::raw('COALESCE(f.shot_name, f.full_name, \'\') as factory_name'),
                DB::raw('COALESCE(driver.full_name, driver.uname, \'\') as driver_name'),
                'c.car_no',
                DB::raw('COALESCE(route.parent_zone_code, \'\') as route_code'),
                DB::raw('COALESCE(route.parent_zone_name, \'\') as route_name'),
                DB::raw('COALESCE(SUM(d.tank_weight), 0) as tank_weight'),
                DB::raw('COALESCE(SUM(d.waste_weight), 0) as waste_weight'),
                DB::raw('COALESCE(SUM(COALESCE(d.tank_waste_weight, d.tank_weight + d.waste_weight)), 0) as total_weight'),
                DB::raw('COUNT(d.id) as tank_count'),
            ])
            ->orderBy('t.doc_date')
            ->orderBy('t.id')
            ->get();
    }

    /**
     * @param  Collection<int, object>  $agg
     * @return Collection<int, object>
     */
    private function summaryRows(Collection $agg): Collection
    {
        return $agg
            ->groupBy(function ($row) {
                return ((int) $row->hospital_id).'|'.((int) ($row->waste_type_id ?? 0)).'|'.((int) ($row->route_parent_zone_id ?? 0));
            })
            ->map(function (Collection $group) {
                $first = $group->first();

                return (object) [
                    'route_code' => $first->route_code,
                    'route_name' => $first->route_name,
                    'hospital_id' => $first->hospital_id,
                    'hospital_code' => $first->hospital_code,
                    'hospital_name' => $first->hospital_name,
                    'waste_type_id' => $first->waste_type_id,
                    'waste_name' => $first->waste_name,
                    'tank_weight' => round((float) $group->sum('tank_weight'), 2),
                    'waste_weight' => round((float) $group->sum('waste_weight'), 2),
                    'total_weight' => round((float) $group->sum('total_weight'), 2),
                    'txn_count' => $group->count(),
                    'tank_count' => (int) $group->sum('tank_count'),
                ];
            })
            ->values()
            ->sortBy([
                ['route_code', 'asc'],
                ['hospital_name', 'asc'],
                ['waste_name', 'asc'],
            ])
            ->values();
    }

    /**
     * @param  Collection<int, object>  $agg
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    private function inspectionRows(Collection $agg, array $filters): Collection
    {
        $rows = $agg;
        if ($filters['hospital_id'] > 0) {
            $rows = $rows->where('hospital_id', $filters['hospital_id'])->values();
        }

        return $rows->map(function ($row) {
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
        })->values();
    }

    /**
     * @param  Collection<int, object>  $agg
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    private function hospitalDetailRows(Collection $agg, array $filters): Collection
    {
        $rows = $agg;
        if ($filters['hospital_id'] > 0) {
            $rows = $rows->where('hospital_id', $filters['hospital_id'])->values();
        }

        return $rows->map(function ($row) {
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
     * @param  Collection<int, object>  $agg
     * @return array{tank_weight: float, waste_weight: float, total_weight: float, txn_count: int, tank_count: int}
     */
    private function totalsFromRows(Collection $agg): array
    {
        return [
            'tank_weight' => round((float) $agg->sum('tank_weight'), 2),
            'waste_weight' => round((float) $agg->sum('waste_weight'), 2),
            'total_weight' => round((float) $agg->sum('total_weight'), 2),
            'txn_count' => $agg->count(),
            'tank_count' => (int) $agg->sum('tank_count'),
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

        return 'การแสดงข้อมูล'.implode(' ', $parts);
    }

    private function thDate(string $ymd): string
    {
        return Carbon::parse($ymd)->format('d/m/Y');
    }
}
