<?php

namespace App\Support;

use App\Models\ParentZone;
use Illuminate\Support\Collection;

class ParentZoneRouteLookup
{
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
