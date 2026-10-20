<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Car;
use App\Models\Factory;
use App\Models\ParentZone;
use App\Models\User;

/**
 * สายงานที่ผูกกับโรงกำจัดปลายทาง — ใช้กรองคนขับและรถให้อยู่ภูมิภาคเดียวกับปลายทาง
 * เช่น เลือกโรงกำจัดอุดรธานี จะเลือกได้เฉพาะทีมและรถที่ผูกสายงานในภาคของอุดรฯ เท่านั้น
 */
final class FactoryRouteScope
{
    /**
     * รหัสสายงาน (รวมรหัสภาคและสายทุกภูมิภาค) ที่สอดคล้องกับโรงกำจัด
     * คืน null = โรงกำจัดครอบคลุมทุกภูมิภาค (ไม่ต้องกรอง)
     *
     * @return list<int>|null
     */
    public static function routeIdsForFactory(Factory $factory): ?array
    {
        $regionIds = $factory->servedRegionIds();
        if ($regionIds === []) {
            return null;
        }

        $routeIds = ParentZone::query()
            ->active()
            ->whereIn('parent_id', $regionIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allRegionRouteIds = ParentZone::query()
            ->active()
            ->where('applies_all_regions', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique([...$regionIds, ...$routeIds, ...$allRegionRouteIds]));
    }

    /** @param list<int>|null $routeIds */
    public static function userMatches(?array $routeIds, User $user): bool
    {
        return self::matches($routeIds, $user->workRouteIds());
    }

    /** @param list<int>|null $routeIds */
    public static function carMatches(?array $routeIds, Car $car): bool
    {
        return self::matches($routeIds, $car->workRouteIds());
    }

    /**
     * @param  list<int>|null  $routeIds
     * @param  list<int>  $assignedZoneIds
     */
    private static function matches(?array $routeIds, array $assignedZoneIds): bool
    {
        if ($routeIds === null) {
            return true;
        }

        return array_intersect($routeIds, array_map('intval', $assignedZoneIds)) !== [];
    }
}
