<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Factory;
use App\Models\FactoryVisit;
use App\Models\ParentZone;
use App\Models\User;
use App\Support\GeoDistance;
use Illuminate\Support\Facades\DB;

/**
 * โรงกำจัดที่พนักงานภาคสนามควรเช็คอินเริ่มงาน — จากรายการวันนี้ / สายงาน / รอบรับรถ
 */
class MobileStartWorkFactoryService
{
    public const SOURCE_TRANSACTION = 'transaction';

    public const SOURCE_FACTORY_VISIT = 'factory_visit';

    public const SOURCE_WORK_ROUTE = 'work_route';

    public const SOURCE_USER_ASSIGNMENT = 'user_assignment';

    public const SOURCE_ORGANIZATION = 'organization';

    public const SOURCE_ALL_CONFIGURED = 'all_configured';

    public const SOURCE_NONE = 'none';

    /**
     * @return array{
     *   source: string,
     *   source_label: string,
     *   primary_factory_id: ?int,
     *   checkin_radius_km: float,
     *   factories: list<array{
     *     id: int,
     *     fac_name: string,
     *     latitude: ?string,
     *     longitude: ?string,
     *     has_coordinates: bool
     *   }>
     * }
     */
    public function optionsForUser(User $user, ?string $date = null, bool $forProfile = false): array
    {
        $date = $date ?? now()->format('Y-m-d');
        $config = app(MobileRemoteConfigService::class);
        $radiusKm = $config->factoryCheckinRadiusKm();

        if (! $forProfile && $config->shouldShowAllStartWorkFactoriesForUser($user)) {
            $allIds = $this->allActiveFactoryIds();

            return $this->buildPayload(
                self::SOURCE_ALL_CONFIGURED,
                $allIds,
                $this->resolvePrimaryFactoryId($user, $allIds),
                $radiusKm,
            );
        }

        if (! $forProfile && $user->bypassesMobileEmployeeScope()) {
            $allIds = $this->allActiveFactoryIds();

            return $this->buildPayload(
                self::SOURCE_ORGANIZATION,
                $allIds,
                $this->resolvePrimaryFactoryId($user, $allIds),
                $radiusKm,
            );
        }

        $candidates = [
            [self::SOURCE_TRANSACTION, $this->factoryIdsFromTodayTransactions($user, $date)],
            [self::SOURCE_FACTORY_VISIT, $this->factoryIdsFromTodayVisits($user, $date)],
            [self::SOURCE_USER_ASSIGNMENT, $this->factoryIdsFromUserAssignment($user)],
            [self::SOURCE_WORK_ROUTE, $this->factoryIdsFromWorkRoutes($user)],
        ];

        foreach ($candidates as [$source, $factoryIds]) {
            if ($factoryIds === []) {
                continue;
            }

            $payload = $this->buildPayload(
                $source,
                $factoryIds,
                $this->resolvePrimaryFactoryId($user, $factoryIds),
                $radiusKm,
            );

            if ($payload['factories'] !== []) {
                return $this->mergeUserAssignedFactories($user, $payload, $radiusKm);
            }
        }

        return $this->buildPayload(self::SOURCE_NONE, [], null, $radiusKm);
    }

    /**
     * รวมโรงที่มอบหมายในข้อมูลพนักงานเข้ารายการเลือก (ถ้ายังไม่มี)
     *
     * @param  array{
     *   source: string,
     *   source_label: string,
     *   primary_factory_id: ?int,
     *   checkin_radius_km: float,
     *   factories: list<array<string, mixed>>
     * }  $payload
     * @return array{
     *   source: string,
     *   source_label: string,
     *   primary_factory_id: ?int,
     *   checkin_radius_km: float,
     *   factories: list<array<string, mixed>>
     * }
     */
    private function mergeUserAssignedFactories(User $user, array $payload, float $radiusKm): array
    {
        $assignedIds = $this->factoryIdsFromUserAssignment($user);
        if ($assignedIds === []) {
            return $payload;
        }

        $existingIds = array_map(
            fn (array $row) => (int) $row['id'],
            $payload['factories'],
        );
        $mergedIds = array_values(array_unique(array_merge($existingIds, $assignedIds)));

        if (count($mergedIds) === count($existingIds)) {
            return $payload;
        }

        return $this->buildPayload(
            $payload['source'],
            $mergedIds,
            $this->resolvePrimaryFactoryId($user, $mergedIds),
            $radiusKm,
        );
    }

    /**
     * @return list<int>
     */
    public function allowedFactoryIdsForUser(User $user, ?string $date = null): array
    {
        return array_map(
            fn (array $row) => (int) $row['id'],
            $this->optionsForUser($user, $date)['factories'],
        );
    }

    public function factoryAllowedForUser(User $user, int $factoryId, ?string $date = null): bool
    {
        if ($factoryId < 1) {
            return false;
        }

        if ($user->bypassesMobileEmployeeScope()) {
            return Factory::query()->where('inactive', 0)->where('id', $factoryId)->exists();
        }

        if (app(MobileRemoteConfigService::class)->shouldShowAllStartWorkFactoriesForUser($user)) {
            return Factory::query()->where('inactive', 0)->where('id', $factoryId)->exists();
        }

        return in_array($factoryId, $this->allowedFactoryIdsForUser($user, $date), true);
    }

    /**
     * @param  list<int>  $factoryIds
     * @return array{
     *   source: string,
     *   source_label: string,
     *   primary_factory_id: ?int,
     *   checkin_radius_km: float,
     *   factories: list<array{
     *     id: int,
     *     fac_name: string,
     *     latitude: ?string,
     *     longitude: ?string,
     *     has_coordinates: bool
     *   }>
     * }
     */
    private function buildPayload(
        string $source,
        array $factoryIds,
        ?int $primaryFactoryId,
        float $radiusKm,
    ): array {
        $factories = $this->factoryRows($factoryIds);

        return [
            'source' => $source,
            'source_label' => $this->sourceLabel($source),
            'primary_factory_id' => $primaryFactoryId,
            'checkin_radius_km' => $radiusKm,
            'factories' => $factories,
        ];
    }

    /**
     * @param  list<int>  $factoryIds
     * @return list<array{id: int, fac_name: string, latitude: ?string, longitude: ?string, has_coordinates: bool}>
     */
    private function factoryRows(array $factoryIds): array
    {
        if ($factoryIds === []) {
            return [];
        }

        $rows = Factory::query()
            ->where('inactive', 0)
            ->whereIn('id', $factoryIds)
            ->orderByRaw('COALESCE(NULLIF(full_name, \'\'), NULLIF(shot_name, \'\'), id)')
            ->get(['id', 'full_name', 'shot_name', 'latitude', 'longitude']);

        return $rows->map(function (Factory $factory) {
            $lat = GeoDistance::parseCoordinate($factory->latitude);
            $lng = GeoDistance::parseCoordinate($factory->longitude);
            $name = trim((string) ($factory->full_name ?: $factory->shot_name));

            return [
                'id' => (int) $factory->id,
                'fac_name' => $name !== '' ? $name : (string) $factory->id,
                'latitude' => $lat !== null ? (string) $lat : null,
                'longitude' => $lng !== null ? (string) $lng : null,
                'has_coordinates' => $lat !== null && $lng !== null && ! ($lat == 0.0 && $lng == 0.0),
            ];
        })->values()->all();
    }

    /**
     * @return list<int>
     */
    private function allActiveFactoryIds(): array
    {
        return Factory::query()
            ->where('inactive', 0)
            ->orderByRaw('COALESCE(NULLIF(full_name, \'\'), NULLIF(shot_name, \'\'), id)')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function factoryIdsFromTodayTransactions(User $user, string $date): array
    {
        if (! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        $userId = (int) $user->id;
        $query = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->where('factory_id', '>', 0)
            ->where(function ($q) use ($userId) {
                $hasDriver = SchemaCache::hasColumn('tb_transaction', 'driver_id');
                if ($hasDriver) {
                    $q->where('driver_id', $userId);
                }
                for ($seq = 1; $seq <= 5; $seq++) {
                    $col = 'worker_id'.$seq;
                    if (SchemaCache::hasColumn('tb_transaction', $col)) {
                        $q->orWhere($col, $userId);
                    }
                }
                if (SchemaCache::hasTable('tb_transaction_worker')) {
                    $q->orWhereIn('id', function ($sub) use ($userId) {
                        $sub->select('transaction_id')
                            ->from('tb_transaction_worker')
                            ->where('inactive', 0)
                            ->where('user_id', $userId);
                    });
                } elseif (! $hasDriver) {
                    $q->whereRaw('0 = 1');
                }
            });

        return $query->pluck('factory_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function factoryIdsFromTodayVisits(User $user, string $date): array
    {
        if (! SchemaCache::hasTable('tb_factory_visit')) {
            return [];
        }

        return FactoryVisit::query()
            ->where('inactive', 0)
            ->whereDate('visit_date', $date)
            ->where('factory_id', '>', 0)
            ->where('driver_id', (int) $user->id)
            ->pluck('factory_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function factoryIdsFromUserAssignment(User $user): array
    {
        $user->loadMissing('assignedFactories');

        return $user->assignedFactories
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function factoryIdsFromWorkRoutes(User $user): array
    {
        $user->loadMissing('workRoutes');
        $routes = $user->workRoutes;
        if ($routes->isEmpty()) {
            return [];
        }

        $routeIds = $routes->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $fromRoutes = $this->factoryIdsLinkedToZoneIds($routeIds);
        if ($fromRoutes !== []) {
            return $fromRoutes;
        }

        $regionIds = $routes
            ->filter(fn (ParentZone $route) => ! $route->isAllRegionsRoute())
            ->map(fn (ParentZone $route) => (int) ($route->parent_id ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($regionIds === []) {
            return [];
        }

        return $this->factoryIdsForRegions($regionIds);
    }

    /**
     * @param  list<int>  $zoneIds  รหัสสายงานหรือภูมิภาค (parent_zone)
     * @return list<int>
     */
    private function factoryIdsLinkedToZoneIds(array $zoneIds): array
    {
        if ($zoneIds === []) {
            return [];
        }

        $fromParentZone = Factory::query()
            ->where('inactive', 0)
            ->whereIn('parent_zone_id', $zoneIds)
            ->pluck('id');

        $fromPivot = collect();
        if (SchemaCache::hasTable('tb_factory_parent_zone')) {
            $fromPivot = DB::table('tb_factory_parent_zone')
                ->whereIn('parent_zone_id', $zoneIds)
                ->pluck('factory_id');
        }

        return $fromParentZone
            ->merge($fromPivot)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * โรงกำจัดในภูมิภาคของสายงาน — สอดคล้อง TransactionFactorySelectionService
     *
     * @param  list<int>  $regionIds
     * @return list<int>
     */
    private function factoryIdsForRegions(array $regionIds): array
    {
        $ids = collect($this->factoryIdsLinkedToZoneIds($regionIds));

        $activeFactories = Factory::query()
            ->where('inactive', 0)
            ->with(['parentZone', 'regions'])
            ->get(['id', 'full_name', 'shot_name', 'parent_zone_id']);

        foreach ($activeFactories as $factory) {
            foreach ($regionIds as $regionId) {
                if ($factory->servesRegion($regionId)
                    || (int) ($factory->parent_zone_id ?? 0) === $regionId
                    || $factory->resolvedRegionId() === $regionId) {
                    $ids->push((int) $factory->id);
                    break;
                }
            }
        }

        return $ids
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * โรงกำจัดเริ่มต้น — ให้ความสำคัญกับโรงที่มอบหมายในข้อมูลพนักงานก่อน
     *
     * @param  list<int>  $factoryIds
     */
    private function resolvePrimaryFactoryId(User $user, array $factoryIds): ?int
    {
        if ($factoryIds === []) {
            return null;
        }

        $assigned = array_values(array_intersect(
            $this->factoryIdsFromUserAssignment($user),
            $factoryIds
        ));
        if ($assigned !== []) {
            return $assigned[0];
        }

        return $factoryIds[0];
    }

    /**
     * @deprecated use resolvePrimaryFactoryId
     * @param  list<int>  $factoryIds
     */
    private function pickPrimaryId(array $factoryIds): ?int
    {
        if ($factoryIds === []) {
            return null;
        }

        return $factoryIds[0];
    }

    public function sourceLabel(string $source): string
    {
        return match ($source) {
            self::SOURCE_TRANSACTION => 'รายการเก็บขนวันนี้',
            self::SOURCE_FACTORY_VISIT => 'รอบรับรถที่โรงกำจัดวันนี้',
            self::SOURCE_USER_ASSIGNMENT => 'กำหนดในข้อมูลพนักงาน',
            self::SOURCE_WORK_ROUTE => 'สายงาน/ภูมิภาคที่ดูแล',
            self::SOURCE_ORGANIZATION => 'ทุกโรงกำจัด (ผู้ดูแลระบบ)',
            self::SOURCE_ALL_CONFIGURED => 'ทุกโรงกำจัด (ตามการตั้งค่า)',
            default => 'ไม่ระบุ',
        };
    }

    /**
     * Legacy list shape for allfacAndCheckin (id, fac_name, dt_group).
     *
     * @return list<object{id: int, fac_name: string, dt_group: string}>
     */
    public function legacyFactoryListForUser(User $user): array
    {
        $options = $this->optionsForUser($user);

        return collect($options['factories'])
            ->map(fn (array $row) => (object) [
                'id' => $row['id'],
                'fac_name' => $row['fac_name'],
                'dt_group' => 'fac',
            ])
            ->values()
            ->all();
    }
}
