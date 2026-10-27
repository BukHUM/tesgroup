<?php

namespace App\Services;

use App\Models\ParentZone;
use App\Support\HospitalLegacyRouteMapper;
use App\Support\LegacyUserIdMapper;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

class LegacyUserParentZoneSyncService
{
    /** @var list<string> */
    public const TARGET_DEPARTMENTS = ['501', '101', '201', '601'];

    /** @var list<string> */
    private const FIELD_DEPARTMENTS = ['501', '101'];

    /** @var list<string> */
    private const OFFICE_DEPARTMENTS = ['201', '601'];

    private const MAX_OFFICE_ROUTES = 5;

    private const WEIGHT_CONTRACT = 5;

    private const WEIGHT_TRANSACTION_DIRECT_ROUTE = 3;

    private const WEIGHT_TRANSACTION_HOSPITAL = 2;

    private const WEIGHT_FACTORY_VISIT = 2;

    /** @var array<int, true> */
    private array $validRouteIds = [];

    /** @var array<int, ?int> */
    private array $hospitalRouteCache = [];

    public function __construct(
        private readonly LegacyUserIdMapper $userIdMapper = new LegacyUserIdMapper,
        private readonly LegacyUserLevelSyncService $levelSync = new LegacyUserLevelSyncService,
    ) {}

    /**
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   skipped_same: int,
     *   skipped_no_evidence: int,
     *   skipped_not_target: int,
     *   users_scanned: int,
     *   mapper_stats: array{mapped_legacy_ids: int, db_users: int}
     * }
     */
    public function buildPlan(
        bool $onlyMissing = false,
        bool $onlyChanged = true,
        ?int $onlyUserId = null,
        bool $includeInactive = false,
        ?string $csvPath = null,
    ): array {
        $this->warmRouteCaches();
        $this->userIdMapper->warm($csvPath ?? $this->levelSync->findLatestUserCsv(base_path('data-log')));

        $weightsByUser = [];
        $this->collectContractWeights($weightsByUser);
        $this->collectTransactionWeights($weightsByUser);
        $this->collectFactoryVisitWeights($weightsByUser);

        $targetUserIds = $this->targetUserIds($includeInactive, $onlyUserId);
        $currentAssignments = $this->currentAssignmentsByUser($targetUserIds);

        $planned = [];
        $skippedSame = 0;
        $skippedNoEvidence = 0;

        foreach ($targetUserIds as $userId) {
            $userWeights = $weightsByUser[$userId] ?? [];
            $deptIds = $this->departmentIdsForUser($userId);
            $proposed = $this->selectRouteIds($userWeights, $deptIds);

            if ($proposed === []) {
                $skippedNoEvidence++;

                continue;
            }

            $current = $currentAssignments[$userId] ?? [];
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
                'user_id' => $userId,
                'uname' => (string) (DB::table('tb_user')->where('id', $userId)->value('uname') ?? ''),
                'full_name' => (string) (DB::table('tb_user')->where('id', $userId)->value('full_name') ?? ''),
                'departments' => $deptIds,
                'from_routes' => $current,
                'to_routes' => $proposed,
                'evidence' => $this->formatEvidence($userWeights),
            ];
        }

        return [
            'planned' => $planned,
            'skipped_same' => $skippedSame,
            'skipped_no_evidence' => $skippedNoEvidence,
            'skipped_not_target' => 0,
            'users_scanned' => count($targetUserIds),
            'mapper_stats' => $this->userIdMapper->stats(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     * @return array{users: int, links: int}
     */
    public function applyPlan(array $planned, bool $onlyMissing = false): array
    {
        if ($planned === [] || ! SchemaCache::hasTable('tb_user_parent_zone')) {
            return ['users' => 0, 'links' => 0];
        }

        $this->warmRouteCaches();

        $now = now();
        $users = 0;
        $links = 0;

        DB::transaction(function () use ($planned, $onlyMissing, $now, &$users, &$links) {
            $targetUserIds = array_map(fn (array $item) => (int) $item['user_id'], $planned);
            if ($targetUserIds !== [] && $this->validRouteIds !== []) {
                DB::table('tb_user_parent_zone')
                    ->whereIn('user_id', $targetUserIds)
                    ->whereNotIn('parent_zone_id', array_keys($this->validRouteIds))
                    ->delete();
            }

            foreach ($planned as $item) {
                $userId = (int) $item['user_id'];
                $routeIds = array_map('intval', $item['to_routes'] ?? []);

                if (! $onlyMissing) {
                    DB::table('tb_user_parent_zone')->where('user_id', $userId)->delete();
                } else {
                    $existing = DB::table('tb_user_parent_zone')
                        ->where('user_id', $userId)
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
                        'user_id' => $userId,
                        'parent_zone_id' => $routeId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows === []) {
                    continue;
                }

                foreach ($rows as $row) {
                    DB::table('tb_user_parent_zone')->updateOrInsert(
                        ['user_id' => $row['user_id'], 'parent_zone_id' => $row['parent_zone_id']],
                        ['updated_at' => $now, 'created_at' => $now],
                    );
                }

                $users++;
                $links += count($rows);
            }
        });

        return ['users' => $users, 'links' => $links];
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
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function collectContractWeights(array &$weightsByUser): void
    {
        if (! SchemaCache::hasTable('tb_hospital_contract')) {
            return;
        }

        $driverCol = SchemaCache::hasColumn('tb_hospital_contract', 'driver_id');
        $contractSelect = $driverCol ? ['id', 'hospital_id', 'driver_id'] : ['id', 'hospital_id'];

        foreach (DB::table('tb_hospital_contract')->select($contractSelect)->orderBy('id')->cursor() as $row) {
            $routeId = $this->routeIdForHospital((int) ($row->hospital_id ?? 0));
            if ($routeId === null) {
                continue;
            }

            if ($driverCol) {
                $driverId = (int) ($row->driver_id ?? 0);
                if ($driverId > 0) {
                    $this->addWeight($weightsByUser, $driverId, $routeId, self::WEIGHT_CONTRACT);
                }
            }
        }

        if (! SchemaCache::hasTable('tb_hospital_contract_worker')) {
            return;
        }

        foreach (DB::table('tb_hospital_contract_worker as w')
            ->join('tb_hospital_contract as c', 'c.id', '=', 'w.contract_id')
            ->select('w.user_id', 'c.hospital_id')
            ->orderBy('w.id')
            ->cursor() as $row) {
            $userId = (int) ($row->user_id ?? 0);
            $routeId = $this->routeIdForHospital((int) ($row->hospital_id ?? 0));
            if ($userId <= 0 || $routeId === null) {
                continue;
            }

            $this->addWeight($weightsByUser, $userId, $routeId, self::WEIGHT_CONTRACT);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function collectTransactionWeights(array &$weightsByUser): void
    {
        if (SchemaCache::hasTable('tb_transaction_worker')) {
            $this->collectTransactionWeightsFromJunction($weightsByUser);
        }

        foreach ($this->transactionTables() as $table) {
            $this->collectTransactionWeightsFromWideColumns($weightsByUser, $table);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function collectTransactionWeightsFromJunction(array &$weightsByUser): void
    {
        foreach ($this->transactionTables() as $table) {
            if (! SchemaCache::hasTable($table)) {
                continue;
            }

            $hasRouteCol = SchemaCache::hasColumn($table, 'route_parent_zone_id');
            $select = ['t.id', 't.hospital_id'];
            if ($hasRouteCol) {
                $select[] = 't.route_parent_zone_id';
            }

            $query = DB::table('tb_transaction_worker as tw')
                ->join("{$table} as t", 't.id', '=', 'tw.transaction_id')
                ->where('tw.inactive', 0)
                ->select(array_merge($select, ['tw.user_id']))
                ->orderBy('tw.id');

            foreach ($query->cursor() as $row) {
                $userId = (int) ($row->user_id ?? 0);
                if ($userId <= 0) {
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

                $this->addWeight($weightsByUser, $userId, $routeId, $weight);
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function collectTransactionWeightsFromWideColumns(array &$weightsByUser, string $table): void
    {
        if (! SchemaCache::hasTable($table)) {
            return;
        }

        $hasRouteCol = SchemaCache::hasColumn($table, 'route_parent_zone_id');
        $cols = ['id', 'hospital_id', 'driver_id'];
        foreach (range(1, 5) as $n) {
            $col = 'worker_id'.$n;
            if (SchemaCache::hasColumn($table, $col)) {
                $cols[] = $col;
            }
        }
        if ($hasRouteCol) {
            $cols[] = 'route_parent_zone_id';
        }

        foreach (DB::table($table)->select($cols)->orderBy('id')->cursor() as $row) {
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

            $driverId = (int) ($row->driver_id ?? 0);
            if ($driverId > 0) {
                $this->addWeight($weightsByUser, $driverId, $routeId, $weight);
            }

            foreach (range(1, 5) as $n) {
                $col = 'worker_id'.$n;
                if (! property_exists($row, $col)) {
                    continue;
                }
                $workerId = (int) ($row->{$col} ?? 0);
                if ($workerId > 0) {
                    $this->addWeight($weightsByUser, $workerId, $routeId, $weight);
                }
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function collectFactoryVisitWeights(array &$weightsByUser): void
    {
        if (! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasColumn('tb_factory_visit', 'driver_id')
            || ! SchemaCache::hasColumn('tb_factory_visit', 'route_parent_zone_id')) {
            return;
        }

        foreach (DB::table('tb_factory_visit')
            ->select('driver_id', 'route_parent_zone_id')
            ->where('inactive', 0)
            ->orderBy('id')
            ->cursor() as $row) {
            $userId = (int) ($row->driver_id ?? 0);
            $routeId = (int) ($row->route_parent_zone_id ?? 0);
            if ($userId <= 0 || ! isset($this->validRouteIds[$routeId])) {
                continue;
            }

            $this->addWeight($weightsByUser, $userId, $routeId, self::WEIGHT_FACTORY_VISIT);
        }
    }

    /**
     * @param  array<int, array<int, int>>  $weightsByUser
     */
    private function addWeight(array &$weightsByUser, int $rawUserId, int $routeId, int $weight): void
    {
        $userId = $this->userIdMapper->resolve($rawUserId);
        if ($userId === null || $userId <= 0 || $routeId <= 0 || ! isset($this->validRouteIds[$routeId])) {
            return;
        }

        if (! isset($weightsByUser[$userId])) {
            $weightsByUser[$userId] = [];
        }

        $weightsByUser[$userId][$routeId] = ($weightsByUser[$userId][$routeId] ?? 0) + $weight;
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
     * @param  list<string>  $deptIds
     * @return list<int>
     */
    private function selectRouteIds(array $routeWeights, array $deptIds): array
    {
        if ($routeWeights === []) {
            return [];
        }

        arsort($routeWeights);
        $sorted = array_keys($routeWeights);

        $isOffice = array_intersect($deptIds, self::OFFICE_DEPARTMENTS) !== [];
        if ($isOffice) {
            return array_map('intval', array_slice($sorted, 0, min(self::MAX_OFFICE_ROUTES, count($sorted))));
        }

        return [(int) $sorted[0]];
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
     * @param  list<int>  $userIds
     * @return array<int, list<int>>
     */
    private function currentAssignmentsByUser(array $userIds): array
    {
        if ($userIds === [] || ! SchemaCache::hasTable('tb_user_parent_zone')) {
            return [];
        }

        $map = [];
        foreach (DB::table('tb_user_parent_zone')
            ->whereIn('user_id', $userIds)
            ->orderBy('user_id')
            ->orderBy('parent_zone_id')
            ->get(['user_id', 'parent_zone_id']) as $row) {
            $userId = (int) $row->user_id;
            $map[$userId] ??= [];
            $routeId = (int) $row->parent_zone_id;
            if (isset($this->validRouteIds[$routeId])) {
                $map[$userId][] = $routeId;
            }
        }

        return $map;
    }

    /**
     * @return list<int>
     */
    private function targetUserIds(bool $includeInactive, ?int $onlyUserId): array
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return [];
        }

        $query = DB::table('tb_user as u');
        if (! $includeInactive) {
            $query->where('u.inactive', 0);
        }

        if ($onlyUserId !== null) {
            $query->where('u.id', $onlyUserId);
        } else {
            $query->where(function ($q) {
                $q->whereIn('u.user_level', self::TARGET_DEPARTMENTS);
                if (SchemaCache::hasTable('tb_user_department')) {
                    $q->orWhereIn('u.id', function ($sub) {
                        $sub->select('user_id')
                            ->from('tb_user_department')
                            ->whereIn('dep_id', self::TARGET_DEPARTMENTS);
                    });
                }
            });
        }

        return $query->pluck('u.id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function departmentIdsForUser(int $userId): array
    {
        $ids = [];

        if (SchemaCache::hasTable('tb_user_department')) {
            $ids = DB::table('tb_user_department')
                ->where('user_id', $userId)
                ->whereIn('dep_id', self::TARGET_DEPARTMENTS)
                ->pluck('dep_id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        $level = trim((string) (DB::table('tb_user')->where('id', $userId)->value('user_level') ?? ''));
        if ($level !== '' && in_array($level, self::TARGET_DEPARTMENTS, true)) {
            $ids[] = $level;
        }

        return array_values(array_unique($ids));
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
        $tables = ['tb_transaction'];
        if (SchemaCache::hasTable('tb_transaction_archive')) {
            $tables[] = 'tb_transaction_archive';
        }

        return $tables;
    }
}
