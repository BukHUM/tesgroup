<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * แหล่งข้อมูล โรงพยาบาล → โรงกำจัด: สัญญา → แผนขนส่ง → ประวัติรายการล่าสุด → สายงาน (อนุมาน)
 */
class HospitalFactoryMappingService
{
    private ?bool $hasDefaultFactoryColumn = null;

    private function hasDefaultFactoryColumn(): bool
    {
        if ($this->hasDefaultFactoryColumn !== null) {
            return $this->hasDefaultFactoryColumn;
        }

        $this->hasDefaultFactoryColumn = SchemaCache::hasTable('tb_hospital')
            && SchemaCache::hasColumn('tb_hospital', 'default_factory_id');

        return $this->hasDefaultFactoryColumn;
    }

    /**
     * @return list<int>
     */
    private function defaultIdsForHospital(Hospital $hospital, array $defaultMap): array
    {
        $hospitalId = (int) $hospital->id;
        $defaultIds = $defaultMap[$hospitalId] ?? [];
        if ($defaultIds === [] && $this->hasDefaultFactoryColumn()) {
            $savedDefault = (int) ($hospital->default_factory_id ?? 0);
            if ($savedDefault > 0) {
                $defaultIds = [$savedDefault];
            }
        }

        return $defaultIds;
    }
    /**
     * @return array<int, list<int>>
     */
    public function defaultFactoryIdsByHospital(): array
    {
        if (! SchemaCache::hasTable('tb_hospital') || ! SchemaCache::hasColumn('tb_hospital', 'default_factory_id')) {
            return [];
        }

        return DB::table('tb_hospital')
            ->where('inactive', 0)
            ->whereNotNull('default_factory_id')
            ->where('default_factory_id', '>', 0)
            ->pluck('default_factory_id', 'id')
            ->mapWithKeys(fn ($factoryId, $hospitalId) => [(int) $hospitalId => [(int) $factoryId]])
            ->all();
    }

    /**
     * @return array<int, list<int>>
     */
    public function contractFactoryIdsByHospital(): array
    {
        if (! SchemaCache::hasTable('tb_hospital_contract')) {
            return [];
        }

        $hospitalColumn = $this->hospitalContractHospitalColumn();
        if ($hospitalColumn === null || ! SchemaCache::hasColumn('tb_hospital_contract', 'factory_id')) {
            return [];
        }

        return DB::table('tb_hospital_contract')
            ->where('inactive', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->whereNotNull($hospitalColumn)
            ->where($hospitalColumn, '>', 0)
            ->get([$hospitalColumn, 'factory_id'])
            ->groupBy(fn ($row) => (int) $row->{$hospitalColumn})
            ->map(fn ($rows) => $rows
                ->pluck('factory_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @return array<int, list<int>>
     */
    public function planFactoryIdsByHospital(): array
    {
        if (! SchemaCache::hasTable('tb_plan_transport')
            || ! SchemaCache::hasColumn('tb_plan_transport', 'hospital_id')
            || ! SchemaCache::hasColumn('tb_plan_transport', 'factory_id')) {
            return [];
        }

        return DB::table('tb_plan_transport')
            ->where('inactive', 0)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->get(['hospital_id', 'factory_id'])
            ->groupBy(fn ($row) => (int) $row->hospital_id)
            ->map(fn ($rows) => $rows
                ->pluck('factory_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @return array<int, array{factory_id: int, doc_date: string, transaction_id: int}>
     */
    public function latestTransactionFactoryByHospital(): array
    {
        if (! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return $this->latestTransactionFactoryByHospitalFromSql();
        }

        return $this->latestTransactionFactoryByHospitalFromCollection();
    }

    /**
     * @return array<int, array{factory_id: int, doc_date: string, transaction_id: int}>
     */
    private function latestTransactionFactoryByHospitalFromSql(): array
    {
        $rows = DB::select('
            SELECT id, hospital_id, factory_id, doc_date
            FROM (
                SELECT id, hospital_id, factory_id, doc_date,
                    ROW_NUMBER() OVER (
                        PARTITION BY hospital_id
                        ORDER BY doc_date DESC, id DESC
                    ) AS row_num
                FROM tb_transaction
                WHERE inactive = 0
                    AND hospital_id IS NOT NULL AND hospital_id > 0
                    AND factory_id IS NOT NULL AND factory_id > 0
            ) ranked
            WHERE row_num = 1
        ');

        $latest = [];
        foreach ($rows as $row) {
            $hospitalId = (int) $row->hospital_id;
            $latest[$hospitalId] = [
                'factory_id' => (int) $row->factory_id,
                'doc_date' => $row->doc_date instanceof \DateTimeInterface
                    ? $row->doc_date->format('Y-m-d')
                    : (string) $row->doc_date,
                'transaction_id' => (int) $row->id,
            ];
        }

        return $latest;
    }

    /**
     * @return array<int, array{factory_id: int, doc_date: string, transaction_id: int}>
     */
    private function latestTransactionFactoryByHospitalFromCollection(): array
    {
        $rows = Transaction::query()
            ->where('inactive', 0)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->orderByDesc('doc_date')
            ->orderByDesc('id')
            ->get(['id', 'hospital_id', 'factory_id', 'doc_date']);

        $latest = [];
        foreach ($rows as $row) {
            $hospitalId = (int) $row->hospital_id;
            if (isset($latest[$hospitalId])) {
                continue;
            }
            $latest[$hospitalId] = [
                'factory_id' => (int) $row->factory_id,
                'doc_date' => $row->doc_date instanceof \DateTimeInterface
                    ? $row->doc_date->format('Y-m-d')
                    : (string) $row->doc_date,
                'transaction_id' => (int) $row->id,
            ];
        }

        return $latest;
    }

    /**
     * @return array{
     *   contract_factory_ids: list<int>,
     *   plan_factory_ids: list<int>,
     *   latest_transaction: ?array{factory_id: int, doc_date: string, transaction_id: int},
     *   route_factory_ids: list<int>,
     *   default_factory_ids: list<int>,
     *   primary_source: string,
     *   primary_factory_ids: list<int>
     * }
     */
    public function resolveForHospital(
        Hospital $hospital,
        ?array $contractMap = null,
        ?array $planMap = null,
        ?array $latestTxnMap = null,
        ?Collection $factoriesById = null,
        ?Collection $routesById = null,
        ?array $defaultMap = null,
        ?array $routeFactoryCache = null,
    ): array {
        $contractMap ??= $this->contractFactoryIdsByHospital();
        $planMap ??= $this->planFactoryIdsByHospital();
        $latestTxnMap ??= $this->latestTransactionFactoryByHospital();
        $defaultMap ??= $this->defaultFactoryIdsByHospital();
        $factoriesById ??= Factory::query()->active()->get(['id', 'full_name', 'shot_name', 'parent_zone_id'])->keyBy('id');
        $routesById ??= ParentZone::query()->active()->routes()->get()->keyBy('id');

        $hospitalId = (int) $hospital->id;
        $contractIds = $contractMap[$hospitalId] ?? [];
        $planIds = $planMap[$hospitalId] ?? [];
        $latestTxn = $latestTxnMap[$hospitalId] ?? null;
        $defaultIds = $defaultMap[$hospitalId] ?? [];
        if ($defaultIds === [] && $this->hasDefaultFactoryColumn()) {
            $savedDefault = (int) ($hospital->default_factory_id ?? 0);
            if ($savedDefault > 0) {
                $defaultIds = [$savedDefault];
            }
        }

        $needsRoute = $defaultIds === [] && $contractIds === [] && $planIds === [] && $latestTxn === null;
        $routeIds = [];
        if ($needsRoute) {
            $hospital->loadMissing('parentZone.parentZone');
            $route = $hospital->parentZone?->isRoute() ? $hospital->parentZone : null;
            if ($route !== null) {
                $regionId = (int) ($hospital->resolvedRegionId() ?? $route->parent_id ?? 0);
                $cacheKey = $route->id.':'.$regionId;
                if ($routeFactoryCache !== null && array_key_exists($cacheKey, $routeFactoryCache)) {
                    $routeIds = $routeFactoryCache[$cacheKey];
                } else {
                    $selection = app(TransactionFactorySelectionService::class);
                    $allowed = $selection->allowedFactoryIds($route, $hospital, $contractIds, $factoriesById);
                    $routeIds = is_array($allowed) ? $allowed : [];
                }
            }
        }

        $primarySource = 'none';
        $primaryIds = [];

        if ($defaultIds !== []) {
            $primarySource = 'hospital_default';
            $primaryIds = $defaultIds;
        } elseif ($contractIds !== []) {
            $primarySource = 'contract';
            $primaryIds = $contractIds;
        } elseif ($planIds !== []) {
            $primarySource = 'plan';
            $primaryIds = $planIds;
        } elseif ($latestTxn !== null) {
            $primarySource = 'transaction';
            $primaryIds = [$latestTxn['factory_id']];
        } elseif ($routeIds !== []) {
            $primarySource = 'route';
            $primaryIds = $routeIds;
        }

        return [
            'contract_factory_ids' => $contractIds,
            'plan_factory_ids' => $planIds,
            'latest_transaction' => $latestTxn,
            'route_factory_ids' => $routeIds,
            'default_factory_ids' => $defaultIds,
            'primary_source' => $primarySource,
            'primary_factory_ids' => $primaryIds,
        ];
    }

    /**
     * @param  Collection<int, Hospital>  $hospitals
     * @return array<int, array{label: string, labels: list<string>, source: string, source_label: string}>
     */
    public function primaryDisplayByHospitals(Collection $hospitals): array
    {
        if ($hospitals->isEmpty()) {
            return [];
        }

        $contractMap = $this->contractFactoryIdsByHospital();
        $planMap = $this->planFactoryIdsByHospital();
        $latestTxnMap = $this->latestTransactionFactoryByHospital();
        $defaultMap = $this->defaultFactoryIdsByHospital();
        $factoriesById = Factory::query()->active()->with(['parentZone', 'regions'])->get(['id', 'full_name', 'shot_name', 'parent_zone_id'])->keyBy('id');

        $hospitals->loadMissing(['parentZone.parentZone']);

        $routeFactoryCache = $this->buildRouteFactoryCache(
            $hospitals,
            $factoriesById,
            $contractMap,
            $planMap,
            $latestTxnMap,
            $defaultMap,
        );

        $display = [];
        foreach ($hospitals as $hospital) {
            $mapping = $this->resolveForHospital(
                $hospital,
                $contractMap,
                $planMap,
                $latestTxnMap,
                $factoriesById,
                null,
                $defaultMap,
                $routeFactoryCache,
            );

            $factoryLabels = $this->factoryLabels($mapping['primary_factory_ids'], $factoriesById);
            $display[(int) $hospital->id] = [
                'label' => $factoryLabels === [] ? '' : implode('; ', $factoryLabels),
                'labels' => $factoryLabels,
                'source' => $mapping['primary_source'],
                'source_label' => $this->primarySourceLabel($mapping['primary_source']),
            ];
        }

        return $display;
    }

    /**
     * @return list<string>
     */
    public function exportHeaders(): array
    {
        return [
            'ลำดับ',
            'ID รพ.',
            'รหัส รพ.',
            'ชื่อโรงพยาบาล',
            'สายงาน',
            'โรงกำจัด (สัญญา)',
            'โรงกำจัด (แผนขนส่ง)',
            'โรงกำจัด (รายการล่าสุด)',
            'วันที่รายการล่าสุด',
            'แหล่งที่ใช้เป็นหลัก',
            'โรงกำจัดหลัก',
            'สถานะ รพ.',
        ];
    }

    /**
     * @return Collection<int, array<int, mixed>>
     */
    public function exportRows(?Collection $hospitals = null): Collection
    {
        $contractMap = $this->contractFactoryIdsByHospital();
        $planMap = $this->planFactoryIdsByHospital();
        $latestTxnMap = $this->latestTransactionFactoryByHospital();
        $defaultMap = $this->defaultFactoryIdsByHospital();
        $factoriesById = Factory::query()->get(['id', 'full_name', 'shot_name'])->keyBy('id');
        $activeFactoriesById = Factory::query()->active()->with(['parentZone', 'regions'])->get(['id', 'full_name', 'shot_name', 'parent_zone_id'])->keyBy('id');

        $hospitals ??= Hospital::query()
            ->select('id', 'hospital_name', 'hospital_code', 'inactive', 'parent_zone_id', 'default_factory_id')
            ->with(['parentZone.parentZone'])
            ->orderBy('hospital_name')
            ->get();

        $routeFactoryCache = $this->buildRouteFactoryCache(
            $hospitals,
            $activeFactoriesById,
            $contractMap,
            $planMap,
            $latestTxnMap,
            $defaultMap,
        );
        $routeLabels = $this->routeLabelsByHospitalZone($hospitals);

        $rows = [];
        foreach ($hospitals->values() as $index => $hospital) {
            $hospitalId = (int) $hospital->id;
            $contractIds = $contractMap[$hospitalId] ?? [];
            $planIds = $planMap[$hospitalId] ?? [];
            $latestTxn = $latestTxnMap[$hospitalId] ?? null;
            $defaultIds = $this->defaultIdsForHospital($hospital, $defaultMap);
            $routeIds = [];

            if ($defaultIds === [] && $contractIds === [] && $planIds === [] && $latestTxn === null) {
                $route = $hospital->parentZone?->isRoute() ? $hospital->parentZone : null;
                if ($route !== null) {
                    $regionId = (int) ($hospital->resolvedRegionId() ?? $route->parent_id ?? 0);
                    $routeIds = $routeFactoryCache[$route->id.':'.$regionId] ?? [];
                }
            }

            $primarySource = 'none';
            $primaryIds = [];
            if ($defaultIds !== []) {
                $primarySource = 'hospital_default';
                $primaryIds = $defaultIds;
            } elseif ($contractIds !== []) {
                $primarySource = 'contract';
                $primaryIds = $contractIds;
            } elseif ($planIds !== []) {
                $primarySource = 'plan';
                $primaryIds = $planIds;
            } elseif ($latestTxn !== null) {
                $primarySource = 'transaction';
                $primaryIds = [$latestTxn['factory_id']];
            } elseif ($routeIds !== []) {
                $primarySource = 'route';
                $primaryIds = $routeIds;
            }

            $latestFactory = $latestTxn
                ? $this->factoryLabel($factoriesById->get($latestTxn['factory_id']))
                : '—';

            $rows[] = [
                $index + 1,
                $hospital->id,
                $hospital->hospital_code ?? '',
                $hospital->hospital_name,
                $routeLabels[$hospitalId] ?? '—',
                $this->formatFactoryList($contractIds, $factoriesById),
                $this->formatFactoryList($planIds, $factoriesById),
                $latestFactory,
                $latestTxn['doc_date'] ?? '—',
                $this->primarySourceLabel($primarySource),
                $this->formatFactoryList($primaryIds, $factoriesById),
                (int) $hospital->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
            ];
        }

        return collect($rows);
    }

    /**
     * @param  list<int>  $factoryIds
     * @return list<string>
     */
    public function factoryLabels(array $factoryIds, Collection $factoriesById): array
    {
        if ($factoryIds === []) {
            return [];
        }

        return collect($factoryIds)
            ->map(fn (int $id) => $this->factoryLabel($factoriesById->get($id)) ?: (string) $id)
            ->filter(fn (string $label) => $label !== '')
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $factoryIds
     */
    public function formatFactoryList(array $factoryIds, Collection $factoriesById): string
    {
        $labels = $this->factoryLabels($factoryIds, $factoriesById);

        return $labels === [] ? '—' : implode('; ', $labels);
    }

    public function primarySourceLabel(string $source): string
    {
        return match ($source) {
            'hospital_default' => 'ตั้งค่าในโรงพยาบาล',
            'contract' => 'สัญญา',
            'plan' => 'แผนขนส่ง',
            'transaction' => 'ประวัติรายการล่าสุด',
            'route' => 'สายงาน/ภูมิภาค',
            default => 'ไม่ระบุ',
        };
    }

    private function factoryLabel(?Factory $factory): string
    {
        if ($factory === null) {
            return '';
        }

        $name = trim((string) ($factory->full_name ?: $factory->shot_name));

        return $name !== '' ? $name : (string) $factory->id;
    }

    private function hospitalContractHospitalColumn(): ?string
    {
        if (SchemaCache::hasColumn('tb_hospital_contract', 'hospital_id')) {
            return 'hospital_id';
        }
        if (SchemaCache::hasColumn('tb_hospital_contract', 'hos_id')) {
            return 'hos_id';
        }

        return null;
    }

    /**
     * @param  Collection<int, Hospital>  $hospitals
     * @param  Collection<int, Factory>  $factoriesById
     * @param  array<int, list<int>>|null  $contractMap
     * @param  array<int, list<int>>|null  $planMap
     * @param  array<int, array{factory_id: int, doc_date: string, transaction_id: int}>|null  $latestTxnMap
     * @param  array<int, list<int>>|null  $defaultMap
     * @return array<string, list<int>>
     */
    private function buildRouteFactoryCache(
        Collection $hospitals,
        Collection $factoriesById,
        ?array $contractMap = null,
        ?array $planMap = null,
        ?array $latestTxnMap = null,
        ?array $defaultMap = null,
    ): array {
        $cache = [];
        $factoriesByRouteId = $this->factoryIdsByRouteId($factoriesById);
        $selection = app(TransactionFactorySelectionService::class);

        foreach ($hospitals as $hospital) {
            $hospitalId = (int) $hospital->id;
            if ($defaultMap !== null) {
                $defaultIds = $this->defaultIdsForHospital($hospital, $defaultMap);
                if ($defaultIds !== []) {
                    continue;
                }
            }
            if ($contractMap !== null && ($contractMap[$hospitalId] ?? []) !== []) {
                continue;
            }
            if ($planMap !== null && ($planMap[$hospitalId] ?? []) !== []) {
                continue;
            }
            if ($latestTxnMap !== null && isset($latestTxnMap[$hospitalId])) {
                continue;
            }

            $route = $hospital->parentZone?->isRoute() ? $hospital->parentZone : null;
            if ($route === null) {
                continue;
            }

            $regionId = (int) ($hospital->resolvedRegionId() ?? $route->parent_id ?? 0);
            $cacheKey = $route->id.':'.$regionId;
            if (isset($cache[$cacheKey])) {
                continue;
            }

            $routeId = (int) $route->id;
            if (($factoriesByRouteId[$routeId] ?? []) !== []) {
                $cache[$cacheKey] = $factoriesByRouteId[$routeId];

                continue;
            }

            $allowed = $selection->allowedFactoryIds($route, $hospital, [], $factoriesById);
            $cache[$cacheKey] = is_array($allowed) ? $allowed : [];
        }

        return $cache;
    }

    /**
     * @param  Collection<int, Factory>  $factoriesById
     * @return array<int, list<int>>
     */
    private function factoryIdsByRouteId(Collection $factoriesById): array
    {
        $map = [];
        foreach ($factoriesById as $factory) {
            $routeId = (int) ($factory->parent_zone_id ?? 0);
            if ($routeId > 0) {
                $map[$routeId][] = (int) $factory->id;
            }
        }

        return $map;
    }

    /**
     * @param  Collection<int, Hospital>  $hospitals
     * @return array<int, string>
     */
    private function routeLabelsByHospitalZone(Collection $hospitals): array
    {
        $zoneIds = $hospitals
            ->pluck('parent_zone_id')
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($zoneIds === []) {
            return [];
        }

        $zonesById = ParentZone::query()
            ->whereIn('id', $zoneIds)
            ->with(['parentZone', 'thailandProvinces'])
            ->get()
            ->keyBy('id');

        $labelByZoneId = [];
        foreach ($zonesById as $zone) {
            if ($zone->isRoute()) {
                $labelByZoneId[(int) $zone->id] = $zone->routeHospitalDisplayLabel();
            }
        }

        $labels = [];
        foreach ($hospitals as $hospital) {
            $zoneId = (int) ($hospital->parent_zone_id ?? 0);
            $labels[(int) $hospital->id] = $labelByZoneId[$zoneId] ?? '—';
        }

        return $labels;
    }
}
