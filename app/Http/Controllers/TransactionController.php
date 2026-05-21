<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionArchive;
use App\Models\TransactionDtl;
use App\Models\ParentZone;
use App\Models\Hospital;
use App\Models\TransactionEntryTemplate;
use App\Models\Factory;
use App\Models\WasteType;
use App\Models\User;
use App\Models\Car;
use App\Services\TransactionPerformanceService;
use App\Services\TransactionRecurrenceService;
use App\Services\TransactionUnifiedQueryService;
use App\Support\HospitalCollectionSchedule;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\NotificationController;

class TransactionController extends Controller
{
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = [
        'page', 'search', 'status', 'start_date', 'end_date',
        'hospital_id', 'factory_id', 'waste_type',
    ];

    private const LIST_SESSION_KEY = 'transactions.index.last_query';

    protected $performanceService;

    public function __construct(TransactionPerformanceService $performanceService)
    {
        $this->performanceService = $performanceService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, TransactionUnifiedQueryService $unified)
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (! $startDate) {
            $startDate = now()->format('Y-m-d');
        }
        if (! $endDate) {
            $endDate = now()->format('Y-m-d');
        }

        $indexStats = $unified->indexStats($request, $startDate, $endDate);

        $dtlTable = TransactionTables::allTransactionDtl();
        $weightSub = DB::table($dtlTable)
            ->selectRaw('transaction_id, SUM(tank_waste_weight) as dw_sum')
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->groupBy('transaction_id');

        $query = $unified->baseTableAlias('t')
            ->leftJoinSub($weightSub, 'dw', 'dw.transaction_id', '=', 't.id')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->selectRaw('t.*, h.hospital_name, f.full_name as factory_name, dw.dw_sum as details_sum_weight');

        $unified->applyIndexFilters($query, $request, $startDate, $endDate, 't');

        $transactions = $query->orderBy('t.created_at', 'desc')->paginate(15)->withQueryString();

        $wasteTypeIds = $transactions->pluck('waste_type_id')->unique()->filter()->values();
        $wasteTypesById = WasteType::whereIn('id', $wasteTypeIds)->get()->keyBy('id');
        $liveIdSet = Transaction::whereIn('id', $transactions->pluck('id'))->pluck('id')->flip();

        foreach ($transactions as $row) {
            $row->hospital = (object) ['hospital_name' => $row->hospital_name ?? null];
            $row->factory = (object) ['full_name' => $row->factory_name ?? null];
            $row->wasteType = $wasteTypesById[$row->waste_type_id] ?? null;
            $sum = (float) ($row->details_sum_weight ?? 0);
            $row->details = collect([(object) ['inactive' => 0, 'tank_waste_weight' => $sum]]);
            $row->is_archived = ! $liveIdSet->has($row->id);
        }

        $stats = $this->performanceService->getStats();
        $hospitals = $this->performanceService->getHospitals();
        $factories = $this->performanceService->getFactories();
        $wasteTypes = $this->performanceService->getWasteTypes();
        $cars = $this->performanceService->getCars();

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($transactions, $request, 'transactions.index')) {
            return $redirect;
        }

        return view('transactions.index', compact(
            'transactions',
            'stats',
            'hospitals',
            'factories',
            'wasteTypes',
            'cars',
            'startDate',
            'endDate',
            'request',
            'indexStats'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $form = $this->transactionsFormLookups();

        $factories = Factory::active()->select('id', 'full_name', 'parent_zone_id')->orderBy('full_name', 'asc')->get();

        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();

        $users = $this->usersForTransactionForm();

        $cars = Car::active()->select('id', 'car_no')->orderBy('car_no', 'asc')->get();

        return view('transactions.create', array_merge($form, compact('factories', 'wasteTypes', 'users', 'cars')));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TransactionRecurrenceService $recurrence)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'route_parent_zone_id' => 'required|exists:tb_parent_zone,id',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'time_in' => 'required|date_format:H:i',
            'time_out' => 'nullable|date_format:H:i',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
            'repeat_enabled' => 'nullable|boolean',
            'repeat_frequency' => 'nullable|required_if:repeat_enabled,1|in:daily,weekly,biweekly,monthly,flexible',
            'repeat_until' => 'nullable|required_if:repeat_enabled,1|date|after_or_equal:doc_date',
            'repeat_schedule_json' => 'nullable|string',
        ]);

        $this->assertRouteIsWorkLine((int) $request->route_parent_zone_id);
        $this->assertHospitalMatchesRoute((int) $request->route_parent_zone_id, (int) $request->hospital_id);
        $this->assertFactoryMatchesRouteRegion((int) $request->route_parent_zone_id, (int) $request->factory_id);
        $this->assertPersonnelMatchesRoute((int) $request->route_parent_zone_id, (int) $request->driver_id, 'driver_id');
        foreach ([1, 2, 3, 4, 5] as $workerSlot) {
            $workerId = (int) $request->input('worker_id'.$workerSlot, 0);
            if ($workerId > 0) {
                $this->assertPersonnelMatchesRoute(
                    (int) $request->route_parent_zone_id,
                    $workerId,
                    'worker_id'.$workerSlot
                );
            }
        }

        $hospital = Hospital::query()
            ->select('id', 'hospital_name', 'contract_end_date')
            ->findOrFail((int) $request->hospital_id);

        $occurrences = [[
            'doc_date' => $request->date('doc_date')->toDateString(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
        ]];
        $seriesId = null;

        if ($request->boolean('repeat_enabled')) {
            $repeatUntil = $request->date('repeat_until');
            $contractEnd = $hospital->contract_end_date;
            $frequency = (string) $request->repeat_frequency;

            if ($contractEnd !== null && $repeatUntil->gt($contractEnd)) {
                throw ValidationException::withMessages([
                    'repeat_until' => 'วันสิ้นสุดทำซ้ำต้องไม่เกินวันสิ้นสุดสัญญาโรงพยาบาล ('.$contractEnd->format('d/m/Y').')',
                ]);
            }

            if ($frequency === 'flexible') {
                $schedule = $recurrence->validateFlexibleSchedule($request->input('repeat_schedule_json'));
                $occurrences = $recurrence->buildOccurrencesFromFlexibleSchedule(
                    $request->date('doc_date'),
                    $repeatUntil,
                    $schedule,
                    $contractEnd,
                );
            } else {
                $docDates = $recurrence->buildDocDates(
                    $request->date('doc_date'),
                    $frequency,
                    $repeatUntil,
                    $contractEnd,
                );
                $occurrences = array_map(fn (string $docDate) => [
                    'doc_date' => $docDate,
                    'time_in' => $request->time_in,
                    'time_out' => $request->time_out,
                ], $docDates);
            }

            if ($occurrences === []) {
                throw ValidationException::withMessages([
                    'repeat_until' => 'ไม่มีวันที่เข้าเก็บขนในช่วงที่เลือก (ตรวจสอบวันที่เริ่ม ตารางวัน–เวลา และวันสิ้นสุดสัญญา)',
                ]);
            }

            if (count($occurrences) > TransactionRecurrenceService::MAX_OCCURRENCES) {
                throw ValidationException::withMessages([
                    'repeat_batch' => 'จำนวนรายการที่จะสร้างเกิน '.TransactionRecurrenceService::MAX_OCCURRENCES.' รายการ — ลดช่วงวันที่หรือเปลี่ยนความถี่',
                ]);
            }

            $seriesId = (string) Str::uuid();
        }

        $basePayload = $this->transactionPayloadFromRequest($request);
        $created = [];
        $anchorId = null;

        DB::transaction(function () use ($request, $occurrences, $seriesId, $basePayload, &$created, &$anchorId) {
            foreach ($occurrences as $index => $occurrence) {
                $row = array_merge($basePayload, [
                    'doc_date' => $occurrence['doc_date'],
                    'time_in' => $occurrence['time_in'],
                    'time_out' => $occurrence['time_out'],
                    'recurrence_series_id' => $seriesId,
                    'recurrence_index' => $index,
                    'ref_transaction_id' => $index > 0 ? $anchorId : null,
                ]);

                $transaction = Transaction::create($row);
                if ($index === 0) {
                    $anchorId = $transaction->id;
                }
                $created[] = $transaction;

                if ($index === 0 && $request->has('details') && is_array($request->details)) {
                    foreach ($request->details as $detailIndex => $detail) {
                        if (! empty($detail['waste_type_id']) && ! empty($detail['qr_id'])) {
                            TransactionDtl::create([
                                'transaction_id' => $transaction->id,
                                'seq' => $detailIndex + 1,
                                'waste_type_id' => $detail['waste_type_id'],
                                'qr_id' => $detail['qr_id'],
                                'tank_weight' => $detail['tank_weight'] ?? 0,
                                'waste_weight' => $detail['waste_weight'] ?? 0,
                                'tank_waste_weight' => ($detail['tank_weight'] ?? 0) + ($detail['waste_weight'] ?? 0),
                                'qrcode' => $detail['qrcode'] ?? null,
                                'is_scan' => $detail['is_scan'] ?? 'N',
                                'update_by' => auth()->id(),
                            ]);
                        }
                    }
                }
            }
        });

        $transaction = $created[0];
        $factory = Factory::find($transaction->factory_id);
        $count = count($created);
        $message = $count > 1
            ? "สร้างรายการล่วงหน้า {$count} รายการ (ชุดเดียวกัน) เรียบร้อยแล้ว"
            : 'เพิ่มรายการเรียบร้อยแล้ว';

        NotificationController::createGlobalNotification(
            'transaction_created',
            $count > 1 ? 'สร้างรายการล่วงหน้าหลายรอบ' : 'รายการใหม่ถูกสร้าง',
            $count > 1
                ? "สร้าง {$count} รายการจาก {$hospital->hospital_name} ถึง ".Carbon::parse($occurrences[array_key_last($occurrences)]['doc_date'])->format('d/m/Y')
                : "รายการขนส่ง #{$transaction->ref_no} จาก {$hospital->hospital_name} ไป {$factory->full_name}",
            [
                'transaction_id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'hospital_name' => $hospital->hospital_name,
                'factory_name' => $factory->full_name,
                'batch_count' => $count,
                'recurrence_series_id' => $seriesId,
            ]
        );

        return redirect()->route('transactions.index')->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionPayloadFromRequest(Request $request): array
    {
        return [
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'route_parent_zone_id' => $request->route_parent_zone_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'created_by' => auth()->id(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
        ];
    }

    /**
     * Display the specified resource.
     */
    public function show($transaction)
    {
        $id = (int) $transaction;

        $relations = [
            'hospital:id,hospital_name',
            'factory:id,full_name',
            'wasteType:id,waste_name',
            'driver:id,full_name',
            'car:id,car_no',
            'worker1:id,full_name',
            'worker2:id,full_name',
            'worker3:id,full_name',
            'worker4:id,full_name',
            'worker5:id,full_name',
            'details' => function ($query) {
                $query->select('id', 'transaction_id', 'seq', 'waste_type_id', 'qr_id',
                    'tank_weight', 'waste_weight', 'tank_waste_weight',
                    'qrcode', 'is_scan', 'inactive')
                    ->where('inactive', 0)
                    ->whereNull('delete_at')
                    ->with('wasteType:id,waste_name')
                    ->orderBy('seq');
            },
        ];

        $model = Transaction::with($relations)->find($id)
            ?? TransactionArchive::with($relations)->findOrFail($id);

        $isArchived = $model instanceof TransactionArchive;

        return view('transactions.show', compact('isArchived'))->with('transaction', $model);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        $form = $this->transactionsFormLookups();

        $factories = Factory::active()->select('id', 'full_name')->orderBy('full_name', 'asc')->get();

        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();

        $users = User::active()->select('id', 'full_name', 'user_level', 'uname', 'user_code')->orderBy('full_name', 'asc')->get();

        $cars = Car::active()->select('id', 'car_no')->orderBy('car_no', 'asc')->get();

        $transaction->loadMissing('hospital.parentZone');
        $formRouteId = old('route_parent_zone_id', $transaction->route_parent_zone_id);
        if ($formRouteId === null || $formRouteId === '') {
            $hpz = $transaction->hospital?->parentZone;
            if ($hpz && $hpz->parent_id !== null) {
                $formRouteId = $hpz->id;
            }
        }

        return view('transactions.edit', array_merge($form, compact('transaction', 'factories', 'wasteTypes', 'users', 'cars', 'formRouteId')));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'route_parent_zone_id' => 'required|exists:tb_parent_zone,id',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'time_in' => 'required|date_format:H:i',
            'time_out' => 'nullable|date_format:H:i',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
        ]);

        $this->assertRouteIsWorkLine((int) $request->route_parent_zone_id);
        $this->assertHospitalMatchesRoute((int) $request->route_parent_zone_id, (int) $request->hospital_id);

        // Check if time_out was just added (transaction completed)
        $wasCompleted = $transaction->time_out;

        $transaction->update([
            'doc_date' => $request->doc_date,
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'route_parent_zone_id' => $request->route_parent_zone_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
            'update_by' => auth()->id(),
        ]);

        // Create notification if transaction was just completed
        if (!$wasCompleted && $request->time_out) {
            $hospital = Hospital::find($transaction->hospital_id);
            $factory = Factory::find($transaction->factory_id);
            $driver = User::find($transaction->driver_id);
            
            NotificationController::createGlobalNotification(
                'transaction_completed',
                'รายการเสร็จสิ้น (Admin)',
                "รายการ #{$transaction->ref_no} จาก {$hospital->hospital_name} เสร็จสิ้นแล้ว โดย Admin",
                [
                    'transaction_id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $hospital->hospital_name,
                    'factory_name' => $factory->full_name,
                    'driver_name' => $driver->full_name,
                    'completed_at' => now()->format('Y-m-d H:i:s'),
                    'completed_by' => 'admin'
                ]
            );
        }

        return redirect()->route('transactions.index')->with('success', 'อัปเดตรายการเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Transaction $transaction): RedirectResponse|JsonResponse
    {
        $transaction->delete();

        return $this->respondAfterListMutation(
            $request,
            'transactions.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            'ลบรายการเรียบร้อยแล้ว'
        );
    }

    /**
     * Request edit approval
     */
    public function requestEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $transaction->update([
            'request_edit_by' => auth()->id(),
            'note' => $request->reason,
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'ส่งคำขอแก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Approve edit request
     */
    public function approveEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'approve_note' => 'nullable|string|max:500',
        ]);

        $transaction->update([
            'approve_edit_by' => auth()->id(),
            'note' => $request->approve_note ?? $transaction->note,
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'อนุมัติการแก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Complete edit
     */
    public function completeEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'route_parent_zone_id' => 'required|exists:tb_parent_zone,id',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'time_in' => 'required|date_format:H:i',
            'time_out' => 'nullable|date_format:H:i',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
        ]);

        $this->assertRouteIsWorkLine((int) $request->route_parent_zone_id);
        $this->assertHospitalMatchesRoute((int) $request->route_parent_zone_id, (int) $request->hospital_id);

        $transaction->update([
            'doc_date' => $request->doc_date,
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'route_parent_zone_id' => $request->route_parent_zone_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
            'edit_by' => auth()->id(),
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'แก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Add transaction detail
     */
    public function addDetail(Request $request, Transaction $transaction)
    {
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0',
            'waste_weight' => 'required|numeric|min:0',
            'qrcode' => 'nullable|string|max:50',
        ]);

        $detail = TransactionDtl::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->details()->count() + 1,
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'qrcode' => $request->qrcode,
            'is_scan' => 'N',
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'detail' => $detail,
            'message' => 'เพิ่มรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Update transaction detail
     */
    public function updateDetail(Request $request, Transaction $transaction, TransactionDtl $detail)
    {
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0',
            'waste_weight' => 'required|numeric|min:0',
            'qrcode' => 'nullable|string|max:50',
            'is_scan' => 'nullable|in:Y,N',
        ]);

        $detail->update([
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'qrcode' => $request->qrcode,
            'is_scan' => $request->is_scan ?? 'N',
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'detail' => $detail,
            'message' => 'อัปเดตรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Delete transaction detail
     */
    public function deleteDetail(Transaction $transaction, TransactionDtl $detail)
    {
        $detail->update(['delete_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'ลบรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Add signature to transaction
     */
    public function addSignature(Request $request, Transaction $transaction)
    {
        $request->validate([
            'sign_image' => 'required|string|max:25',
            'sign_name' => 'required|string|max:50',
            'latitude' => 'nullable|string|max:25',
            'longitude' => 'nullable|string|max:25',
            'chk_address' => 'nullable|string',
        ]);

        $signature = \App\Models\TransactionSign::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->signatures()->count() + 1,
            'sign_image' => $request->sign_image,
            'sign_name' => $request->sign_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'chk_address' => $request->chk_address,
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'signature' => $signature,
            'message' => 'เพิ่มลายเซ็นต์เรียบร้อยแล้ว'
        ]);
    }

    /**
     * Search for transactions (AJAX)
     */
    public function search(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $query = $request->get('q', '');
            $limit = $request->get('limit', 50);
            
            if (strlen($query) < 2) {
                return response()->json([
                    'fnsuccess' => $success,
                    'data' => [],
                    'message' => 'Query too short',
                ], 200);
            }
            
            $tbl = TransactionTables::allTransactions();
            $transactions = DB::table($tbl)
                ->select('id', 'ref_no')
                ->where('inactive', 0)
                ->where(function ($q) use ($query) {
                    $q->where('ref_no', 'LIKE', "%{$query}%")
                        ->orWhere('id', 'LIKE', "%{$query}%")
                        ->orWhereRaw("CONCAT('TN-', LPAD(id, 8, '0')) LIKE ?", ["%{$query}%"]);
                })
                ->orderBy('id', 'desc')
                ->limit($limit)
                ->get();
            
            // Transform data for frontend
            $data = $transactions->map(function($transaction) {
                $displayRefNo = $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 8, '0', STR_PAD_LEFT);
                
                return [
                    'id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'display_ref_no' => $displayRefNo,
                    'type' => 'transaction'
                ];
            });
            
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200);
    }

    /**
     * @return array{hospitals: \Illuminate\Support\Collection, parentZoneRoutes: \Illuminate\Support\Collection, scheduleTemplates: array, planTemplates: array}
     */
    private function transactionsFormLookups(): array
    {
        $hospitals = Hospital::active()
            ->select('id', 'hospital_name', 'time_in', 'time_out', 'collection_schedule', 'collection_schedule_note', 'collection_schedule_strict', 'parent_zone_id', 'contract_start_date', 'contract_end_date')
            ->with(['parentZone:id,parent_id,parent_zone_name'])
            ->orderBy('hospital_name', 'asc')
            ->get()
            ->map(function (Hospital $hospital) {
                return [
                    'id' => $hospital->id,
                    'hospital_name' => $hospital->hospital_name,
                    'time_in' => $hospital->time_in,
                    'time_out' => $hospital->time_out,
                    'collection_schedule_note' => HospitalCollectionSchedule::toDisplayText(
                        is_array($hospital->collection_schedule) ? $hospital->collection_schedule : null,
                        $hospital->collection_schedule_note
                    ),
                    'collection_schedule_strict' => (bool) $hospital->collection_schedule_strict,
                    'parent_zone_id' => $hospital->parent_zone_id,
                    'contract_start_date' => $hospital->contract_start_date?->format('Y-m-d'),
                    'contract_end_date' => $hospital->contract_end_date?->format('Y-m-d'),
                ];
            });

        $parentZoneRoutes = ParentZone::query()
            ->active()
            ->routes()
            ->with(['parentZone:id,parent_zone_name'])
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name', 'asc')
            ->get()
            ->map(function (ParentZone $z) {
                return [
                    'id' => $z->id,
                    'label' => $z->display_label,
                    'region_name' => $z->parentZone->parent_zone_name ?? '—',
                    'parent_id' => $z->parent_id,
                ];
            });

        $entryTemplates = TransactionEntryTemplate::formRowsForCreatePage();

        return [
            'hospitals' => $hospitals,
            'parentZoneRoutes' => $parentZoneRoutes,
            'scheduleTemplates' => $entryTemplates['schedule'],
            'planTemplates' => $entryTemplates['plan'],
        ];
    }

    private function assertRouteIsWorkLine(int $routeParentZoneId): void
    {
        $zone = ParentZone::query()->active()->find($routeParentZoneId);
        if (! $zone || $zone->parent_id === null) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค) ไม่ใช่เฉพาะภูมิภาค',
            ]);
        }
    }

    private function assertHospitalMatchesRoute(int $routeParentZoneId, int $hospitalId): void
    {
        $route = ParentZone::query()->active()->find($routeParentZoneId);
        if (! $route) {
            return;
        }
        $regionId = (int) $route->parent_id;
        $hospital = Hospital::query()->active()->find($hospitalId);
        if (! $hospital) {
            return;
        }
        $hid = (int) $hospital->parent_zone_id;
        $ok = $hid === (int) $route->id || ($regionId > 0 && $hid === $regionId);
        if (! $ok) {
            throw ValidationException::withMessages([
                'hospital_id' => 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานหรือภูมิภาคของสายนี้',
            ]);
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function usersForTransactionForm()
    {
        return User::active()
            ->select('id', 'full_name', 'user_level', 'uname', 'user_code')
            ->with(['workRoutes:id'])
            ->orderBy('full_name', 'asc')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'user_level' => $user->user_level,
                'uname' => $user->uname,
                'user_code' => $user->user_code,
                'work_route_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            ]);
    }

    private function assertPersonnelMatchesRoute(int $routeParentZoneId, int $userId, string $field = 'driver_id'): void
    {
        $user = User::query()->active()->with(['workRoutes:id'])->find($userId);
        if (! $user) {
            return;
        }
        $routeIds = $user->workRouteIds();
        if ($routeIds === []) {
            return;
        }
        if (! in_array($routeParentZoneId, $routeIds, true)) {
            throw ValidationException::withMessages([
                $field => 'บุคลากรที่เลือกไม่ได้อยู่ในสายงานนี้',
            ]);
        }
    }

    private function assertFactoryMatchesRouteRegion(int $routeParentZoneId, int $factoryId): void
    {
        $route = ParentZone::query()->active()->find($routeParentZoneId);
        if (! $route || $route->parent_id === null) {
            return;
        }
        $regionId = (int) $route->parent_id;
        $factory = Factory::query()->active()->find($factoryId);
        if (! $factory) {
            return;
        }
        if ((int) $factory->parent_zone_id !== $regionId) {
            throw ValidationException::withMessages([
                'factory_id' => 'โรงกำจัดที่เลือกไม่อยู่ในภูมิภาคของสายงานนี้',
            ]);
        }
    }
}
