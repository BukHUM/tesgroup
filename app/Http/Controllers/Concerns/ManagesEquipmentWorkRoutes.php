<?php

namespace App\Http\Controllers\Concerns;

use App\Services\EquipmentWorkRouteService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait ManagesEquipmentWorkRoutes
{
    protected function workRouteService(): EquipmentWorkRouteService
    {
        return app(EquipmentWorkRouteService::class);
    }

    protected function assignableRouteZones()
    {
        return $this->workRouteService()->assignableRouteZones();
    }

    /**
     * @return array<int>
     */
    protected function validatedRouteZoneIds(Request $request): array
    {
        return $this->workRouteService()->validatedRouteZoneIds($request);
    }

    /**
     * @return array<string, string>
     */
    protected function routeZoneValidationRules(): array
    {
        return [
            'route_zone_ids' => 'nullable|array',
            'route_zone_ids.*' => 'integer',
        ];
    }

    protected function applyEquipmentRouteFilter(Builder $query, int $routeId, ?string $hospitalRelation = 'hospital'): void
    {
        $this->workRouteService()->applyRouteFilter($query, $routeId, $hospitalRelation);
    }
}
