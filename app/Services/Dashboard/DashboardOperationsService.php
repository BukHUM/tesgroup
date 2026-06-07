<?php

namespace App\Services\Dashboard;

use App\Models\ParentZone;
use App\Models\User;
use App\Support\DashboardTransactionScopes;
use App\Support\TransactionTables;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardOperationsService
{
    public function __construct(
        private readonly DashboardStatsService $stats,
    ) {}

    /**
     * @return array{
     *   summary: array<string, int|float>,
     *   routes: list<array<string, mixed>>,
     *   urgent: list<object>
     * }
     */
    public function build(User $user, bool $previewAllRoutes): array
    {
        $routeIds = $previewAllRoutes ? null : $user->workRouteIds();
        $routes = $this->loadRoutes($routeIds);
        $routeIdList = $routes->pluck('id')->map(fn ($id) => (int) $id)->all();

        $summary = $this->stats->forPeriod('today', $routeIdList ?: null);

        $routeStats = $this->statsPerRoute($routeIdList, now()->format('Y-m-d'));

        $routePanels = $routes->map(function (ParentZone $route) use ($routeStats) {
            $id = (int) $route->id;
            $stats = $routeStats[$id] ?? $this->emptyRouteStats();

            return [
                'id' => $id,
                'label' => $route->routeListLabel(),
                'stats' => $stats,
                'transactions_url' => route('transactions.index', [
                    'route_parent_zone_id' => $id,
                    'start_date' => now()->format('Y-m-d'),
                    'end_date' => now()->format('Y-m-d'),
                ], false),
            ];
        })->values()->all();

        return [
            'summary' => $summary,
            'routes' => $routePanels,
            'urgent' => $this->urgentRows($routeIdList),
        ];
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
            ->with('parentZone:id,parent_zone_name,parent_zone_code')
            ->orderBy('parent_zone_code');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('id', $routeIds);
        }

        return $query->get();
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

        $out = [];
        foreach ($rows as $row) {
            $id = (int) $row->route_id;
            $out[$id] = [
                'total' => (int) $row->pending + (int) $row->in_transit + (int) $row->en_route_factory + (int) $row->completed,
                'pending' => (int) $row->pending,
                'in_transit' => (int) $row->in_transit,
                'en_route_factory' => (int) $row->en_route_factory,
                'completed' => (int) $row->completed,
                'overdue' => (int) $row->overdue,
            ];
        }

        return $out;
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
     * @param  list<int>  $routeIds
     * @return list<object>
     */
    private function urgentRows(array $routeIds): array
    {
        $today = now()->format('Y-m-d');
        $table = TransactionTables::allTransactions();

        $query = DB::table($table.' as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->select([
                't.id', 't.doc_date', 't.ref_no', 't.route_parent_zone_id',
                'h.hospital_name',
            ])
            ->where('t.inactive', 0)
            ->whereNull('t.completed_at')
            ->where('t.doc_date', '<', $today)
            ->orderBy('t.doc_date')
            ->limit(5);

        if ($routeIds !== []) {
            $query->whereIn('t.route_parent_zone_id', $routeIds);
        }

        return $query->get()->all();
    }
}
