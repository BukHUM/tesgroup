<?php

namespace App\Services\Dashboard;

use App\Models\ParentZone;
use App\Models\User;
use App\Support\DashboardTransactionScopes;
use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardOperationsService
{
    public function __construct(
        private readonly DashboardStatsService $stats,
        private readonly FactoryVisitDashboardQuery $factoryVisits,
    ) {}

    /**
     * @return array{
     *   summary: array<string, int|float>,
     *   routes: list<array<string, mixed>>,
     *   route_options: list<array<string, mixed>>,
     *   selected_route_id: int|null,
     *   selected_route: array<string, mixed>|null,
     *   factory_visits: array<string, mixed>
     * }
     */
    public function build(User $user, bool $previewAllRoutes, ?int $selectedRouteId = null): array
    {
        $today = now()->format('Y-m-d');
        [$routes, $routeIdList, $routeStats] = $this->routeStatsBundle($user, $previewAllRoutes, $today);

        $resolvedRouteId = $this->resolveSelectedRouteId($selectedRouteId, $routes, $routeStats);
        $filterRouteIds = $resolvedRouteId !== null ? [$resolvedRouteId] : ($routeIdList ?: null);

        $summary = $this->stats->forPeriod('today', $filterRouteIds);
        $factoryVisitStats = $this->factoryVisits->forDate($today, $filterRouteIds);

        $routePanels = $this->mapRoutePanels($routes, $routeStats, $factoryVisitStats, $today);

        $routeOptions = array_map(fn (array $panel) => [
            'id' => (int) $panel['id'],
            'label' => $panel['route_code_label'],
            'full_label' => $panel['label'],
        ], $routePanels);

        $selectedPanel = $resolvedRouteId !== null
            ? collect($routePanels)->firstWhere('id', $resolvedRouteId)
            : null;

        return [
            'summary' => $summary,
            'routes' => $routePanels,
            'route_options' => $routeOptions,
            'selected_route_id' => $resolvedRouteId,
            'selected_route' => $selectedPanel,
            'factory_visits' => $factoryVisitStats,
        ];
    }

    /**
     * ตารางสรุปสายงานบนแดชบอร์ดแอดมิน — ไม่โหลดคิวรถปฏิบัติงาน
     *
     * @return list<array<string, mixed>>
     */
    public function routePanels(User $user, bool $previewAllRoutes): array
    {
        $today = now()->format('Y-m-d');
        [$routes, , $routeStats] = $this->routeStatsBundle($user, $previewAllRoutes, $today);

        return $this->mapRoutePanels($routes, $routeStats, ['by_route' => []], $today);
    }

    /**
     * @return array{0: Collection<int, ParentZone>, 1: list<int>, 2: array<int, array<string, int>>}
     */
    private function routeStatsBundle(User $user, bool $previewAllRoutes, string $today): array
    {
        $routeIds = $previewAllRoutes ? null : $user->workRouteIds();
        $routes = $this->loadRoutes($routeIds);
        $routeIdList = $routes->pluck('id')->map(fn ($id) => (int) $id)->all();

        return [$routes, $routeIdList, $this->statsPerRoute($routeIdList, $today)];
    }

    /**
     * @param  Collection<int, ParentZone>  $routes
     * @param  array<int, array<string, int>>  $routeStats
     * @param  array{by_route?: array<int, array<string, mixed>>}  $factoryVisitStats
     * @return list<array<string, mixed>>
     */
    private function mapRoutePanels(Collection $routes, array $routeStats, array $factoryVisitStats, string $today): array
    {
        return $routes->map(function (ParentZone $route) use ($routeStats, $factoryVisitStats, $today) {
            $id = (int) $route->id;
            $stats = $routeStats[$id] ?? $this->emptyRouteStats();
            $factoryStats = $factoryVisitStats['by_route'][$id] ?? $this->emptyFactoryRouteStats();

            return [
                'id' => $id,
                'label' => $route->routeListLabel(),
                'route_code_label' => $route->routeCodeLabel(),
                'stats' => $stats,
                'factory_stats' => $factoryStats,
                'transactions_url' => route('transactions.index', [
                    'route_parent_zone_id' => $id,
                    'start_date' => $today,
                    'end_date' => $today,
                ], false),
                'factory_visits_url' => route('factory-visits.index', [
                    'date' => $today,
                ], false),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, ParentZone>  $routes
     * @param  array<int, array<string, int>>  $routeStats
     */
    private function resolveSelectedRouteId(?int $requested, Collection $routes, array $routeStats): ?int
    {
        if ($routes->isEmpty()) {
            return null;
        }

        $allowed = $routes->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($requested !== null && in_array($requested, $allowed, true)) {
            return $requested;
        }

        foreach ($routes as $route) {
            $id = (int) $route->id;
            $stats = $routeStats[$id] ?? $this->emptyRouteStats();
            if ($stats['total'] > 0 || $stats['overdue'] > 0) {
                return $id;
            }
        }

        return (int) $routes->first()->id;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, ParentZone>
     */
    private function loadRoutes(?array $routeIds): Collection
    {
        $query = ParentZone::query()
            ->active()
            ->whereNotNull('parent_id')
            ->with($this->routeLabelEagerLoads())
            ->orderBy('parent_zone_code');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('id', $routeIds);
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
     * @param  list<int>  $routeIds
     * @return array<int, array<string, int>>
     */
    private function statsPerRoute(array $routeIds, string $today): array
    {
        if ($routeIds === []) {
            return [];
        }

        $table = TransactionTables::allTransactions();
        $rows = DB::table($table)
            ->selectRaw('route_parent_zone_id as route_id, '.DashboardTransactionScopes::aggregateSelectSql($today))
            ->where('inactive', 0)
            ->where('doc_date', $today)
            ->whereIn('route_parent_zone_id', $routeIds)
            ->groupBy('route_parent_zone_id')
            ->get();

        $overdueByRoute = $this->overduePerRoute($routeIds, $today);

        $out = [];
        foreach ($rows as $row) {
            $id = (int) $row->route_id;
            $out[$id] = [
                'total' => (int) $row->pending + (int) $row->in_transit + (int) $row->en_route_factory + (int) $row->completed,
                'pending' => (int) $row->pending,
                'in_transit' => (int) $row->in_transit,
                'en_route_factory' => (int) $row->en_route_factory,
                'completed' => (int) $row->completed,
                'overdue' => $overdueByRoute[$id] ?? 0,
            ];
        }

        foreach ($overdueByRoute as $routeId => $count) {
            if (! isset($out[$routeId])) {
                $out[$routeId] = array_merge($this->emptyRouteStats(), ['overdue' => $count]);
            }
        }

        return $out;
    }

    /**
     * @param  list<int>  $routeIds
     * @return array<int, int>
     */
    private function overduePerRoute(array $routeIds, string $today): array
    {
        if ($routeIds === []) {
            return [];
        }

        $table = TransactionTables::allTransactions();
        $query = DB::table($table)
            ->selectRaw('route_parent_zone_id as route_id, COUNT(*) as overdue')
            ->whereIn('route_parent_zone_id', $routeIds);
        DashboardTransactionScopes::applyOverdueSnapshotConstraints($query, $today);

        return $query->groupBy('route_parent_zone_id')
            ->pluck('overdue', 'route_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function emptyRouteStats(): array
    {
        return [
            'total' => 0,
            'pending' => 0,
            'in_transit' => 0,
            'en_route_factory' => 0,
            'completed' => 0,
            'overdue' => 0,
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function emptyFactoryRouteStats(): array
    {
        return [
            'visits_total' => 0,
            'visits_open' => 0,
            'visits_pending_approval' => 0,
            'net_weight_closed_kg' => 0,
        ];
    }
}
