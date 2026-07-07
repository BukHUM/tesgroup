<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\Car;
use App\Models\ParentZone;
use App\Support\HospitalLegacyRouteMapper;
use Illuminate\Support\Facades\DB;

class LegacyCarParentZoneSyncService
{
    public const DEFAULT_MAX_ROUTES = 1;

    private const WEIGHT_CONTRACT = 5;

    private const WEIGHT_PLAN_TRANSPORT = 4;

    private const WEIGHT_TRANSACTION_DIRECT_ROUTE = 3;

    private const WEIGHT_TRANSACTION_HOSPITAL = 2;

    private const WEIGHT_FACTORY_VISIT = 2;

    /** @var array<int, true> */
    private array $validRouteIds = [];

    /** @var array<int, ?int> */
    private array $hospitalRouteCache = [];

    /**
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   skipped_same: int,
     *   skipped_no_evidence: int,
     *   cars_scanned: int
     * }
     */
    public function buildPlan(
        bool $onlyMissing = false,
        bool $onlyChanged = true,
        ?int $onlyCarId = null,
        bool $includeInactive = false,
        int $maxRoutes = self::DEFAULT_MAX_ROUTES,
    ): array {
        $this->warmRouteCaches();

        $weightsByCar = [];
        $this->collectContractWeights($weightsByCar);
        $this->collectPlanTransportWeights($weightsByCar);
        $this->collectTransactionWeights($weightsByCar);
        $this->collectFactoryVisitWeights($weightsByCar);

        $targetCarIds = $this->targetCarIds($includeInactive, $onlyCarId);
        $currentAssignments = $this->currentAssignmentsByCar($targetCarIds);

        $planned = [];
        $skippedSame = 0;
        $skippedNoEvidence = 0;

        foreach ($targetCarIds as $carId) {
            $carWeights = $weightsByCar[$carId] ?? [];
            $proposed = $this->selectRouteIds($carWeights, max(1, $maxRoutes));

            if ($proposed === []) {
                $skippedNoEvidence++;

                continue;
            }

            $current = $currentAssignments[$carId] ?? [];
            if ($onlyMissing && $current !== []) {
                $proposed = array_values(array_diff($proposed, $current));
                if ($proposed === []) {
                    $skippedSame++;

                    continue;
                }
                $merged = array_values(array_unique(array_merge($current, $proposed)));
                sort($merged);
                $proposed = $merged;
            }

            if ($onlyChanged && $this->sameRouteSets($current, $proposed)) {
                $skippedSame++;

                continue;
            }

            $planned[] = [
                'car_id' => $carId,
                'car_no' => (string) (DB::table('tb_car')->where('id', $carId)->value('car_no') ?? ''),
                'from_routes' => $current,
                'to_routes' => $proposed,
                'evidence' => $this->formatEvidence($carWeights),
            ];
        }

        return [
            'planned' => $planned,
            'skipped_same' => $skippedSame,
            'skipped_no_evidence' => $skippedNoEvidence,
            'cars_scanned' => count($targetCarIds),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     * @return array{cars: int, links: int}
     */
    public function applyPlan(array $planned, bool $onlyMissing = false): array
    {
        if ($planned === [] || ! SchemaCache::hasTable('tb_car_parent_zone')) {
            return ['cars' => 0, 'links' => 0];
        }

        $this->warmRouteCaches();

        $now = now();
        $cars = 0;
        $links = 0;

        DB::transaction(function () use ($planned, $onlyMissing, $now, &$cars, &$links) {
            $targetCarIds = array_map(fn (array $item) => (int) $item['car_id'], $planned);
            if ($targetCarIds !== [] && $this->validRouteIds !== []) {
                DB::table('tb_car_parent_zone')
                    ->whereIn('car_id', $targetCarIds)
                    ->whereNotIn('parent_zone_id', array_keys($this->validRouteIds))
                    ->delete();
            }

            foreach ($planned as $item) {
                $carId = (int) $item['car_id'];
                $routeIds = array_map('intval', $item['to_routes'] ?? []);

                if (! $onlyMissing) {
                    DB::table('tb_car_parent_zone')->where('car_id', $carId)->delete();
                } else {
                    $existing = DB::table('tb_car_parent_zone')
                        ->where('car_id', $carId)
                        ->pluck('parent_zone_id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $routeIds = array_values(array_unique(array_merge($existing, $routeIds)));
                }

                $rows = [];
                foreach ($routeIds as $routeId) {
                    if ($routeId <= 0 || ! isset($this->validRouteIds[$routeId])) {
                        continue;
                    }

                    $rows[] = [
                        'car_id' => $carId,
                        'parent_zone_id' => $routeId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows === []) {
                    continue;
                }

                foreach ($rows as $row) {
                    DB::table('tb_car_parent_zone')->updateOrInsert(
                        ['car_id' => $row['car_id'], 'parent_zone_id' => $row['parent_zone_id']],
                        ['updated_at' => $now, 'created_at' => $now],
                    );
                }

                $cars++;
                $links += count($rows);
            }
        });

        return ['cars' => $cars, 'links' => $links];
    }

    private function warmRouteCaches(): void
    {
        $this->validRouteIds = [];
        $this->hospitalRouteCache = [];

        if (! SchemaCache::hasTable('tb_parent_zone')) {
            return;
        }

        foreach (ParentZone::query()->routes()->active()->pluck('id') as $id) {
            $this->validRouteIds[(int) $id] = true;
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByCar
     */
    private function collectContractWeights(array &$weightsByCar): void
    {
        if (! SchemaCache::hasTable('tb_hospital_contract')) {
            return;
        }

        $hospitalCol = SchemaCache::hasColumn('tb_hospital_contract', 'hospital_id')
            ? 'hospital_id'
            : (SchemaCache::hasColumn('tb_hospital_contract', 'hos_id') ? 'hos_id' : null);

        if ($hospitalCol === null || ! SchemaCache::hasColumn('tb_hospital_contract', 'car_id')) {
            return;
        }

        foreach (DB::table('tb_hospital_contract')
            ->select('id', 'car_id', $hospitalCol.' as hospital_id')
            ->whereNotNull('car_id')
            ->where('car_id', '>', 0)
            ->orderBy('id')
            ->cursor() as $row) {
            $carId = (int) ($row->car_id ?? 0);
            $routeId = $this->routeIdForHospital((int) ($row->hospital_id ?? 0));
            if ($carId <= 0 || $routeId === null) {
                continue;
            }

            $this->addWeight($weightsByCar, $carId, $routeId, self::WEIGHT_CONTRACT);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByCar
     */
    private function collectPlanTransportWeights(array &$weightsByCar): void
    {
        if (! SchemaCache::hasTable('tb_plan_transport')
            || ! SchemaCache::hasColumn('tb_plan_transport', 'car_id')
            || ! SchemaCache::hasColumn('tb_plan_transport', 'hospital_id')) {
            return;
        }

        foreach (DB::table('tb_plan_transport')
            ->select('car_id', 'hospital_id')
            ->where('car_id', '>', 0)
            ->orderBy('id')
            ->cursor() as $row) {
            $carId = (int) ($row->car_id ?? 0);
            $routeId = $this->routeIdForHospital((int) ($row->hospital_id ?? 0));
            if ($carId <= 0 || $routeId === null) {
                continue;
            }

            $this->addWeight($weightsByCar, $carId, $routeId, self::WEIGHT_PLAN_TRANSPORT);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByCar
     */
    private function collectTransactionWeights(array &$weightsByCar): void
    {
        foreach ($this->transactionTables() as $table) {
            if (! SchemaCache::hasTable($table) || ! SchemaCache::hasColumn($table, 'car_id')) {
                continue;
            }

            $hasRouteCol = SchemaCache::hasColumn($table, 'route_parent_zone_id');
            $cols = ['id', 'hospital_id', 'car_id'];
            if ($hasRouteCol) {
                $cols[] = 'route_parent_zone_id';
            }

            foreach (DB::table($table)->select($cols)->where('car_id', '>', 0)->orderBy('id')->cursor() as $row) {
                $carId = (int) ($row->car_id ?? 0);
                if ($carId <= 0) {
                    continue;
                }

                $routeId = $this->routeIdForHospital(
                    (int) ($row->hospital_id ?? 0),
                    $hasRouteCol ? (int) ($row->route_parent_zone_id ?? 0) : null,
                );
                if ($routeId === null) {
                    continue;
                }

                $weight = $hasRouteCol && (int) ($row->route_parent_zone_id ?? 0) > 0
                    ? self::WEIGHT_TRANSACTION_DIRECT_ROUTE
                    : self::WEIGHT_TRANSACTION_HOSPITAL;

                $this->addWeight($weightsByCar, $carId, $routeId, $weight);
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByCar
     */
    private function collectFactoryVisitWeights(array &$weightsByCar): void
    {
        if (! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasColumn('tb_factory_visit', 'car_id')
            || ! SchemaCache::hasColumn('tb_factory_visit', 'route_parent_zone_id')) {
            return;
        }

        foreach (DB::table('tb_factory_visit')
            ->select('car_id', 'route_parent_zone_id')
            ->where('inactive', 0)
            ->where('car_id', '>', 0)
            ->orderBy('id')
            ->cursor() as $row) {
            $carId = (int) ($row->car_id ?? 0);
            $routeId = (int) ($row->route_parent_zone_id ?? 0);
            if ($carId <= 0 || ! isset($this->validRouteIds[$routeId])) {
                continue;
            }

            $this->addWeight($weightsByCar, $carId, $routeId, self::WEIGHT_FACTORY_VISIT);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByCar
     */
    private function addWeight(array &$weightsByCar, int $carId, int $routeId, int $weight): void
    {
        if ($carId <= 0 || $routeId <= 0 || ! isset($this->validRouteIds[$routeId])) {
            return;
        }

        if (! isset($weightsByCar[$carId])) {
            $weightsByCar[$carId] = [];
        }

        $weightsByCar[$carId][$routeId] = ($weightsByCar[$carId][$routeId] ?? 0) + $weight;
    }

    private function routeIdForHospital(int $hospitalId, ?int $transactionRouteId = null): ?int
    {
        if ($transactionRouteId !== null && $transactionRouteId > 0 && isset($this->validRouteIds[$transactionRouteId])) {
            return $transactionRouteId;
        }

        if ($hospitalId <= 0 || ! SchemaCache::hasTable('tb_hospital')) {
            return null;
        }

        if (array_key_exists($hospitalId, $this->hospitalRouteCache)) {
            return $this->hospitalRouteCache[$hospitalId];
        }

        $hospital = DB::table('tb_hospital')
            ->select('parent_zone_id', 'zone_id')
            ->where('id', $hospitalId)
            ->first();

        $routeId = null;
        if ($hospital !== null) {
            $parentZoneId = (int) ($hospital->parent_zone_id ?? 0);
            if ($parentZoneId > 0 && isset($this->validRouteIds[$parentZoneId])) {
                $routeId = $parentZoneId;
            } else {
                $mapped = HospitalLegacyRouteMapper::routeIdForZoneId($hospital->zone_id ?? null);
                if ($mapped !== null && isset($this->validRouteIds[$mapped])) {
                    $routeId = $mapped;
                }
            }
        }

        $this->hospitalRouteCache[$hospitalId] = $routeId;

        return $routeId;
    }

    /**
     * @param  array<int, int>  $routeWeights
     * @return list<int>
     */
    private function selectRouteIds(array $routeWeights, int $maxRoutes): array
    {
        if ($routeWeights === []) {
            return [];
        }

        arsort($routeWeights);

        return array_map('intval', array_slice(array_keys($routeWeights), 0, min($maxRoutes, count($routeWeights))));
    }

    /**
     * @param  array<int, int>  $routeWeights
     * @return list<string>
     */
    private function formatEvidence(array $routeWeights): array
    {
        if ($routeWeights === []) {
            return [];
        }

        arsort($routeWeights);
        $lines = [];
        foreach (array_slice($routeWeights, 0, 5, true) as $routeId => $weight) {
            $lines[] = "route {$routeId} (น้ำหนัก {$weight})";
        }

        return $lines;
    }

    /**
     * @param  list<int>  $carIds
     * @return array<int, list<int>>
     */
    private function currentAssignmentsByCar(array $carIds): array
    {
        if ($carIds === [] || ! SchemaCache::hasTable('tb_car_parent_zone')) {
            return [];
        }

        $map = [];
        foreach (DB::table('tb_car_parent_zone')
            ->whereIn('car_id', $carIds)
            ->orderBy('car_id')
            ->orderBy('parent_zone_id')
            ->get(['car_id', 'parent_zone_id']) as $row) {
            $carId = (int) $row->car_id;
            $map[$carId] ??= [];
            $routeId = (int) $row->parent_zone_id;
            if (isset($this->validRouteIds[$routeId])) {
                $map[$carId][] = $routeId;
            }
        }

        return $map;
    }

    /**
     * @return list<int>
     */
    private function targetCarIds(bool $includeInactive, ?int $onlyCarId): array
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return [];
        }

        $query = DB::table('tb_car')->where('car_no', '!=', Car::SENTINEL_CAR_NO);
        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        if ($onlyCarId !== null) {
            $query->where('id', $onlyCarId);
        }

        return $query->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $current
     * @param  list<int>  $proposed
     */
    private function sameRouteSets(array $current, array $proposed): bool
    {
        sort($current);
        sort($proposed);

        return $current === $proposed;
    }

    /**
     * @return list<string>
     */
    private function transactionTables(): array
    {
        $tables = [];
        foreach (['tb_transaction', 'tb_transection', 'tb_transaction_archive'] as $table) {
            if (SchemaCache::hasTable($table)) {
                $tables[] = $table;
            }
        }

        return $tables;
    }
}
