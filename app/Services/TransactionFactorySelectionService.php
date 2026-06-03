<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use Illuminate\Support\Collection;

class TransactionFactorySelectionService
{
    /**
     * ลำดับ: สัญญาโรงพยาบาล → สายงาน → ภูมิภาคโรงพยาบาล → ทั้งหมด
     *
     * @param  list<int>  $hospitalFactoryIds
     * @param  Collection<int, Factory>|null  $activeFactories
     * @return list<int>|null null = อนุญาตทุกโรงกำจัดที่ active
     */
    public function allowedFactoryIds(
        ParentZone $route,
        Hospital $hospital,
        array $hospitalFactoryIds,
        ?Collection $activeFactories = null,
    ): ?array {
        $activeFactories ??= Factory::query()->active()->with(['parentZone', 'regions'])->get();

        $contractIds = collect($hospitalFactoryIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($contractIds->isNotEmpty()) {
            return $this->existingIds($contractIds->all(), $activeFactories);
        }

        $routeId = (int) $route->id;
        $routeFactoryIds = $activeFactories
            ->filter(fn (Factory $factory) => (int) ($factory->parent_zone_id ?? 0) === $routeId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($routeFactoryIds !== []) {
            return $routeFactoryIds;
        }

        $regionId = $this->resolveHospitalRegionId($hospital, $route);
        if ($regionId !== null) {
            $regionalIds = $activeFactories
                ->filter(function (Factory $factory) use ($regionId): bool {
                    return $factory->servesRegion($regionId)
                        || (int) ($factory->parent_zone_id ?? 0) === $regionId
                        || $factory->resolvedRegionId() === $regionId;
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if ($regionalIds !== []) {
                return $regionalIds;
            }
        }

        return null;
    }

    public function factoryIsAllowed(
        ParentZone $route,
        Hospital $hospital,
        array $hospitalFactoryIds,
        int $factoryId,
        ?Collection $activeFactories = null,
    ): bool {
        if ($factoryId < 1) {
            return false;
        }

        $allowed = $this->allowedFactoryIds($route, $hospital, $hospitalFactoryIds, $activeFactories);

        return $allowed === null || in_array($factoryId, $allowed, true);
    }

    private function resolveHospitalRegionId(Hospital $hospital, ParentZone $route): ?int
    {
        $regionId = $hospital->resolvedRegionId();
        if ($regionId !== null && $regionId > 0) {
            return $regionId;
        }

        if ($route->isAllRegionsRoute()) {
            return null;
        }

        $fromRoute = (int) ($route->parent_id ?? 0);

        return $fromRoute > 0 ? $fromRoute : null;
    }

    /**
     * @param  list<int>  $ids
     * @param  Collection<int, Factory>  $activeFactories
     * @return list<int>
     */
    private function existingIds(array $ids, Collection $activeFactories): array
    {
        $existing = $activeFactories->pluck('id')->map(fn ($id) => (int) $id);

        return collect($ids)
            ->filter(fn (int $id) => $existing->contains($id))
            ->values()
            ->all();
    }
}
