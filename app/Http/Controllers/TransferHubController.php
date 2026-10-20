<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\TransferLoad;
use App\Models\TransferShipment;
use App\Models\User;
use App\Services\Transfer\TransferHubService;
use App\Support\PerPage;
use App\Support\TabSelection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class TransferHubController extends Controller
{
    public function __construct(
        private readonly TransferHubService $hub,
    ) {}

    public function yardQueue(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);
        $hubId = (int) $request->input('transfer_factory_id', 0);
        $hubs = Factory::query()->active()->orderBy('shot_name')->get();

        // รอขึ้นรถ = รับที่ศูนย์พักแล้วแต่ยังถ่ายขึ้นไม่ครบ Manifest (ถ่ายบางส่วนยังส่งต่อส่วนที่เหลือได้)
        // หรือมีรายการที่ถ่ายขึ้นแล้วแต่ยังไม่ได้ผูกเที่ยว (ข้อมูลจากขั้นตอนเก่า) — ต้องยังส่งต่อได้
        $txTable = (new Transaction)->getTable();
        $manifestSum = TransactionDtl::query()
            ->selectRaw('COALESCE(SUM(waste_weight), 0)')
            ->whereColumn('transaction_id', $txTable.'.id')
            ->where('inactive', 0);
        $loadedSum = TransferLoad::query()
            ->selectRaw('COALESCE(SUM(weight_kg), 0)')
            ->whereColumn('transaction_id', $txTable.'.id')
            ->where('inactive', 0);

        $query = Transaction::query()
            ->with(['hospital', 'car', 'driver', 'transferFactory', 'transferLoads.loadedOntoCar'])
            ->where('inactive', 0)
            ->where('delivery_mode', 'via_transfer')
            ->whereNotNull('hub_received_at')
            ->whereNull('completed_at')
            ->where(function ($q) use ($manifestSum, $loadedSum) {
                $manifestSql = '('.$manifestSum->toSql().')';
                $loadedSql = '('.$loadedSum->toSql().')';
                $q->whereRaw($manifestSql.' <= 0', $manifestSum->getBindings())
                    ->orWhereRaw($loadedSql.' < '.$manifestSql.' - 0.009', array_merge($loadedSum->getBindings(), $manifestSum->getBindings()))
                    ->orWhereHas('transferLoads', fn ($lq) => $lq->active()->unassigned());
            })
            ->orderByDesc('hub_received_at');

        if ($hubId > 0) {
            $query->where('transfer_factory_id', $hubId);
        }

        $transactions = $query->paginate(PerPage::fromRequest($request))->withQueryString();

        $cars = Car::query()->active()->excludingSentinel()->orderBy('car_no')->get(['id', 'car_no', 'vehicle_kind']);
        $destinations = Factory::query()->active()->where('can_dispose', true)->orderBy('shot_name')->get();

        // กลุ่มเที่ยวส่งต่อล่าสุด + จำนวนตามสถานะ สำหรับการ์ดสรุปและการจัดกลุ่มงานในหน้าเดียว
        $shipmentQuery = TransferShipment::query()
            ->active()
            ->when($hubId > 0, fn ($q) => $q->where('transfer_factory_id', $hubId));
        $recentShipments = (clone $shipmentQuery)
            ->with(['transferFactory', 'destinationFactory', 'headCar', 'trailerCar', 'driver', 'loads.loadedOntoCar'])
            ->orderByDesc('shipment_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
        $shipmentCounts = (clone $shipmentQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // แท็บกลุ่มงาน (รอขึ้นรถ → รอส่งไปศูนย์กำจัด) พร้อมจำนวนงานค้าง
        $groupCounts = [
            'backlog' => $transactions->total(),
            'draft' => (int) ($shipmentCounts['draft'] ?? 0),
            'in_transit' => (int) ($shipmentCounts['departed'] ?? 0) + (int) ($shipmentCounts['arrived'] ?? 0),
            'completed' => (int) ($shipmentCounts['completed'] ?? 0),
        ];
        $tabs = [
            'backlog' => 'รอขึ้นรถ ('.$groupCounts['backlog'].')',
            'shipments' => 'รอส่งไปศูนย์กำจัด ('.($groupCounts['draft'] + $groupCounts['in_transit'] + $groupCounts['completed']).')',
        ];

        return view('transfer-hub.yard', [
            'hubs' => $hubs,
            'hubId' => $hubId,
            'transactions' => $transactions,
            'cars' => $cars,
            'destinations' => $destinations,
            'drivers' => $this->haulDrivers(),
            'recentShipments' => $recentShipments,
            'tabs' => $tabs,
            'tab' => TabSelection::resolve($tabs, $request->input('tab')),
            'groupCounts' => $groupCounts,
        ]);
    }

    public function shipments(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);
        $hubId = (int) $request->input('transfer_factory_id', 0);
        $hubs = Factory::query()->active()->orderBy('shot_name')->get();

        $query = TransferShipment::query()
            ->active()
            ->with(['transferFactory', 'destinationFactory', 'headCar', 'trailerCar', 'driver', 'loads.loadedOntoCar'])
            ->orderByDesc('shipment_date')
            ->orderByDesc('id');

        if ($hubId > 0) {
            $query->where('transfer_factory_id', $hubId);
        }

        $shipments = $query->paginate(PerPage::fromRequest($request))->withQueryString();

        return view('transfer-hub.shipments', [
            'hubs' => $hubs,
            'hubId' => $hubId,
            'shipments' => $shipments,
        ]);
    }

    public function showShipment(TransferShipment $shipment): View
    {
        $this->authorize('viewAny', Transaction::class);
        $shipment->load([
            'transferFactory',
            'destinationFactory',
            'headCar',
            'trailerCar',
            'driver',
            'loads.transaction.hospital',
            'loads.loadedOntoCar',
            'items',
        ]);

        $destinations = Factory::query()->active()->where('can_dispose', true)->orderBy('shot_name')->get();
        $cars = Car::query()->active()->excludingSentinel()->orderBy('car_no')->get(['id', 'car_no', 'vehicle_kind']);
        $drivers = $this->haulDrivers();

        return view('transfer-hub.shipment-show', compact('shipment', 'destinations', 'cars', 'drivers'));
    }

    /**
     * คนขับทีมลาก (ทีมงานถัดไป) — ตำแหน่งพนักงานขับรถ (501)
     * ถ้ายังไม่มีผู้ใช้ตำแหน่ง 501 ในระบบ ให้เลือกจากผู้ใช้ที่ใช้งานอยู่ทั้งหมดก่อน (กันช่องเลือกว่าง)
     *
     * @return Collection<int, User>
     */
    private function haulDrivers()
    {
        $users = User::query()
            ->active()
            ->with('departments:id,dep_id')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'uname', 'user_level']);

        $drivers = $users->filter(fn (User $u) => in_array('501', $u->departmentIds(), true))->values();

        return $drivers->isNotEmpty() ? $drivers : $users;
    }

    public function receive(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);
        $result = $this->hub->receiveAtHub(
            $transaction,
            (int) $request->user()->id,
            $request->filled('transfer_factory_id') ? (int) $request->transfer_factory_id : null,
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function storeLoad(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Transaction::class);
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
            (int) $request->user()->id,
            $request->file('photo'),
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** ส่งต่อจบในครั้งเดียวจากคิวรอขึ้นรถ: ถ่ายขึ้นพ่วง/หัว + เข้าเที่ยว (รวมเที่ยวร่างเดิมของพ่วงถ้ามี) */
    public function forward(Request $request, int $transaction): RedirectResponse
    {
        $tx = Transaction::query()->findOrFail($transaction);
        $this->authorize('update', $tx);

        // พ่วง/หัวและน้ำหนักตรวจใน service (โหมดผูกโหลดค้างเดิมไม่ต้องกรอกเพิ่ม)
        $data = $request->validate([
            'transfer_factory_id' => ['required', 'integer', 'exists:'.(new Factory)->getTable().',id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:'.(new Car)->getTable().',id'],
            'head_car_id' => ['nullable', 'integer', 'exists:'.(new Car)->getTable().',id'],
            'driver_id' => ['nullable', 'integer', 'exists:'.(new User)->getTable().',id'],
            'destination_factory_id' => ['nullable', 'integer', 'exists:'.(new Factory)->getTable().',id'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $result = $this->hub->forwardTransaction(
            $tx,
            [
                'transfer_factory_id' => (int) $data['transfer_factory_id'],
                'head_car_id' => $data['head_car_id'] ?? null,
                'trailer_car_id' => $data['trailer_car_id'] ?? null,
                'driver_id' => $data['driver_id'] ?? null,
                'destination_factory_id' => $data['destination_factory_id'] ?? null,
                'weight_kg' => (float) ($data['weight_kg'] ?? 0),
            ],
            (int) $request->user()->id,
            $request->file('photo'),
        );

        return back()->with(($result['ok'] ?? false) ? 'success' : 'error', $result['message']);
    }

    public function storeShipment(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Transaction::class);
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
            (int) $request->user()->id,
            $data['trip_label'] ?? null,
            $data['note'] ?? null,
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()
            ->route('transfer-hub.shipments.show', $result['shipment'])
            ->with('success', $result['message']);
    }

    public function updateShipment(Request $request, TransferShipment $shipment): RedirectResponse
    {
        $this->authorize('viewAny', Transaction::class);
        $data = $request->validate([
            'destination_factory_id' => ['nullable', 'integer', 'exists:tb_factory,id'],
            'head_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:tb_car,id'],
            'driver_id' => ['nullable', 'integer', 'exists:tb_user,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'action' => ['nullable', 'in:save,depart,arrive,complete'],
            'non_head_kg' => ['nullable', 'numeric', 'min:0'],
            'non_trailer_kg' => ['nullable', 'numeric', 'min:0'],
            'disposed_date' => ['nullable', 'date'],
        ]);

        $actorId = (int) $request->user()->id;
        $action = $data['action'] ?? 'save';
        // driver_id: ส่ง field มาแต่เว้นว่าง = ล้างคนขับทีมลาก, ไม่ส่ง field = ไม่เปลี่ยน
        $driverArg = $request->has('driver_id') ? (int) $request->input('driver_id') : null;

        if ($action === 'depart') {
            $this->hub->updateShipmentMeta(
                $shipment,
                $actorId,
                isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
                isset($data['head_car_id']) ? (int) $data['head_car_id'] : null,
                isset($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null,
                $driverArg,
                $data['note'] ?? null,
            );
            $result = $this->hub->markDeparted($shipment->fresh(), $actorId);
        } elseif ($action === 'arrive') {
            $result = $this->hub->markArrived($shipment, $actorId);
        } elseif ($action === 'complete') {
            $result = $this->hub->completeWithNonWeights(
                $shipment,
                (float) ($data['non_head_kg'] ?? 0),
                (float) ($data['non_trailer_kg'] ?? 0),
                $actorId,
                $data['disposed_date'] ?? null,
            );
        } else {
            $result = $this->hub->updateShipmentMeta(
                $shipment,
                $actorId,
                isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
                isset($data['head_car_id']) ? (int) $data['head_car_id'] : null,
                isset($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null,
                $driverArg,
                $data['note'] ?? null,
            );
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function report(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);
        $hubId = (int) $request->input('transfer_factory_id', 0);
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $hubs = Factory::query()->active()->orderBy('shot_name')->get();

        $shipments = TransferShipment::query()
            ->active()
            ->with(['headCar', 'trailerCar', 'destinationFactory', 'loads.transaction.hospital', 'loads.loadedOntoCar'])
            ->when($hubId > 0, fn ($q) => $q->where('transfer_factory_id', $hubId))
            ->whereBetween('shipment_date', [$from, $to])
            ->orderBy('shipment_date')
            ->orderBy('id')
            ->get();

        return view('transfer-hub.report', compact('hubs', 'hubId', 'from', 'to', 'shipments'));
    }
}
