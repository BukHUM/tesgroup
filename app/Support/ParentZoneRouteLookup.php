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
     * ผูกภูมิภาคที่โหลดจาก activeRoutes แล้ว — ลด duplicate query บนหน้า index ที่โหลด dropdown สายงานด้วย
     *
     * @param  iterable<mixed>  $items
     */
    public static function hydrateRouteRegionOnHospitalParentZones(iterable $items, string $hospitalRelation = 'hospital'): void
    {
        $regions = self::routeRegionsById();
        if ($regions->isEmpty()) {
            return;
        }

        foreach ($items as $item) {
            $route = $item->{$hospitalRelation}?->parentZone;
            if (! $route instanceof ParentZone || $route->relationLoaded('parentZone')) {
                continue;
            }

            $regionId = (int) $route->parent_id;
            if ($regionId > 0 && $regions->has($regionId)) {
                $route->setRelation('parentZone', $regions->get($regionId));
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
