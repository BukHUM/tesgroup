<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransferShipmentStatus;
use App\Http\Requests\ForwardTransactionsRequest;
use App\Models\Car;
use App\Models\Factory;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\TransferLoad;
use App\Models\TransferShipment;
use App\Models\User;
use App\Services\TransactionUnifiedQueryService;
use App\Services\Transfer\TransferHubService;
use App\Services\Transfer\TransferScheduleGuard;
use App\Support\FactoryRouteScope;
use App\Support\PerPage;
use App\Support\TabSelection;
use App\Support\ThaiDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class TransferHubController extends Controller
{
    public function __construct(
        private readonly TransferHubService $hub,
        private readonly TransactionUnifiedQueryService $unifiedQuery,
        private readonly TransferScheduleGuard $schedule,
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
            ->with([
                'hospital',
                'car',
                'driver',
                'transferFactory',
                'transferLoads.loadedOntoCar',
                'details' => fn ($detailQuery) => $detailQuery
                    ->select('id', 'transaction_id', 'waste_weight', 'inactive')
                    ->where('inactive', 0),
            ])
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

        $backlogOptionsQuery = clone $query;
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
        $tab = TabSelection::resolve($tabs, $request->input('tab'));

        // ข้อมูล modal ส่งต่อใช้เฉพาะแท็บรอขึ้นรถ
        $forwardPayloads = collect();
        $autoForward = null;
        $autoBatch = null;
        $mergeableDrafts = [];
        if ($tab === 'backlog') {
            $forwardPayloads = $transactions->getCollection()
                ->mapWithKeys(fn (Transaction $tx) => [$tx->id => $this->forwardPayload($tx)]);

            // เปิด modal อัตโนมัติ: เลือกมาจากหน้าเพิ่มรายการส่งต่อ หรือบันทึกไม่ผ่าน (เปิดค้างพร้อมค่าที่กรอก)
            $forwardTransactionId = (int) ($request->old('forward_transaction_id') ?: $request->input('forward_transaction_id', 0));
            if ($forwardTransactionId > 0) {
                $autoForward = $forwardPayloads->get($forwardTransactionId);
                if ($autoForward === null) {
                    $forwardTx = (clone $backlogOptionsQuery)->where('id', $forwardTransactionId)->first();
                    $autoForward = $forwardTx ? $this->forwardPayload($forwardTx) : null;
                }
            }

            $mergeableDrafts = $this->mergeableDraftsForPreview($hubs->pluck('id')->map(fn ($id) => (int) $id)->all());

            // ส่งต่อหลายรายการบางส่วนไม่ผ่าน: เปิด modal ค้างเฉพาะรายการที่ไม่ผ่าน (อาจอยู่คนละหน้ากับหน้าปัจจุบัน)
            if ($request->old('forward_batch')) {
                $autoBatch = $this->restoreBatchModal($request, $backlogOptionsQuery, $forwardPayloads);
            }
        }

        return view('transfer-hub.yard', [
            'hubs' => $hubs,
            'hubId' => $hubId,
            'transactions' => $transactions,
            'forwardPayloads' => $forwardPayloads,
            'autoForward' => $autoForward,
            'autoBatch' => $autoBatch,
            'mergeableDrafts' => $mergeableDrafts,
            'cars' => $cars,
            'destinations' => $destinations,
            'drivers' => $this->haulDrivers(),
            'recentShipments' => $recentShipments,
            'tabs' => $tabs,
            'tab' => $tab,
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

    public function showShipment(Request $request, TransferShipment $shipment): View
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

        // เที่ยวที่รับมอบ/ยกเลิกแล้วแก้ไม่ได้ — ไม่ต้องโหลดตัวเลือกฟอร์ม
        $canEdit = in_array($shipment->status, [TransferShipmentStatus::Draft, TransferShipmentStatus::Departed, TransferShipmentStatus::Arrived], true);
        $crew = $canEdit ? $this->crewFormOptions() : ['destinations' => collect(), 'drivers' => collect(), 'cars' => collect()];

        // รายการจากคิวรอขึ้นรถของศูนย์พักเดียวกัน ที่ยังเพิ่มเข้าเที่ยวนี้ได้ (เฉพาะเที่ยวร่าง)
        // เจ้าหน้าที่เห็นเฉพาะรายการในสายงานของตัวเอง (Super Admin เห็นทั้งหมดตามกฎเดิม)
        $availableTransactions = collect();
        if ($shipment->status === TransferShipmentStatus::Draft) {
            $availableQuery = Transaction::query();
            $this->unifiedQuery->applyWorkRouteScope($availableQuery, $request->user(), (new Transaction)->getTable());
            $availableTransactions = $availableQuery
                ->with([
                    'hospital:id,hospital_name',
                    'car:id,car_no',
                    'details' => fn ($detailQuery) => $detailQuery
                        ->select('id', 'transaction_id', 'waste_weight', 'inactive')
                        ->where('inactive', 0),
                    'transferLoads' => fn ($loadQuery) => $loadQuery
                        ->select('id', 'transaction_id', 'loaded_onto_car_id', 'weight_kg', 'transfer_shipment_id', 'inactive')
                        ->where('inactive', 0),
                ])
                ->where('inactive', 0)
                ->where('delivery_mode', 'via_transfer')
                ->whereNotNull('hub_received_at')
                ->whereNull('completed_at')
                ->where('transfer_factory_id', (int) $shipment->transfer_factory_id)
                ->orderByDesc('hub_received_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get();
        }
        $shipmentTransactionIds = $shipment->loads->pluck('transaction_id')->map(fn ($id) => (int) $id)->all();

        // รายการที่เลือกเพิ่มเข้าเที่ยวได้ (ยังมีน้ำหนักคงเหลือ หรือถ่ายขึ้นรถไว้แล้วรอผูกเที่ยว และยังไม่อยู่ในเที่ยวนี้)
        $addableRows = $availableTransactions
            ->reject(fn (Transaction $tx) => in_array((int) $tx->id, $shipmentTransactionIds, true))
            ->map(function (Transaction $tx) {
                $remainingKg = round(max(0, round((float) $tx->details->sum('waste_weight'), 2) - round((float) $tx->transferLoads->sum('weight_kg'), 2)), 2);
                $hasPending = $tx->transferLoads->contains(fn ($load) => empty($load->transfer_shipment_id));

                return [
                    'id' => (int) $tx->id,
                    'ref_no' => (string) $tx->ref_no,
                    'hospital_name' => (string) ($tx->hospital?->hospital_name ?? '—'),
                    'car_no' => (string) ($tx->car?->car_no ?? '—'),
                    'remaining_kg' => $remainingKg,
                    'hub_received_at' => $tx->hub_received_at,
                    'has_pending' => $hasPending,
                ];
            })
            ->filter(fn (array $row) => $row['remaining_kg'] > 0 || $row['has_pending'])
            ->values();

        return view('transfer-hub.shipment-show', [
            'shipment' => $shipment,
            'canEdit' => $canEdit,
            'destinations' => $crew['destinations'],
            'drivers' => $crew['drivers'],
            'cars' => $crew['cars'],
            'addableRows' => $addableRows,
            'departureBlockers' => $shipment->status === TransferShipmentStatus::Draft ? $shipment->departureBlockers() : [],
        ]);
    }

    /**
     * หน้า "เพิ่มรายการส่งต่อ" แบบเต็มหน้า (เหมือนหน้าเพิ่มรายการเก็บขน แต่ไม่ต้องไปเก็บที่ลูกค้า)
     * เลือกโรงกำจัดปลายทางก่อน แล้วคนขับ/หัวรถ/พ่วงจะถูกกรองตามสายงานในภูมิภาคของปลายทาง
     * ศูนย์พักไม่ต้องเลือก — ดึงจากรายการที่รอส่งต่อซึ่งรับเข้าศูนย์พักไว้แล้วตั้งแต่ตอนเก็บขน
     */
    /** คนขับและรถที่ไม่ว่างในวันที่ส่งต่อ (เที่ยวที่ยังไม่ยกเลิก + รายการเก็บขน) */
    public function schedule(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Transaction::class);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'except' => ['nullable', 'integer'],
        ]);

        return response()->json($this->schedule->occupied($data['date'], isset($data['except']) ? (int) $data['except'] : null));
    }

    public function createShipmentForm(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);
        $viewer = $request->user();

        ['destinations' => $destinations, 'drivers' => $drivers, 'cars' => $cars] = $this->crewFormOptions();

        // เจ้าหน้าที่เห็นเฉพาะรายการรอส่งต่อในสายงานของตัวเอง (Super Admin เห็นทั้งหมดตามกฎเดิม)
        $backlogQuery = Transaction::query();
        $this->unifiedQuery->applyWorkRouteScope($backlogQuery, $viewer, (new Transaction)->getTable());
        $backlogTransactions = $backlogQuery
            ->with([
                'hospital:id,hospital_name',
                'car:id,car_no',
                'transferFactory:id,shot_name,full_name',
                'details' => fn ($detailQuery) => $detailQuery
                    ->select('id', 'transaction_id', 'waste_weight', 'inactive')
                    ->where('inactive', 0),
                'transferLoads' => fn ($loadQuery) => $loadQuery
                    ->select('id', 'transaction_id', 'weight_kg', 'transfer_shipment_id', 'inactive')
                    ->where('inactive', 0),
            ])
            ->where('inactive', 0)
            ->where('delivery_mode', 'via_transfer')
            ->whereNotNull('hub_received_at')
            ->whereNull('completed_at')
            ->orderBy('transfer_factory_id')
            ->orderByDesc('hub_received_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(function (Transaction $tx) {
                $manifestKg = round((float) $tx->details->sum('waste_weight'), 2);
                $loadedKg = round((float) $tx->transferLoads->sum('weight_kg'), 2);
                $pendingLoads = $tx->transferLoads->filter(fn ($load) => empty($load->transfer_shipment_id));

                return [
                    'id' => (int) $tx->id,
                    'ref_no' => $tx->ref_no,
                    'hospital_name' => $tx->hospital?->hospital_name ?? '—',
                    'hub_id' => (int) $tx->transfer_factory_id,
                    'hub_name' => $tx->transferFactory?->shot_name ?: $tx->transferFactory?->full_name ?: '—',
                    'car_no' => $tx->car?->car_no ?? '—',
                    'remaining_kg' => round(max(0, $manifestKg - $loadedKg), 2),
                    'hub_received_at' => $tx->hub_received_at,
                    'has_pending' => $pendingLoads->isNotEmpty(),
                ];
            })
            ->filter(fn (array $row) => $row['remaining_kg'] > 0 || $row['has_pending'])
            ->values();

        // ผู้ใช้ที่ถูกผูกสายงานและไม่ใช่ผู้ดูแลระบบ จะเห็นเฉพาะรายการในสายงานของตัวเอง
        $viewerScoped = $viewer !== null && ! $viewer->isAdmin() && $viewer->workRouteIds() !== [];

        return view('transfer-hub.shipment-create', compact('destinations', 'drivers', 'cars', 'backlogTransactions', 'viewerScoped'));
    }

    /**
     * ตัวเลือกโรงกำจัดปลายทาง / คนขับ / รถ พร้อมสายงาน (route_ids) สำหรับฟอร์มทีมขนส่ง
     * ใช้ร่วมหน้าเพิ่มรายการส่งต่อและโหมดแก้ไขในหน้ารายละเอียด — กรองตามสายงานของปลายทางฝั่ง client
     *
     * @return array{destinations: Collection<int, array<string, mixed>>, drivers: Collection<int, array<string, mixed>>, cars: Collection<int, array<string, mixed>>}
     */
    private function crewFormOptions(): array
    {
        $destinations = Factory::query()
            ->active()
            ->where('can_dispose', true)
            ->with(['regions:id,parent_zone_name', 'parentZone:id,parent_id,parent_zone_name'])
            ->orderBy('shot_name')
            ->get()
            ->map(fn (Factory $factory) => [
                'id' => (int) $factory->id,
                'name' => $factory->shot_name ?: $factory->full_name,
                'region_names' => $factory->regionNamesList(),
                'route_ids' => FactoryRouteScope::routeIdsForFactory($factory),
            ])
            ->values();

        $users = User::query()
            ->active()
            ->with(['departments:id,dep_id', 'workRoutes:id'])
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'uname']);
        $driverPool = $users->filter(fn (User $u) => in_array('501', $u->departmentIds(), true))->values();
        if ($driverPool->isEmpty()) {
            $driverPool = $users;
        }
        $drivers = $driverPool
            ->map(fn (User $user) => [
                'id' => (int) $user->id,
                'name' => $user->full_name ?: $user->uname,
                'route_ids' => $user->workRouteIds(),
            ])
            ->values();

        $cars = Car::query()
            ->active()
            ->excludingSentinel()
            ->with('parentZones:id')
            ->orderBy('car_no')
            ->get(['id', 'car_no', 'vehicle_kind'])
            ->map(fn (Car $car) => [
                'id' => (int) $car->id,
                'car_no' => $car->car_no,
                'vehicle_kind' => (string) $car->vehicle_kind,
                'route_ids' => $car->workRouteIds(),
            ])
            ->values();

        return compact('destinations', 'drivers', 'cars');
    }

    /** บันทึกหน้า "เพิ่มรายการส่งต่อ": สร้างรายการพร้อมรายการที่เลือกหลายรายการ แล้วไปหน้ารายละเอียด */
    public function storeShipmentWithItems(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Transaction::class);
        $data = $request->validate([
            'destination_factory_id' => ['required', 'integer', 'exists:'.(new Factory)->getTable().',id'],
            'driver_id' => ['required', 'integer', 'exists:'.(new User)->getTable().',id'],
            'head_car_id' => ['nullable', 'integer', 'exists:'.(new Car)->getTable().',id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:'.(new Car)->getTable().',id'],
            'shipment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'transaction_ids' => ['required', 'array', 'min:1'],
            'transaction_ids.*' => ['integer', 'exists:'.(new Transaction)->getTable().',id'],
        ], [
            'destination_factory_id.required' => 'กรุณาเลือกโรงกำจัดปลายทาง',
            'driver_id.required' => 'กรุณาเลือกคนขับรถ (เจ้าหน้าที่ขนส่ง)',
            'transaction_ids.required' => 'กรุณาเลือกรายการที่ต้องการส่งต่อ',
            'transaction_ids.min' => 'กรุณาเลือกรายการที่ต้องการส่งต่อ',
        ]);

        $result = $this->hub->createShipmentWithItems([
            'destination_factory_id' => (int) $data['destination_factory_id'],
            'driver_id' => (int) $data['driver_id'],
            'head_car_id' => $data['head_car_id'] ?? null,
            'trailer_car_id' => $data['trailer_car_id'] ?? null,
            'shipment_date' => $data['shipment_date'] ?? null,
            'note' => $data['note'] ?? null,
            'transaction_ids' => array_map('intval', $data['transaction_ids']),
        ], (int) $request->user()->id);

        if (! ($result['ok'] ?? false)) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()
            ->route('transfer-hub.shipments.show', $result['shipment'])
            ->with('success', $result['message']);
    }

    /** เพิ่มรายการจากคิวรอขึ้นรถหลายรายการเข้าเที่ยวนี้ */
    public function addShipmentItems(Request $request, TransferShipment $shipment): RedirectResponse
    {
        $this->authorize('viewAny', Transaction::class);
        $data = $request->validate([
            'transaction_ids' => ['required', 'array', 'min:1'],
            'transaction_ids.*' => ['integer', 'exists:'.(new Transaction)->getTable().',id'],
        ], [
            'transaction_ids.required' => 'กรุณาเลือกรายการที่ต้องการเพิ่ม',
            'transaction_ids.min' => 'กรุณาเลือกรายการที่ต้องการเพิ่ม',
        ]);

        $result = $this->hub->addBacklogTransactionsToShipment(
            $shipment,
            array_map('intval', $data['transaction_ids']),
            (int) $request->user()->id,
        );

        return back()->with(($result['ok'] ?? false) ? 'success' : 'error', $result['message']);
    }

    /**
     * คนขับทีมลาก (ทีมงานถัดไป) — ตำแหน่งพนักงานขับรถ (501)
     * ถ้ายังไม่มีผู้ใช้ตำแหน่ง 501 ในระบบ ให้เลือกจากผู้ใช้ที่ใช้งานอยู่ทั้งหมดก่อน (กันช่องเลือกว่าง)
     *
     * @return Collection<int, User>
     */
    /**
     * ค่าที่ใช้เปิด modal ส่งต่อหลายรายการค้างไว้หลังบันทึกบางส่วนไม่ผ่าน (เหลือเฉพาะรายการที่ไม่ผ่าน + เหตุผลรายแถว)
     *
     * @param  Builder<Transaction>  $backlogQuery
     * @param  Collection<int, array<string, mixed>>  $pagePayloads
     * @return array<string, mixed>|null
     */
    private function restoreBatchModal(Request $request, $backlogQuery, Collection $pagePayloads): ?array
    {
        $old = collect($request->old('items', []))->keyBy(fn ($item) => (int) ($item['transaction_id'] ?? 0));
        $errors = (array) session('forward_batch_errors', []);
        if ($old->isEmpty()) {
            return null;
        }

        $missingIds = $old->keys()->reject(fn (int $id) => $pagePayloads->has($id))->all();
        $extra = $missingIds === []
            ? collect()
            : (clone $backlogQuery)->whereIn('id', $missingIds)->get()
                ->mapWithKeys(fn (Transaction $tx) => [$tx->id => $this->forwardPayload($tx)]);

        $items = $old->map(function (array $item, int $id) use ($pagePayloads, $extra, $errors) {
            $payload = $pagePayloads->get($id) ?? $extra->get($id);
            if ($payload === null) {
                return null; // ถูกส่งต่อจนครบไปแล้วระหว่างนั้น ไม่ต้องแสดงซ้ำ
            }

            return $payload + ['weight' => (string) ($item['weight_kg'] ?? ''), 'error' => (string) ($errors[$id] ?? '')];
        })->filter()->values();

        if ($items->isEmpty()) {
            return null;
        }

        return [
            'items' => $items->all(),
            'form' => collect($request->old())->only(['transfer_factory_id', 'trailer_car_id', 'head_car_id', 'driver_id', 'destination_factory_id'])->all(),
        ];
    }

    /**
     * ข้อมูลที่ modal ส่งต่อใช้ (ปุ่มท้ายแถว + เปิดอัตโนมัติ) — รูปแบบเดียวกันทุกที่
     *
     * @return array<string, mixed>
     */
    private function forwardPayload(Transaction $tx): array
    {
        $remainingKg = $this->hub->remainingManifestKg($tx);
        $pendingLoads = $tx->transferLoads
            ->filter(fn (TransferLoad $load) => ! $load->inactive && empty($load->transfer_shipment_id))
            ->values();
        $firstPending = $pendingLoads->first();

        return [
            'id' => (int) $tx->id,
            'action' => route('transfer-hub.forward', $tx),
            'refNo' => (string) $tx->ref_no,
            'hospital' => (string) ($tx->hospital?->hospital_name ?? ''),
            'carNo' => (string) ($tx->car?->car_no ?? ''),
            'hubId' => (string) ($tx->transfer_factory_id ?? ''),
            'hubReceivedAt' => $tx->hub_received_at ? ThaiDate::shortDateTime($tx->hub_received_at) : '',
            'remainingKg' => number_format($remainingKg, 2, '.', ''),
            'weightKg' => $remainingKg > 0 ? number_format($remainingKg, 2, '.', '') : '',
            'hasPending' => $pendingLoads->isNotEmpty(),
            'pendingCarId' => $firstPending ? (string) $firstPending->loaded_onto_car_id : '',
            'pendingCarNo' => (string) ($firstPending?->loadedOntoCar?->car_no ?? ''),
            'pendingKg' => number_format((float) $pendingLoads->sum('weight_kg'), 2, '.', ''),
            'pendingText' => $pendingLoads
                ->map(fn (TransferLoad $load) => ($load->loadedOntoCar?->car_no ?? '—').' · '.number_format((float) $load->weight_kg, 2).' กก.')
                ->implode(' / '),
        ];
    }

    /**
     * เที่ยวร่างทั้งหมดสำหรับพรีวิว "เปิดเที่ยวใหม่ / รวมเข้าเที่ยวเดิม" ใน modal ส่งต่อ
     * (ใช้เงื่อนไขเดียวกับตอนบันทึก — TransferHubService::findMergeableDraft)
     *
     * @param  list<int>  $hubIds
     * @return list<array<string, mixed>>
     */
    private function mergeableDraftsForPreview(array $hubIds): array
    {
        return $this->hub->mergeableDraftsQuery()
            ->whereIn('transfer_factory_id', $hubIds)
            ->with(['driver:id,full_name,uname', 'destinationFactory:id,shot_name,full_name'])
            ->withCount('items')
            ->limit(200)
            ->get(['id', 'trip_label', 'transfer_factory_id', 'trailer_car_id', 'head_car_id', 'driver_id', 'destination_factory_id', 'manifest_total_kg'])
            ->map(fn (TransferShipment $shipment) => [
                'id' => (int) $shipment->id,
                'label' => (string) $shipment->trip_label,
                'url' => route('transfer-hub.shipments.show', $shipment),
                'hubId' => (string) $shipment->transfer_factory_id,
                'trailerCarId' => $shipment->trailer_car_id ? (string) $shipment->trailer_car_id : '',
                'headCarId' => $shipment->head_car_id ? (string) $shipment->head_car_id : '',
                'driver' => (string) ($shipment->driver?->full_name ?: $shipment->driver?->uname ?? ''),
                'destination' => (string) ($shipment->destinationFactory?->shot_name ?: $shipment->destinationFactory?->full_name ?? ''),
                'itemCount' => (int) $shipment->items_count,
                'totalKg' => number_format((float) $shipment->manifest_total_kg, 2),
            ])
            ->values()
            ->all();
    }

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

        if (! ($result['ok'] ?? false)) {
            // เปิด modal ค้างไว้พร้อมค่าที่กรอก ไม่ต้องกรอกใหม่ทั้งหมด
            return back()
                ->withInput(['forward_transaction_id' => $tx->id] + $request->except('photo'))
                ->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * ส่งต่อหลายรายการพร้อมกัน: รถ/คนขับ/ปลายทางชุดเดียว ทุกรายการเข้าเที่ยวเดียวกัน
     * บางรายการไม่ผ่านได้ — ที่ผ่านบันทึกแล้ว modal เปิดค้างเหลือเฉพาะที่ไม่ผ่านพร้อมเหตุผลรายแถว
     */
    public function forwardBatch(ForwardTransactionsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $items = collect($data['items']);
        $transactions = Transaction::query()
            ->whereIn('id', $items->pluck('transaction_id'))
            ->get()
            ->keyBy('id');

        $rejected = [];
        $allowed = [];
        foreach ($items as $item) {
            $tx = $transactions->get((int) $item['transaction_id']);
            if (! $tx || $tx->inactive || ! $request->user()->can('update', $tx)) {
                $rejected[(int) $item['transaction_id']] = $this->batchFailure($tx, 'ไม่สามารถส่งต่อรายการนี้ได้');

                continue;
            }
            $allowed[] = $tx;
        }

        $outcome = $this->hub->forwardTransactions(
            $allowed,
            $items->mapWithKeys(fn (array $item) => [(int) $item['transaction_id'] => $item['weight_kg'] ?? null])->all(),
            [
                'transfer_factory_id' => (int) $data['transfer_factory_id'],
                'head_car_id' => $data['head_car_id'] ?? null,
                'trailer_car_id' => $data['trailer_car_id'] ?? null,
                'driver_id' => $data['driver_id'] ?? null,
                'destination_factory_id' => $data['destination_factory_id'] ?? null,
            ],
            (int) $request->user()->id,
            $request->file('photo'),
        );

        $results = collect($outcome['results'])->keyBy('transaction_id')->union($rejected);
        $failed = $items->filter(fn (array $item) => ! ($results[(int) $item['transaction_id']]['ok'] ?? false));
        $succeeded = $results->where('ok', true);

        if ($failed->isEmpty()) {
            $trips = $succeeded->pluck('trip_label')->filter()->unique()->implode(', ');

            return back()->with('success', 'ส่งต่อ '.$succeeded->count().' รายการแล้ว'.($trips !== '' ? ' — เที่ยว '.$trips : ''));
        }

        $redirect = back()
            ->withInput([
                'forward_batch' => 1,
                'transfer_factory_id' => $data['transfer_factory_id'],
                'trailer_car_id' => $data['trailer_car_id'] ?? null,
                'head_car_id' => $data['head_car_id'] ?? null,
                'driver_id' => $data['driver_id'] ?? null,
                'destination_factory_id' => $data['destination_factory_id'] ?? null,
                'items' => $failed->values()->all(),
            ])
            ->with('forward_batch_errors', $failed->mapWithKeys(fn (array $item) => [
                (int) $item['transaction_id'] => $results[(int) $item['transaction_id']]['message'],
            ])->all())
            ->with('error', 'ยังไม่ผ่าน '.$failed->count().' รายการ — ดูเหตุผลในหน้าต่างส่งต่อ แก้แล้วกดส่งต่ออีกครั้ง');

        if ($succeeded->isNotEmpty()) {
            $trips = $succeeded->pluck('trip_label')->filter()->unique()->implode(', ');
            $redirect->with('success', 'ส่งต่อสำเร็จ '.$succeeded->count().' รายการ'.($trips !== '' ? ' — เที่ยว '.$trips : ''));
        }

        return $redirect;
    }

    /** @return array{transaction_id: int, ref_no: string, ok: bool, message: string, shipment_id: null, trip_label: null} */
    private function batchFailure(?Transaction $tx, string $message): array
    {
        return [
            'transaction_id' => (int) ($tx?->id ?? 0),
            'ref_no' => (string) ($tx?->ref_no ?? ''),
            'ok' => false,
            'message' => $message,
            'shipment_id' => null,
            'trip_label' => null,
        ];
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
            'shipment_date' => ['nullable', 'date'],
            'add_transaction_ids' => ['nullable', 'array', 'max:'.ForwardTransactionsRequest::MAX_ITEMS],
            'add_transaction_ids.*' => ['integer', 'distinct', 'exists:'.(new Transaction)->getTable().',id'],
            'action' => ['nullable', 'in:save,depart,arrive,complete'],
            'non_head_kg' => ['nullable', 'numeric', 'min:0'],
            'non_trailer_kg' => ['nullable', 'numeric', 'min:0'],
            'disposed_date' => ['nullable', 'date'],
        ], [
            'add_transaction_ids.max' => 'เพิ่มรายการได้ครั้งละไม่เกิน '.ForwardTransactionsRequest::MAX_ITEMS.' รายการ',
        ]);

        $actorId = (int) $request->user()->id;
        $action = $data['action'] ?? 'save';
        // ส่ง field มาแต่เว้นว่าง = ล้างค่า (0), ไม่ส่ง field = ไม่เปลี่ยน (null) — ใช้กับ หัว/พ่วง/คนขับ
        $optionalId = fn (string $key): ?int => $request->has($key) ? (int) $request->input($key) : null;
        $meta = [
            'destination_factory_id' => isset($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
            'head_car_id' => $optionalId('head_car_id'),
            'trailer_car_id' => $optionalId('trailer_car_id'),
            'driver_id' => $optionalId('driver_id'),
            'note' => $data['note'] ?? null,
        ];

        if ($action === 'depart') {
            $this->hub->updateShipmentMeta(
                $shipment,
                $actorId,
                $meta['destination_factory_id'],
                $meta['head_car_id'],
                $meta['trailer_car_id'],
                $meta['driver_id'],
                $meta['note'],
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
            if ($request->has('destination_factory_id') && empty($data['destination_factory_id'])) {
                return back()->withInput()->with('error', 'กรุณาเลือกโรงกำจัดปลายทาง');
            }

            $result = $this->hub->saveShipmentEdit(
                $shipment,
                $actorId,
                $meta + ['shipment_date' => $data['shipment_date'] ?? null],
                array_map('intval', $data['add_transaction_ids'] ?? []),
            );

            if (! ($result['ok'] ?? false)) {
                // เปิดโหมดแก้ไขค้างไว้พร้อมค่าที่กรอก
                return back()->withInput()->with('error', $result['message'])->with('shipment_edit_open', true);
            }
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
