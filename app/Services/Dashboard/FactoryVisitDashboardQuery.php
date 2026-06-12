<?php

namespace App\Services\Dashboard;

use App\Services\Factory\FactoryTruckOperationsService;
use App\Models\FactoryVisit;
use App\Support\FactoryVisitStatus;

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
        $base = FactoryVisit::query()
            ->where('inactive', 0)
            ->whereDate('visit_date', $date);

        if ($routeIds !== null && $routeIds !== []) {
            $base->whereIn('route_parent_zone_id', $routeIds);
        }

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

        $summary = [
            'trucks_active' => count($activeTrucks),
            'trucks_collecting' => $statusCounts['collecting'],
            'trucks_at_factory' => $statusCounts['at_factory'],
            'trucks_weighed' => $trucksPendingApproval,
            'trucks_approved' => $statusCounts['approved'],
            'trucks_pending_approval' => $trucksPendingApproval,
            'visits_total' => (clone $base)->count(),
            'visits_open' => (clone $base)->whereIn('status', $openStatuses)->count(),
            'visits_pending_approval' => (clone $base)->where('status', FactoryVisitStatus::PENDING_APPROVAL)->count(),
            'visits_closed' => (clone $base)->where('status', FactoryVisitStatus::CLOSED)->count(),
            'net_weight_closed_kg' => round((float) (clone $base)
                ->where('status', FactoryVisitStatus::CLOSED)
                ->sum('net_weight_kg'), 2),
        ];

        $byRouteRows = (clone $base)
            ->selectRaw('route_parent_zone_id as route_id, status, net_weight_kg')
            ->get()
            ->groupBy('route_id');

        $byRoute = [];
        foreach ($byRouteRows as $routeId => $rows) {
            $byRoute[(int) $routeId] = [
                'visits_total' => $rows->count(),
                'visits_open' => $rows->whereIn('status', $openStatuses)->count(),
                'visits_pending_approval' => $rows->where('status', FactoryVisitStatus::PENDING_APPROVAL)->count(),
                'net_weight_closed_kg' => round((float) $rows->where('status', FactoryVisitStatus::CLOSED)->sum('net_weight_kg'), 2),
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
}
