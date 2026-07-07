<?php

namespace App\Support;

use App\Models\ParentZone;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Batch-loads parent zones for transaction show to avoid duplicate queries
 * when hospital route and transaction route share the same zone/region.
 */
class TransactionShowParentZoneHydrator
{
    public static function hydrate(Transaction $model): void
    {
        $routeZoneId = (int) ($model->route_parent_zone_id ?? 0);
        $hospitalZoneId = (int) ($model->hospital?->parent_zone_id ?? 0);

        $zoneIds = collect([$routeZoneId, $hospitalZoneId])
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($zoneIds === []) {
            return;
        }

        /** @var Collection<int, ParentZone> $routeZones */
        $routeZones = ParentZone::query()
            ->select('id', 'parent_id', 'parent_zone_code', 'parent_zone_name', 'applies_all_regions')
            ->whereIn('id', $zoneIds)
            ->get()
            ->keyBy('id');

        $regionIds = $routeZones
            ->pluck('parent_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $regions = $regionIds === []
            ? collect()
            : ParentZone::query()
                ->select('id', 'parent_zone_name', 'parent_zone_code')
                ->whereIn('id', $regionIds)
                ->get()
                ->keyBy('id');

        foreach ($routeZones as $zone) {
            $parentId = (int) ($zone->parent_id ?? 0);
            if ($parentId > 0 && $regions->has($parentId)) {
                $zone->setRelation('parentZone', $regions->get($parentId));
            }
        }

        if ($routeZoneId > 0 && $routeZones->has($routeZoneId)) {
            $model->setRelation('routeParentZone', $routeZones->get($routeZoneId));
        }

        if ($model->hospital !== null && $hospitalZoneId > 0 && $routeZones->has($hospitalZoneId)) {
            $model->hospital->setRelation('parentZone', $routeZones->get($hospitalZoneId));
        }
    }
}
