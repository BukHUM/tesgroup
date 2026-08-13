<?php

namespace App\Support;

use App\Models\ParentZone;
use Illuminate\Support\Collection;

class ParentZoneRouteLookup
{
    /** @var Collection<int, ParentZone>|null */
    private static ?Collection $activeRoutes = null;

    /**
     * @return Collection<int, ParentZone>
     */
    public static function activeRoutes(): Collection
    {
        if (self::$activeRoutes === null) {
            self::$activeRoutes = ParentZone::query()
                ->active()
                ->routes()
                ->with([
                    'parentZone:id,parent_zone_name,parent_zone_code',
                    'thailandProvinces:id,name_th',
                ])
                ->orderBy('parent_id')
                ->orderBy('parent_zone_code')
                ->orderBy('parent_zone_name')
                ->get();
        }

        return self::$activeRoutes;
    }

    /**
     * สำหรับ filter dropdown หน้า equipment index (inverters, scales, ฯลฯ)
     *
     * @return Collection<int, array{id: int, label: string, region_name: string, parent_id: int|null}>
     */
    public static function routesForEquipmentIndexSelect(): Collection
    {
        return self::activeRoutes()->map(fn (ParentZone $zone) => [
            'id' => $zone->id,
            'label' => $zone->routeHospitalDisplayLabel(),
            'region_name' => $zone->routeRegionLabel(),
            'parent_id' => $zone->parent_id,
            'code' => $zone->parent_zone_code,
        ]);
    }

    /**
     * @return Collection<int, ParentZone>
     */
    public static function routeRegionsById(): Collection
    {
        return self::activeRoutes()
            ->pluck('parentZone')
            ->filter()
            ->unique('id')
            ->keyBy('id');
    }

    /**
     * ผูกภูมิภาค + จังหวัดจาก activeRoutes ที่โหลดแล้ว — ลด N+1 บนหน้า index อุปกรณ์
     *
     * @param  iterable<mixed>  $items
     */
    public static function hydrateRouteRegionOnHospitalParentZones(iterable $items, string $hospitalRelation = 'hospital'): void
    {
        $routes = self::activeRoutes()->keyBy(fn (ParentZone $zone) => (int) $zone->id);
        if ($routes->isEmpty()) {
            return;
        }

        foreach ($items as $item) {
            $hospitalRoute = $item->{$hospitalRelation}?->parentZone ?? null;
            if ($hospitalRoute instanceof ParentZone) {
                self::copyCachedRouteRelations($hospitalRoute, $routes);
            }

            if (! $item->relationLoaded('parentZones')) {
                continue;
            }

            foreach ($item->parentZones as $zone) {
                if ($zone instanceof ParentZone) {
                    self::copyCachedRouteRelations($zone, $routes);
                }
            }
        }
    }

    /**
     * @param  Collection<int, ParentZone>  $routes
     */
    private static function copyCachedRouteRelations(ParentZone $zone, Collection $routes): void
    {
        $cached = $routes->get((int) $zone->id);
        if (! $cached instanceof ParentZone) {
            return;
        }

        if ($cached->relationLoaded('thailandProvinces') && ! $zone->relationLoaded('thailandProvinces')) {
            $zone->setRelation('thailandProvinces', $cached->thailandProvinces);
        }

        if ($cached->relationLoaded('parentZone') && ! $zone->relationLoaded('parentZone')) {
            $region = $cached->parentZone;
            if ($region instanceof ParentZone) {
                $zone->setRelation('parentZone', $region);
            }
        }
    }

    public static function resetCachedRoutesForTesting(): void
    {
        self::$activeRoutes = null;
    }

    /**
     * รายการสายงานสำหรับ searchable dropdown (รูปแบบเดียวกับหน้าเพิ่มรายการขนส่ง)
     *
     * @return Collection<int, array{id: int, label: string, region_name: string, parent_id: int|null}>
     */
    public static function assignableRoutesForDropdown(): Collection
    {
        return ParentZone::query()
            ->active()
            ->routes()
            ->with(['parentZone:id,parent_zone_name', 'hospitalTypes:id'])
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name', 'asc')
            ->get()
            ->map(function (ParentZone $zone) {
                return [
                    'id' => $zone->id,
                    'label' => $zone->display_label,
                    'region_name' => $zone->routeRegionLabel(),
                    'parent_id' => $zone->parent_id,
                    'applies_all_regions' => $zone->isAllRegionsRoute(),
                    'hospital_type_ids' => $zone->isAllRegionsRoute()
                        ? $zone->hospitalTypes->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                        : [],
                ];
            });
    }
}
