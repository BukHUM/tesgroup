<?php

namespace App\Services;

use App\Models\Car;
use App\Models\CollectionSatisfaction;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Models\WasteType;
use App\Support\FactoryVisitWeighing;
use App\Support\SchemaCache;
use App\Support\TransactionRefNo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TransactionIndexRowHydrator
{
    public function __construct(
        private readonly CollectionCancelRequestService $cancelRequests,
    ) {}

    public function hydrate(LengthAwarePaginator $transactions, bool $liveOnly = false): void
    {
        $items = collect($transactions->items());
        if ($items->isEmpty()) {
            return;
        }

        $wasteTypeIds = $items->pluck('waste_type_id')->unique()->filter()->values();
        $wasteTypesById = WasteType::whereIn('id', $wasteTypeIds)->get()->keyBy('id');
        $liveIdSet = $liveOnly
            ? null
            : Transaction::whereIn('id', $items->pluck('id'))->pluck('id')->flip();

        $workersByTx = TransactionWorker::query()
            ->whereIn('transaction_id', $items->pluck('id'))
            ->where('inactive', 0)
            ->get()
            ->groupBy('transaction_id');

        $satisfactionsByTx = CollectionSatisfaction::query()
            ->whereIn('transaction_id', $items->pluck('id'))
            ->get()
            ->keyBy('transaction_id');

        $userIds = $items->pluck('driver_id')
            ->merge($workersByTx->flatten()->pluck('user_id'))
            ->unique()
            ->filter();
        $usersById = User::whereIn('id', $userIds)->get(['id', 'full_name', 'uname'])->keyBy('id');

        $carIds = $items->pluck('car_id')->unique()->filter(fn ($id) => (int) $id > 0)->values();
        $carsById = $carIds->isEmpty()
            ? collect()
            : Car::whereIn('id', $carIds)->get(['id', 'car_no'])->keyBy('id');

        $zonesById = $this->loadRouteZonesById($items);
        $cancelByTx = $this->cancelRequests->latestByTransactionIds(
            $items->pluck('id')->map(fn ($id) => (int) $id)->filter()->values()->all()
        );

        $weighCompleteByTx = FactoryVisitWeighing::completeTransactionIdSet(
            $items->pluck('id')->map(fn ($id) => (int) $id)->filter()->values()->all()
        );

        foreach ($transactions as $row) {
            $row->hospital = (object) ['hospital_name' => $row->hospital_name ?? null];
            $row->factory = (object) ['full_name' => $row->factory_name ?? null];
            $row->wasteType = $wasteTypesById[$row->waste_type_id] ?? null;
            $row->driver = $row->driver_id ? ($usersById[$row->driver_id] ?? null) : null;
            $row->car = $row->car_id ? ($carsById[$row->car_id] ?? null) : null;
            $row->display_ref_no = TransactionRefNo::display($row->ref_no ?? null, $row->id);
            $txWorkers = $workersByTx->get($row->id) ?? collect();
            $row->collection_workers = $txWorkers
                ->where('role', TransactionWorker::ROLE_WORKER)
                ->sortBy('seq')
                ->map(fn (TransactionWorker $w) => $usersById[$w->user_id] ?? null)
                ->filter()
                ->values();
            $row->is_archived = $liveOnly ? false : ! $liveIdSet->has($row->id);
            $row->collectionSatisfaction = $satisfactionsByTx->get($row->id);
            $row->route_display_label = $this->resolveRouteDisplayLabel($row, $zonesById);
            $row->cancel_request = $cancelByTx[(int) $row->id] ?? null;
            $row->factory_weighing_complete = isset($weighCompleteByTx[(int) $row->id]);
        }
    }

    /**
     * @param  Collection<int, object>  $items
     * @return Collection<int, ParentZone>
     */
    private function loadRouteZonesById(Collection $items): Collection
    {
        $zoneIds = $items->pluck('route_parent_zone_id')
            ->merge($items->pluck('hospital_parent_zone_id'))
            ->unique()
            ->filter(fn ($id) => (int) $id > 0)
            ->values();

        if ($zoneIds->isEmpty()) {
            return collect();
        }

        $with = ['parentZone'];
        if (SchemaCache::hasTable('tb_thailand_province')
            && SchemaCache::hasTable('tb_parent_zone_thailand_province')) {
            $with[] = 'thailandProvinces:id,name_th';
        }

        return ParentZone::query()
            ->whereIn('id', $zoneIds)
            ->with($with)
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int, ParentZone>  $zonesById
     */
    public function resolveRouteDisplayLabel(object $row, Collection $zonesById): ?string
    {
        $routeId = (int) ($row->route_parent_zone_id ?? 0);
        if ($routeId > 0 && $zonesById->has($routeId)) {
            return $zonesById[$routeId]->routeHospitalDisplayLabel();
        }

        $hospitalZoneId = (int) ($row->hospital_parent_zone_id ?? 0);
        if ($hospitalZoneId > 0 && $zonesById->has($hospitalZoneId)) {
            $zone = $zonesById[$hospitalZoneId];
            if ($zone->isRoute()) {
                return $zone->routeHospitalDisplayLabel();
            }
        }

        return null;
    }
}
