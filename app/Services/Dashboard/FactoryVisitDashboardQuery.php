<?php

namespace App\Services\Dashboard;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\FactoryVisitStatus;
use Illuminate\Support\Collection;

class FactoryVisitDashboardQuery
{
    public function __construct(
        private readonly FactoryTruckOperationsService $trucks,
    ) {}

    /**
     * @param  list<int>|null  $routeIds
     * @return array{
     *   summary: array<string, int|float>,
     *   by_route: array<int, array<string, mixed>>,
     *   queue: list<array<string, mixed>>
     * }
     */
    public function forDate(string $date, ?array $routeIds = null): array
    {
        $openStatuses = FactoryVisitStatus::openStatuses();

        $activeTrucks = $this->trucks->listActiveTrucks($date, $routeIds);

        $statusCounts = [
            'collecting' => 0,
            'at_factory' => 0,
            'pending_approval' => 0,
            'approved' => 0,
        ];
        $trucksPendingApproval = 0;
        foreach ($activeTrucks as $row) {
            $key = (string) ($row['dashboard_status_key'] ?? '');
            if ($key === 'weighed') {
                $key = 'pending_approval';
            }
            if (isset($statusCounts[$key])) {
                $statusCounts[$key]++;
            }

            if ($key === 'pending_approval') {
                $trucksPendingApproval++;
            }
        }

        $visitRows = $this->loadVisitRows($date, $routeIds);
        $summaryAgg = $this->aggregateVisitRows($visitRows, $openStatuses);

        $summary = [
            'trucks_active' => count($activeTrucks),
            'trucks_collecting' => $statusCounts['collecting'],
            'trucks_at_factory' => $statusCounts['at_factory'],
            'trucks_weighed' => $trucksPendingApproval,
            'trucks_approved' => $statusCounts['approved'],
            'trucks_pending_approval' => $trucksPendingApproval,
            'visits_total' => $summaryAgg['visits_total'],
            'visits_open' => $summaryAgg['visits_open'],
            'visits_pending_approval' => $summaryAgg['visits_pending_approval'],
            'visits_closed' => $summaryAgg['visits_closed'],
            'net_weight_closed_kg' => $summaryAgg['net_weight_closed_kg'],
        ];

        $byRoute = [];
        foreach ($visitRows->groupBy(fn ($row) => (int) ($row->route_id ?? 0)) as $routeId => $rows) {
            $agg = $this->aggregateVisitRows($rows, $openStatuses);
            $byRoute[(int) $routeId] = [
                'visits_total' => $agg['visits_total'],
                'visits_open' => $agg['visits_open'],
                'visits_pending_approval' => $agg['visits_pending_approval'],
                'net_weight_closed_kg' => $agg['net_weight_closed_kg'],
            ];
        }

        $queue = array_map(function (array $row) use ($date) {
            $statusKey = (string) ($row['dashboard_status_key'] ?? '');
            if ($statusKey === 'weighed') {
                $statusKey = 'pending_approval';
            }
            $needsApproval = $statusKey === 'pending_approval';

            return [
                'car_id' => (int) $row['car_id'],
                'factory_id' => (int) $row['factory_id'],
                'car_no' => $row['car_no'],
                'factory_name' => $row['factory_name'],
                'driver_name' => $row['driver_name'],
                'workers_label' => $row['workers_label'],
                'worker_names' => $row['worker_names'] ?? [],
                'route_code_label' => $row['route_code_label'] ?? '—',
                'status_key' => $statusKey,
                'status_label' => $row['dashboard_status_label'],
                'visit_status' => ! empty($row['visit_status']) ? (string) $row['visit_status'] : null,
                'needs_approval' => $needsApproval,
                'sum_waste_weight_kg' => $row['sum_waste_weight_kg'],
                'stops_collected' => $row['stops_collected'],
                'stops_total' => $row['stops_total'],
                'url' => route('factory-visits.truck', [
                    'car' => $row['car_id'],
                    'factory_id' => $row['factory_id'],
                    'date' => $date,
                ], absolute: false),
                'weigh_url' => route('factory-visits.truck', [
                    'car' => $row['car_id'],
                    'factory_id' => $row['factory_id'],
                    'date' => $date,
                ], absolute: false),
            ];
        }, $activeTrucks);

        usort($queue, function (array $a, array $b): int {
            $priority = [
                'pending_approval' => 0,
                'at_factory' => 1,
                'collecting' => 2,
                'approved' => 3,
            ];

            $score = fn (array $row): int => $priority[$row['status_key'] ?? ''] ?? 5;

            $cmp = $score($a) <=> $score($b);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) $a['car_no'], (string) $b['car_no']);
        });

        return [
            'summary' => $summary,
            'by_route' => $byRoute,
            'queue' => $queue,
        ];
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, object>
     */
    private function loadVisitRows(string $date, ?array $routeIds): Collection
    {
        $query = FactoryVisit::query()
            ->where('inactive', 0)
            ->whereDate('visit_date', $date)
            ->selectRaw('route_parent_zone_id as route_id, status, net_weight_kg');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @param  list<string>  $openStatuses
     * @return array{
     *   visits_total: int,
     *   visits_open: int,
     *   visits_pending_approval: int,
     *   visits_closed: int,
     *   net_weight_closed_kg: float
     * }
     */
    private function aggregateVisitRows(Collection $rows, array $openStatuses): array
    {
        $openLookup = array_fill_keys($openStatuses, true);
        $visitsOpen = 0;
        $visitsPending = 0;
        $visitsClosed = 0;
        $netClosed = 0.0;

        foreach ($rows as $row) {
            $status = (string) ($row->status ?? '');
            if (isset($openLookup[$status])) {
                $visitsOpen++;
            }
            if ($status === FactoryVisitStatus::PENDING_APPROVAL) {
                $visitsPending++;
            }
            if ($status === FactoryVisitStatus::CLOSED) {
                $visitsClosed++;
                $netClosed += (float) ($row->net_weight_kg ?? 0);
            }
        }

        return [
            'visits_total' => $rows->count(),
            'visits_open' => $visitsOpen,
            'visits_pending_approval' => $visitsPending,
            'visits_closed' => $visitsClosed,
            'net_weight_closed_kg' => round($netClosed, 2),
        ];
    }
}
