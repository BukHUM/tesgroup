<?php

namespace App\Services\Dashboard;

use App\Models\ParentZone;
use App\Models\User;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\SchemaCache;
use Illuminate\Support\Collection;

class DashboardDefaultService
{
    public function __construct(
        private readonly FactoryTruckOperationsService $trucks,
    ) {}

    /**
     * @return array{
     *   route_options: list<array{id: int, label: string, full_label: string}>,
     *   selected_route_id: int|null,
     *   filter_route_ids: list<int>|null,
     *   vehicles_in_operation: int,
     *   show_route_filter: bool
     * }
     */
    public function build(User $user, mixed $requestedRouteId = null): array
    {
        $previewAllRoutes = $user->isAdmin();
        $scopeRouteIds = $previewAllRoutes ? null : $user->workRouteIds();
        $routes = $this->loadRoutes($scopeRouteIds);
        $allowedIds = $routes->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $selectedRouteId = $this->resolveSelectedRouteId($requestedRouteId, $allowedIds, $previewAllRoutes);
        $filterRouteIds = $this->filterRouteIds($selectedRouteId, $allowedIds, $previewAllRoutes);

        $today = now()->format('Y-m-d');
        $routeKey = md5(json_encode($filterRouteIds));
        $vehiclesInOperation = (int) cache()->remember(
            "dashboard_vehicles_in_op_{$today}_{$routeKey}",
            60,
            fn () => $this->trucks->countActiveTrucks($today, $filterRouteIds),
        );

        $routeOptions = $routes->map(fn (ParentZone $route) => [
            'id' => (int) $route->id,
            'label' => $route->routeCodeLabel(),
            'full_label' => $route->routeListLabel(),
        ])->values()->all();

        return [
            'route_options' => $routeOptions,
            'selected_route_id' => $selectedRouteId,
            'filter_route_ids' => $filterRouteIds,
            'vehicles_in_operation' => $vehiclesInOperation,
            'show_route_filter' => $previewAllRoutes || $allowedIds !== [],
        ];
    }

    /**
     * @param  list<int>|null  $scopeRouteIds  null = ทุกสาย (admin)
     * @return Collection<int, ParentZone>
     */
    private function loadRoutes(?array $scopeRouteIds): Collection
    {
        $query = ParentZone::query()
            ->active()
            ->whereNotNull('parent_id')
            ->with($this->routeLabelEagerLoads())
            ->orderBy('parent_zone_code');

        if ($scopeRouteIds !== null && $scopeRouteIds !== []) {
            $query->whereIn('id', $scopeRouteIds);
        }

        return $query->get();
    }

    /**
     * @return list<string>
     */
    private function routeLabelEagerLoads(): array
    {
        $with = ['parentZone:id,parent_zone_name,parent_zone_code'];
        if (SchemaCache::hasTable('tb_parent_zone_thailand_province')
            && SchemaCache::hasTable('tb_thailand_province')) {
            $with[] = 'thailandProvinces:id,name_th';
        }

        return $with;
    }

    /**
     * @param  list<int>  $allowedIds
     */
    private function resolveSelectedRouteId(mixed $requested, array $allowedIds, bool $previewAllRoutes): ?int
    {
        if ($requested === null || $requested === '' || $requested === '0' || $requested === 0) {
            return null;
        }

        $id = (int) $requested;
        if ($id <= 0) {
            return null;
        }

        if ($allowedIds !== [] && in_array($id, $allowedIds, true)) {
            return $id;
        }

        if ($previewAllRoutes && $allowedIds === []) {
            return ParentZone::query()->active()->routes()->whereKey($id)->exists() ? $id : null;
        }

        if ($previewAllRoutes) {
            return in_array($id, $allowedIds, true) ? $id : null;
        }

        return null;
    }

    /**
     * @param  list<int>  $allowedIds
     * @return list<int>|null
     */
    private function filterRouteIds(?int $selectedRouteId, array $allowedIds, bool $previewAllRoutes): ?array
    {
        if ($selectedRouteId !== null) {
            return [$selectedRouteId];
        }

        if ($previewAllRoutes) {
            return null;
        }

        if ($allowedIds === []) {
            return [-1];
        }

        return $allowedIds;
    }
}
