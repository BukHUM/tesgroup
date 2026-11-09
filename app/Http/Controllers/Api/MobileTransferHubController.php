<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\TransferShipmentStatus;
use App\Enums\VehicleKind;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Factory;
use App\Models\Transaction;
use App\Models\TransferLoad;
use App\Models\TransferShipment;
use App\Services\Factory\FactoryVisitService;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\TransactionUnifiedQueryService;
use App\Services\Transfer\TransferHubService;
use App\Support\FactoryVisitStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MobileTransferHubController extends Controller
{
    use RespondsWithMobileJson;

    public function __construct(
        private readonly TransferHubService $hub,
        private readonly TransactionUnifiedQueryService $unifiedQuery,
    ) {}

    private function actorId(Request $request): int
    {
        return (int) (MobileAuthUserResolver::toUser($request->user())?->id ?? $request->user()?->id ?? 0);
    }

    /**
     * เที่ยวที่ผู้ใช้มือถือมองเห็น/อัปเดตได้: ผู้ดูแลระบบเห็นทุกเที่ยว
     * คนอื่นเห็นเฉพาะเที่ยวที่ตัวเองเป็นคนขับหรือเป็นคนสร้าง (บังคับฝั่งเซิร์ฟเวอร์ ไม่พึ่งแอป)
     *
     * @return Builder<TransferShipment>
     */
    private function shipmentsVisibleTo(Request $request): Builder
    {
        $query = TransferShipment::query()->active();
        $user = MobileAuthUserResolver::toUser($request->user());

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(fn (Builder $scope) => $scope
            ->where('driver_id', $user->id)
            ->orWhere('created_by', $user->id));
    }

    public function yardQueue(Request $request): JsonResponse
    {
        $hubId = (int) $request->input('transfer_factory_id', 0);
        $user = MobileAuthUserResolver::toUser($request->user());
        $transactionTable = (new Transaction)->getTable();

        // รายการหน้าลาน/ถ่ายขึ้นรถ: เจ้าหน้าที่เห็นเฉพาะสายงานที่ดูแล (Super Admin เห็นทั้งหมด)
        $yardQuery = Transaction::query()
            ->with(['hospital:id,hospital_name', 'car:id,car_no', 'driver:id,full_name,uname'])
            ->where('inactive', 0)
            ->where('delivery_mode', 'via_transfer')
            ->whereNotNull('hub_received_at')
            ->whereNull('completed_at')
            ->when($hubId > 0, fn ($q) => $q->where('transfer_factory_id', $hubId));
        $this->unifiedQuery->applyWorkRouteScope($yardQuery, $user, $transactionTable);

        $transactions = $yardQuery
            ->orderByDesc('hub_received_at')
            ->limit(100)
            ->get()
            ->map(fn (Transaction $tx) => [
                'transaction_id' => $tx->id,
                'ref_no' => $tx->ref_no,
                'hospital_name' => $tx->hospital?->hospital_name,
                'car_no' => $tx->car?->car_no,
                'driver_name' => $tx->driver?->full_name ?: $tx->driver?->uname,
                'hub_received_at' => optional($tx->hub_received_at)?->toIso8601String(),
                'manifest_kg' => $this->hub->manifestWeightKg($tx),
                'loaded_kg' => $this->hub->loadedWeightKg($tx),
                'remaining_kg' => $this->hub->remainingManifestKg($tx),
                'transfer_factory_id' => $tx->transfer_factory_id,
            ]);

        $loads = TransferLoad::query()
            ->active()
            ->unassigned()
            ->when($hubId > 0, fn ($q) => $q->where('transfer_factory_id', $hubId))
            ->whereHas('transaction', fn (Builder $tx) => $this->unifiedQuery->applyWorkRouteScope($tx, $user, $transactionTable))
            ->with(['loadedOntoCar:id,car_no,vehicle_kind', 'transaction:id,ref_no'])
            ->orderByDesc('loaded_at')
            ->limit(100)
            ->get()
            ->map(fn (TransferLoad $load) => [
                'load_id' => $load->id,
                'transaction_id' => $load->transaction_id,
                'ref_no' => $load->transaction?->ref_no,
                'loaded_onto_car_id' => $load->loaded_onto_car_id,
                'car_no' => $load->loadedOntoCar?->car_no,
                'vehicle_kind' => $load->loadedOntoCar?->vehicle_kind,
                'vehicle_kind_label' => VehicleKind::labelOf($load->loadedOntoCar?->vehicle_kind),
                'weight_kg' => (float) $load->weight_kg,
                'transfer_factory_id' => $load->transfer_factory_id,
                'loaded_at' => optional($load->loaded_at)?->toIso8601String(),
            ]);

        $cars = Car::query()->active()->excludingSentinel()
            ->get(['id', 'car_no', 'vehicle_kind'])
            ->map(fn (Car $car) => [
                'id' => $car->id,
                'car_no' => $car->car_no,
                'vehicle_kind' => $car->vehicle_kind,
                'vehicle_kind_label' => VehicleKind::labelOf($car->vehicle_kind),
            ]);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => [
                'yard' => $transactions,
                'unassigned_loads' => $loads,
                'hubs' => Factory::query()->active()
                    ->get(['id', 'shot_name', 'full_name']),
                'cars' => $cars,
            ],
            'message' => '',
        ]);
    }

    public function receive(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'integer', 'exists:tb_transaction,id'],
            'transfer_factory_id' => ['nullable', 'integer', 'exists:tb_factory,id'],
        ]);

        $tx = Transaction::query()->findOrFail((int) $data['transaction_id']);
        $result = $this->hub->receiveAtHub(
            $tx,
            $this->actorId($request),
            isset($data['transfer_factory_id']) ? (int) $data['transfer_factory_id'] : null,
        );

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['ok'] ? [
                'transaction_id' => $tx->id,
                'hub_received_at' => optional($result['transaction']->hub_received_at)?->toIso8601String(),
            ] : null,
        ], $result['ok'] ? 200 : 422);
    }

    public function storeLoad(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'integer', 'exists:tb_transaction,id'],
            'loaded_onto_car_id' => ['required', 'integer', 'exists:tb_car,id'],
            'weight_kg' => ['required', 'numeric', 'min:0.01'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $tx = Transaction::query()->findOrFail((int) $data['transaction_id']);
        $result = $this->hub->createLoad(
            $tx,
            (int) $data['loaded_onto_car_id'],
            (float) $data['weight_kg'],
            $this->actorId($request),
            $request->file('photo'),
        );

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['ok'] ? [
                'load_id' => $result['load']->id,
                'weight_kg' => (float) $result['load']->weight_kg,
            ] : null,
        ], $result['ok'] ? 200 : 422);
    }

    public function storeShipment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transfer_factory_id' => ['required', 'integer', 'exists:tb_factory,id'],
            'destination_factory_id' => ['nullable', 'integer', 'exists:tb_factory,id'],
            'head_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'driver_id' => ['nullable', 'integer', 'exists:tb_user,id'],
            'route_parent_zone_id' => ['nullable', 'integer'],
            'trip_label' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:500'],
            'load_ids' => ['required', 'array', 'min:1'],
            'load_ids.*' => ['integer', 'exists:tb_transfer_load,id'],
        ]);

        $result = $this->hub->createShipment(
            array_map('intval', $data['load_ids']),
            (int) $data['transfer_factory_id'],
            isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
            isset($data['head_car_id']) ? (int) $data['head_car_id'] : null,
            isset($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null,
            isset($data['driver_id']) ? (int) $data['driver_id'] : null,
            isset($data['route_parent_zone_id']) ? (int) $data['route_parent_zone_id'] : null,
            $this->actorId($request),
            $data['trip_label'] ?? null,
            $data['note'] ?? null,
        );

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['ok'] ? [
                'shipment_id' => $result['shipment']->id,
                'trip_label' => $result['shipment']->trip_label,
                'status' => $result['shipment']->status->value,
            ] : null,
        ], $result['ok'] ? 200 : 422);
    }

    public function shipments(Request $request): JsonResponse
    {
        $hubId = (int) $request->input('transfer_factory_id', 0);
        $status = $request->input('status');

        $rows = $this->shipmentsVisibleTo($request)
            ->readyForDriver()
            ->with($this->shipmentRelations())
            ->when($hubId > 0, fn ($q) => $q->where('transfer_factory_id', $hubId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('shipment_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (TransferShipment $s) => $this->shipmentPayload($s));

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => $rows,
            'message' => '',
        ]);
    }

    /**
     * @return list<string|\Closure>|array<string|int, mixed>
     */
    private function shipmentRelations(): array
    {
        return [
            'headCar:id,car_no',
            'trailerCar:id,car_no',
            'transferFactory:id,shot_name,full_name',
            'destinationFactory:id,shot_name,full_name',
            'driver:id,full_name,uname',
            'factoryVisit:id,status,gross_weight_kg,tare_weight_kg,net_weight_kg',
            'loads' => fn ($query) => $query->active()->orderBy('id'),
            'loads.transaction:id,ref_no,hospital_id',
            'loads.transaction.hospital:id,hospital_name',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function shipmentPayload(TransferShipment $s): array
    {
        $visit = $s->factoryVisit;
        $visitOpen = $visit !== null && $visit->isOpen();
        $weighComplete = $visit !== null && FactoryVisitStatus::isWeighingComplete(
            (string) $visit->status,
            $visit->tare_weight_kg,
        );

        return [
            'shipment_id' => $s->id,
            'trip_label' => $s->trip_label,
            'shipment_date' => optional($s->shipment_date)?->toDateString(),
            'status' => $s->status->value,
            'status_label' => $s->status->label(),
            'head_car_no' => $s->headCar?->car_no,
            'trailer_car_no' => $s->trailerCar?->car_no,
            'driver_id' => $s->driver_id,
            'driver_name' => $s->driver?->full_name ?: $s->driver?->uname,
            'transfer_hub' => $s->transferFactory?->shot_name ?: $s->transferFactory?->full_name,
            'destination' => $s->destinationFactory?->shot_name ?: $s->destinationFactory?->full_name,
            'note' => $s->note,
            'manifest_total_kg' => $s->manifest_total_kg !== null ? (float) $s->manifest_total_kg : null,
            'non_total_kg' => $s->non_total_kg !== null ? (float) $s->non_total_kg : null,
            'diff_kg' => $s->diff_kg !== null ? (float) $s->diff_kg : null,
            'departed_at' => $s->departed_at?->toIso8601String(),
            'arrived_at' => $s->arrived_at?->toIso8601String(),
            'completed_at' => $s->completed_at?->toIso8601String(),
            // ส่งมอบได้เมื่อออกเดินทางแล้ว และคนขับยังชั่งทั้งคันไม่ครบ (กดซ้ำ = กลับเข้ารอบที่เปิดอยู่)
            'can_handover' => in_array($s->status, [TransferShipmentStatus::Departed, TransferShipmentStatus::Arrived], true)
                && ! $weighComplete,
            'factory_visit' => $visit === null ? null : [
                'id' => (int) $visit->id,
                'status' => (string) $visit->status,
                'status_label' => $visit->statusLabel(),
                'is_open' => $visitOpen,
                'gross_weight_kg' => $visit->gross_weight_kg !== null ? (float) $visit->gross_weight_kg : null,
                'tare_weight_kg' => $visit->tare_weight_kg !== null ? (float) $visit->tare_weight_kg : null,
                'net_weight_kg' => $visit->net_weight_kg !== null ? (float) $visit->net_weight_kg : null,
            ],
            'items' => $this->shipmentItems($s),
        ];
    }

    public function showShipment(Request $request, int $id): JsonResponse
    {
        $shipment = $this->shipmentsVisibleTo($request)
            ->with($this->shipmentRelations())
            ->findOrFail($id);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'data' => $this->shipmentPayload($shipment),
            'message' => '',
        ]);
    }

    /**
     * คนขับกด「ส่งมอบโรงกำจัด」— เปิด/คืนรอบรับรถที่ปลายทาง แล้วแอปเข้า wizard ชั่งทั้งคัน
     */
    public function handoverShipment(Request $request, int $id): JsonResponse
    {
        $shipment = $this->shipmentsVisibleTo($request)->findOrFail($id);
        $result = app(FactoryVisitService::class)->openVisitForShipment($shipment, $this->actorId($request));

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['ok'] ? [
                'shipment_id' => (int) $shipment->id,
                'visit_id' => (int) ($result['visit']['id'] ?? 0),
            ] : null,
        ], $result['ok'] ? 200 : 422);
    }

    /**
     * รายการเก็บขนในเที่ยว (รวมน้ำหนักถ่ายขึ้นรถต่อรายการ) สำหรับให้คนขับรู้ว่าบรรทุกของ รพ. ไหน
     *
     * @return list<array{transaction_id: int, ref_no: ?string, hospital_name: ?string, weight_kg: float}>
     */
    private function shipmentItems(TransferShipment $shipment): array
    {
        return $shipment->loads
            ->groupBy('transaction_id')
            ->map(fn ($loads, $transactionId) => [
                'transaction_id' => (int) $transactionId,
                'ref_no' => $loads->first()->transaction?->ref_no,
                'hospital_name' => $loads->first()->transaction?->hospital?->hospital_name,
                'weight_kg' => round((float) $loads->sum('weight_kg'), 2),
            ])
            ->values()
            ->all();
    }

    public function updateShipment(Request $request, int $id): JsonResponse
    {
        // เที่ยวของคนอื่น → 404 (ไม่เปิดเผยว่ามีเที่ยวนี้อยู่)
        $shipment = $this->shipmentsVisibleTo($request)->findOrFail($id);
        $data = $request->validate([
            'action' => ['required', 'in:save,depart,arrive,complete'],
            'destination_factory_id' => ['nullable', 'integer', 'exists:tb_factory,id'],
            'head_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'driver_id' => ['nullable', 'integer', 'exists:tb_user,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'non_head_kg' => ['nullable', 'numeric', 'min:0'],
            'non_trailer_kg' => ['nullable', 'numeric', 'min:0'],
            'disposed_date' => ['nullable', 'date'],
        ]);

        $actorId = $this->actorId($request);
        $action = $data['action'];

        if ($action === 'complete') {
            $result = $this->hub->completeWithNonWeights(
                $shipment,
                (float) ($data['non_head_kg'] ?? 0),
                (float) ($data['non_trailer_kg'] ?? 0),
                $actorId,
                $data['disposed_date'] ?? null,
            );
        } elseif ($action === 'depart') {
            $this->hub->updateShipmentMeta(
                $shipment,
                $actorId,
                isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
                isset($data['head_car_id']) ? (int) $data['head_car_id'] : null,
                isset($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null,
                isset($data['driver_id']) ? (int) $data['driver_id'] : null,
                $data['note'] ?? null,
            );
            $result = $this->hub->markDeparted($shipment->fresh(), $actorId);
        } elseif ($action === 'arrive') {
            $result = $this->hub->markArrived($shipment, $actorId);
        } else {
            $result = $this->hub->updateShipmentMeta(
                $shipment,
                $actorId,
                isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
                isset($data['head_car_id']) ? (int) $data['head_car_id'] : null,
                isset($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null,
                isset($data['driver_id']) ? (int) $data['driver_id'] : null,
                $data['note'] ?? null,
            );
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $result['ok'] ? 'true' : 'false',
            'message' => $result['message'],
            'data' => $result['ok'] ? [
                'shipment_id' => $result['shipment']->id,
                'status' => $result['shipment']->status->value,
            ] : null,
        ], $result['ok'] ? 200 : 422);
    }
}
