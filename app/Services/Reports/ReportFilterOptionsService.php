<?php

namespace App\Services\Reports;

use App\Models\ParentZone;
use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ตัวเลือกฟิลเตอร์รายงานที่อิงข้อมูลจริงในช่วงวันที่ (และสายงานถ้ามี)
 */
class ReportFilterOptionsService
{
    /**
     * @return array{
     *     date_from: string,
     *     date_to: string,
     *     route_id: int,
     *     routesForDropdown: list<array{id:int,label:string,search:string}>,
     *     hospitalsForDropdown: list<array{id:int,label:string,search:string,code:?string}>,
     *     driversForDropdown: list<array{id:int,label:string,search:string,uname:?string}>,
     *     carsForDropdown: list<array{id:int,label:string,search:string}>,
     *     factories: list<array{id:int,full_name:?string,shot_name:?string}>,
     *     wasteTypes: list<array{id:int,waste_name:string}>
     * }
     */
    public function options(string $dateFrom, string $dateTo, int $routeId = 0): array
    {
        $dateFrom = Carbon::parse($dateFrom)->toDateString();
        $dateTo = Carbon::parse($dateTo)->toDateString();
        if ($dateTo < $dateFrom) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $tx = $this->resolveTransactionTable($dateFrom, $dateTo);

        $base = DB::table($tx.' as t')
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$dateFrom, $dateTo]);

        $scoped = (clone $base);
        if ($routeId > 0) {
            $scoped->where('t.route_parent_zone_id', $routeId);
        }

        $routeIds = (clone $base)
            ->whereNotNull('t.route_parent_zone_id')
            ->where('t.route_parent_zone_id', '>', 0)
            ->distinct()
            ->pluck('t.route_parent_zone_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $hospitalIds = (clone $scoped)
            ->whereNotNull('t.hospital_id')
            ->where('t.hospital_id', '>', 0)
            ->distinct()
            ->pluck('t.hospital_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $driverIds = (clone $scoped)
            ->whereNotNull('t.driver_id')
            ->where('t.driver_id', '>', 0)
            ->distinct()
            ->pluck('t.driver_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $carIds = (clone $scoped)
            ->whereNotNull('t.car_id')
            ->where('t.car_id', '>', 0)
            ->distinct()
            ->pluck('t.car_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $factoryIds = (clone $scoped)
            ->whereNotNull('t.factory_id')
            ->where('t.factory_id', '>', 0)
            ->distinct()
            ->pluck('t.factory_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $wasteTypeIds = $this->wasteTypeIdsInScope($scoped, $tx, $dateFrom, $dateTo, $routeId);

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'route_id' => $routeId,
            'routesForDropdown' => $this->mapRoutes($routeIds),
            'hospitalsForDropdown' => $this->mapHospitals($hospitalIds),
            'driversForDropdown' => $this->mapDrivers($driverIds),
            'carsForDropdown' => $this->mapCars($carIds),
            'factories' => $this->mapFactories($factoryIds),
            'wasteTypes' => $this->mapWasteTypes($wasteTypeIds),
        ];
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $scoped
     * @return list<int>
     */
    private function wasteTypeIdsInScope($scoped, string $tx, string $dateFrom, string $dateTo, int $routeId): array
    {
        $headerIds = (clone $scoped)
            ->whereNotNull('t.waste_type_id')
            ->where('t.waste_type_id', '>', 0)
            ->distinct()
            ->pluck('t.waste_type_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->all();

        $dtlIds = [];
        if (SchemaCache::hasTable('tb_transaction_dtl') && SchemaCache::hasColumn('tb_transaction_dtl', 'waste_type_id')) {
            $dtl = $tx === TransactionTables::liveTransactions()
                ? TransactionTables::liveTransactionDtl()
                : TransactionTables::allTransactionDtl();

            $q = DB::table($tx.' as t')
                ->join($dtl.' as d', function ($join) {
                    $join->on('d.transaction_id', '=', 't.id')
                        ->where('d.inactive', 0);
                })
                ->where('t.inactive', 0)
                ->whereBetween('t.doc_date', [$dateFrom, $dateTo])
                ->whereNotNull('d.waste_type_id')
                ->where('d.waste_type_id', '>', 0);
            if ($routeId > 0) {
                $q->where('t.route_parent_zone_id', $routeId);
            }
            $dtlIds = $q->distinct()->pluck('d.waste_type_id')->map(fn ($id) => (int) $id)->filter()->all();
        }

        return array_values(array_unique(array_merge($headerIds, $dtlIds)));
    }

    private function resolveTransactionTable(string $dateFrom, string $dateTo): string
    {
        if ($this->canUseLiveOnly($dateFrom, $dateTo)) {
            return TransactionTables::liveTransactions();
        }

        return TransactionTables::allTransactions();
    }

    private function canUseLiveOnly(string $dateFrom, string $dateTo): bool
    {
        if (! config('transaction.unified_query.prefer_live_table', true)) {
            return false;
        }
        if (! TransactionTables::hasTransactionArchive()) {
            return true;
        }
        $days = max(1, (int) config('transaction.unified_query.live_only_within_days', 120));
        $cutoff = now()->subDays($days)->format('Y-m-d');

        return $dateFrom >= $cutoff && $dateTo >= $cutoff;
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,label:string,search:string}>
     */
    private function mapRoutes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return ParentZone::query()
            ->routes()
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('parent_zone_code')
            ->get(['id', 'parent_zone_code', 'parent_zone_name', 'parent_id', 'applies_all_regions'])
            ->map(function ($r) {
                $label = SchemaCache::hasTable('tb_thailand_province')
                    ? $r->routeListLabel()
                    : trim(($r->parent_zone_code ?? '').' '.($r->parent_zone_name ?? ''));
                if ($label === '') {
                    $label = '—';
                }

                return [
                    'id' => (int) $r->id,
                    'label' => $label,
                    'search' => trim(($r->parent_zone_code ?? '').' '.($r->parent_zone_name ?? '').' '.$label),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,label:string,search:string,code:?string}>
     */
    private function mapHospitals(array $ids): array
    {
        if ($ids === [] || ! SchemaCache::hasTable('tb_hospital')) {
            return [];
        }

        return DB::table('tb_hospital')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name', 'hospital_code'])
            ->map(fn ($h) => [
                'id' => (int) $h->id,
                'label' => trim(($h->hospital_code ? $h->hospital_code.' — ' : '').($h->hospital_name ?? '')),
                'search' => trim(($h->hospital_code ?? '').' '.($h->hospital_name ?? '').' '.$h->id),
                'code' => $h->hospital_code,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,label:string,search:string,uname:?string}>
     */
    private function mapDrivers(array $ids): array
    {
        if ($ids === [] || ! SchemaCache::hasTable('tb_user')) {
            return [];
        }

        return DB::table('tb_user')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'uname'])
            ->map(fn ($d) => [
                'id' => (int) $d->id,
                'label' => $d->full_name ?: $d->uname,
                'search' => trim(($d->full_name ?? '').' '.($d->uname ?? '').' '.$d->id),
                'uname' => $d->uname,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,label:string,search:string}>
     */
    private function mapCars(array $ids): array
    {
        if ($ids === [] || ! SchemaCache::hasTable('tb_car')) {
            return [];
        }

        return DB::table('tb_car')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('car_no')
            ->get(['id', 'car_no'])
            ->map(fn ($c) => [
                'id' => (int) $c->id,
                'label' => (string) $c->car_no,
                'search' => trim(($c->car_no ?? '').' '.$c->id),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,full_name:?string,shot_name:?string}>
     */
    private function mapFactories(array $ids): array
    {
        if ($ids === [] || ! SchemaCache::hasTable('tb_factory')) {
            return [];
        }

        return DB::table('tb_factory')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'shot_name'])
            ->map(fn ($f) => [
                'id' => (int) $f->id,
                'full_name' => $f->full_name,
                'shot_name' => $f->shot_name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id:int,waste_name:string}>
     */
    private function mapWasteTypes(array $ids): array
    {
        if ($ids === [] || ! SchemaCache::hasTable('tb_waste_type')) {
            return [];
        }

        return DB::table('tb_waste_type')
            ->whereIn('id', $ids)
            ->where('inactive', 0)
            ->orderBy('waste_name')
            ->get(['id', 'waste_name'])
            ->map(fn ($w) => [
                'id' => (int) $w->id,
                'waste_name' => (string) $w->waste_name,
            ])
            ->values()
            ->all();
    }
}
