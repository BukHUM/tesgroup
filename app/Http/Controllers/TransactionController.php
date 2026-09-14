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
use App\Models\HospitalContract;
use App\Models\Factory;
use App\Models\WasteType;
use App\Models\User;
use App\Models\Car;
use App\Services\TransactionPerformanceService;
use App\Services\TransactionFactorySelectionService;
use App\Services\TransactionIndexRowHydrator;
use App\Services\TransactionRecurrenceService;
use App\Services\TransactionRecurrenceSeriesService;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\TransactionSeriesUpdateService;
use App\Services\HospitalFactoryMappingService;
use App\Services\TransactionDailyCrewService;
use App\Services\TransactionDailyHospitalBlockService;
use App\Services\TransactionDailyPersonnelBlockService;
use App\Services\TransactionPersonnelService;
use App\Support\TransactionPersonnelPayload;
use App\Models\TransactionWorker;
use App\Services\TransactionEditHistoryService;
use App\Services\TransactionBacklogResolutionService;
use App\Services\TransactionBulkStatusService;
use App\Services\TransactionTankService;
use App\Services\TransactionUnifiedQueryService;
use App\Support\TransactionBacklogScope;
use App\Support\TransactionBulkStatus;
use App\Support\HospitalCollectionSchedule;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionShowParentZoneHydrator;
use App\Support\TransactionRefNo;
use App\Support\TransactionTables;
use App\Support\SchemaCache;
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
        'hospital_id', 'factory_id', 'waste_type', 'route_parent_zone_id',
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

        $indexTable = $unified->resolveIndexTable($request, $startDate, $endDate);
        $query = $unified->indexTableAlias($request, $startDate, $endDate, 't')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->selectRaw('t.*, h.hospital_name, h.parent_zone_id as hospital_parent_zone_id, f.full_name as factory_name');

        $unified->applyIndexFilters($query, $request, $startDate, $endDate, 't');

        $transactions = $query->orderBy('t.created_at', 'desc')->paginate(15)->withQueryString();

        $liveOnly = $indexTable === TransactionTables::liveTransactions();
        app(TransactionIndexRowHydrator::class)->hydrate($transactions, $liveOnly);

        $hospitals = $this->performanceService->getHospitals();
        $factories = $this->performanceService->getFactories();
        $wasteTypes = $this->performanceService->getWasteTypes();

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($transactions, $request, 'transactions.index')) {
            return $redirect;
        }

        return view('transactions.index', compact(
            'transactions',
            'hospitals',
            'factories',
            'wasteTypes',
            'startDate',
            'endDate',
            'request',
            'indexStats'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $form = $this->transactionsFormLookups();

        $factories = $this->factoriesForTransactionForm();

        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();

        $users = $this->usersForTransactionForm();

        $cars = $this->carsForTransactionForm();

        $prefillHospitalId = null;
        $formRouteId = null;
        if ($request->filled('hospital_id')) {
            $hospital = Hospital::with('parentZone')->find($request->input('hospital_id'));
            if ($hospital) {
                $prefillHospitalId = $hospital->id;
                $parentZone = $hospital->parentZone;
                if ($parentZone && $parentZone->parent_id !== null) {
                    $formRouteId = $parentZone->id;
                }
            }
        }

        return view('transactions.create', array_merge($form, compact(
            'factories',
            'wasteTypes',
            'users',
            'cars',
            'prefillHospitalId',
            'formRouteId',
        )));
    }

    /**
     * ชุดพนักงาน+รถของคนขับในวันเดียวกัน (สำหรับฟอร์มเพิ่ม/แก้ไขรายการ)
     */
    public function dayCrewLookup(Request $request): JsonResponse
    {
        $request->validate([
            'driver_id' => 'required|integer|min:1',
            'doc_date' => 'required|date',
            'trip_no' => 'nullable|integer|min:'.Transaction::TRIP_NO_MIN.'|max:'.Transaction::TRIP_NO_MAX,
            'exclude_transaction_id' => 'nullable|integer|min:1',
        ]);

        $driverId = (int) $request->driver_id;
        $docDate = $request->date('doc_date')->toDateString();
        $tripNo = Transaction::normalizeTripNo($request->input('trip_no', Transaction::TRIP_NO_MIN));
        $excludeId = $request->filled('exclude_transaction_id')
            ? (int) $request->exclude_transaction_id
            : null;

        $service = app(TransactionDailyCrewService::class);
        $crew = $service->resolve($driverId, $docDate, $excludeId, $tripNo);
        $otherTrips = $service->otherTripsForDriverDate($driverId, $docDate, $tripNo, $excludeId);

        if ($crew === null) {
            return response()->json([
                'locked' => false,
                'trip_no' => $tripNo,
                'other_trips' => $otherTrips,
                'blocked_car_ids' => $service->carIdsBlockedForDate($docDate, $excludeId, $driverId),
            ]);
        }

        return response()->json(array_merge($crew, [
            'other_trips' => $otherTrips,
            'blocked_car_ids' => $service->carIdsBlockedForDate($docDate, $excludeId, $driverId),
        ]));
    }

    /**
     * โรงพยาบาลที่มีรายการเก็บขนในวันเดียวกันแล้ว (สำหรับฟอร์มเพิ่มรายการ)
     */
    public function dayHospitalsLookup(Request $request): JsonResponse
    {
        $request->validate([
            'doc_date' => 'required|date',
            'exclude_transaction_id' => 'nullable|integer|min:1',
        ]);

        $docDate = $request->date('doc_date')->toDateString();
        $excludeId = $request->filled('exclude_transaction_id')
            ? (int) $request->exclude_transaction_id
            : null;

        $blockedIds = app(TransactionDailyHospitalBlockService::class)
            ->hospitalIdsWithActiveJobOnDate($docDate, $excludeId);

        return response()->json([
            'blocked_hospital_ids' => $blockedIds,
        ]);
    }

    /**
     * บุคลากรที่ถูกมอบหมายในรายการอื่นวันเดียวกันแล้ว (สำหรับฟอร์มเพิ่ม/แก้ไขรายการ)
     */
    public function dayPersonnelLookup(Request $request): JsonResponse
    {
        $request->validate([
            'doc_date' => 'required|date',
            'exclude_transaction_id' => 'nullable|integer|min:1',
            'exclude_transaction_ids' => 'nullable|array',
            'exclude_transaction_ids.*' => 'integer|min:1',
        ]);

        $docDate = $request->date('doc_date')->toDateString();
        $excludeIds = array_map('intval', $request->input('exclude_transaction_ids', []));
        if ($request->filled('exclude_transaction_id')) {
            $excludeIds[] = (int) $request->exclude_transaction_id;
        }
        $excludeIds = array_values(array_unique(array_filter($excludeIds, fn (int $id) => $id > 0)));

        $service = app(TransactionDailyPersonnelBlockService::class);
        $assignments = $service->assignmentMapOnDate($docDate, $excludeIds);

        return response()->json([
            'blocked_user_ids' => array_map('intval', array_keys($assignments)),
            'assignments' => $assignments,
        ]);
    }

    /**
     * รายชื่อบุคลากรสำหรับฟอร์มรายการเก็บขน (รีเฟรชหลังเพิ่งเพิ่ม/ผูกสายงาน โดยไม่ต้อง reload หน้า)
     */
    public function personnelDirectoryLookup(Request $request): JsonResponse
    {
        $request->validate([
            'route_parent_zone_id' => 'nullable|integer|exists:tb_parent_zone,id',
        ]);

        $users = $this->usersForTransactionForm();
        if ($request->filled('route_parent_zone_id')) {
            $routeId = (int) $request->input('route_parent_zone_id');
            $users = $users
                ->filter(fn (array $user) => in_array($routeId, $user['work_route_ids'], true))
                ->values();
        }

        return response()->json([
            'users' => $users->values()->all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TransactionRecurrenceService $recurrence, TransactionRecurrenceSeriesService $seriesService)
    {
        $request->validate([
            'doc_date' => 'required|date|after_or_equal:today',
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
            'collection_schedule_strict' => ['nullable', 'boolean'],
            'trip_no' => 'nullable|integer|min:'.Transaction::TRIP_NO_MIN.'|max:'.Transaction::TRIP_NO_MAX,
            'allow_portal_defer' => 'nullable|boolean',
        ]);

        $this->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id
        );
        if ($request->filled('car_id') && (int) $request->car_id > 0) {
            $this->assertCarMatchesRoute((int) $request->route_parent_zone_id, (int) $request->car_id);
        }
        $this->assertDistinctWorkerSlots($request);
        $this->assertDailyCrewConsistency($request);
        $this->assertPersonnelOnRequestRoute($request);

        $hospital = Hospital::query()
            ->select('id', 'hospital_name', 'contract_end_date', 'collection_schedule_strict')
            ->findOrFail((int) $request->hospital_id);

        $occurrences = [[
            'doc_date' => $request->date('doc_date')->toDateString(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
        ]];
        $seriesId = null;
        $repeatFrequency = null;
        $flexSchedule = null;
        $repeatUntilDate = null;

        if ($request->boolean('repeat_enabled')) {
            $repeatUntil = $request->date('repeat_until');
            $repeatUntilDate = $repeatUntil;
            $contractEnd = $hospital->contract_end_date;
            $frequency = (string) $request->repeat_frequency;
            $repeatFrequency = $frequency;

            if ($contractEnd !== null && $repeatUntil->gt($contractEnd)) {
                throw ValidationException::withMessages([
                    'repeat_until' => 'วันสิ้นสุดทำซ้ำต้องไม่เกินวันสิ้นสุดสัญญาโรงพยาบาล ('.$contractEnd->format('d/m/Y').')',
                ]);
            }

            if ($frequency === 'flexible') {
                $schedule = $recurrence->validateFlexibleSchedule($request->input('repeat_schedule_json'));
                $flexSchedule = $schedule;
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

        $this->assertHospitalAvailableForDates(
            (int) $request->hospital_id,
            array_column($occurrences, 'doc_date'),
        );
        $this->assertUniquePersonnelPerDateInBatch($occurrences);
        $this->assertPersonnelAvailableForDates($request, array_column($occurrences, 'doc_date'));

        $basePayload = $this->transactionPayloadFromRequest($request);
        $created = [];
        $anchorId = null;

        DB::transaction(function () use (
            $request, $occurrences, $seriesId, $basePayload, $repeatFrequency, $flexSchedule,
            $repeatUntilDate, $hospital, $seriesService, &$created, &$anchorId
        ) {
            $this->syncHospitalCollectionScheduleStrictFromForm($request, $hospital);

            foreach ($occurrences as $index => $occurrence) {
                $row = array_merge($basePayload, [
                    'doc_date' => $occurrence['doc_date'],
                    'time_in' => $occurrence['time_in'],
                    'time_out' => $occurrence['time_out'],
                    'recurrence_series_id' => $seriesId,
                    'recurrence_index' => $index,
                    'recurrence_overridden' => false,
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
                                'is_scan' => $detail['is_scan'] ?? 'N',
                                'update_by' => auth()->id(),
                            ]);
                        }
                    }
                }
            }

            if ($seriesId && $repeatFrequency && $repeatUntilDate && $anchorId) {
                $seriesService->createMetadata(
                    $seriesId,
                    (int) $request->hospital_id,
                    (int) $request->factory_id,
                    (int) $request->route_parent_zone_id,
                    $repeatFrequency,
                    $flexSchedule,
                    $request->date('doc_date'),
                    $repeatUntilDate,
                    count($occurrences),
                    (int) $anchorId,
                    (int) auth()->id(),
                );
            }
        });

        $tankService = app(TransactionTankService::class);
        $personnelService = app(TransactionPersonnelService::class);
        $personnelPayload = TransactionPersonnelPayload::fromRequest($request);
        $wasteTypeId = (int) $request->waste_type_id;
        foreach ($created as $tx) {
            $tankService->afterSave($tx, null, $wasteTypeId);
            $personnelService->afterSave($tx, $personnelPayload);
        }

        $transaction = $created[0];
        $factory = Factory::find($transaction->factory_id);
        $count = count($created);
        $message = $count > 1
            ? "สร้างรายการล่วงหน้า {$count} รายการ (ชุดเดียวกัน) เรียบร้อยแล้ว"
            : 'เพิ่มรายการเรียบร้อยแล้ว';

        app(\App\Services\NotificationDispatcherService::class)->dispatch(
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
            ],
        );

        return $this->redirectAfterFormSave(
            $request,
            $this->transactionFormReturnRoutes(),
            $this->relativeRoute('transactions.show', $transaction),
            $message
        );
    }

    private function lockTransactionHospitalOnEdit(Request $request, Transaction $transaction): void
    {
        $request->merge(['hospital_id' => $transaction->hospital_id]);
    }

    private function syncHospitalCollectionScheduleStrictFromForm(Request $request, Hospital $hospital): void
    {
        if ($hospital->collection_schedule_strict || ! $request->boolean('collection_schedule_strict')) {
            return;
        }

        $hospital->update([
            'collection_schedule_strict' => true,
            'update_by' => auth()->id(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function transactionFormReturnRoutes(): array
    {
        return [
            'transactions.index',
            'transactions.show',
            'transactions.edit',
            'transactions.create',
            'hospitals.collection-jobs',
            'hospitals.show',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionPayloadFromRequest(Request $request): array
    {
        $payload = [
            'ref_no' => null,
            'hospital_id' => $request->hospital_id,
            'route_parent_zone_id' => $request->route_parent_zone_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'car_id' => Car::resolveTransactionCarId($request->input('car_id')),
            'waste_type_id' => $request->waste_type_id,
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

        if (SchemaCache::hasColumn('tb_transaction', 'allow_portal_defer')) {
            $allowDefer = $request->boolean('allow_portal_defer');
            $payload['allow_portal_defer'] = $allowDefer ? 1 : 0;
            if ($allowDefer) {
                $payload['allow_portal_defer_by'] = auth()->id();
                $payload['allow_portal_defer_at'] = now();
            } else {
                $payload['allow_portal_defer_by'] = null;
                $payload['allow_portal_defer_at'] = null;
            }
        }

        if (Transaction::hasTripNoColumn()) {
            $payload['trip_no'] = Transaction::normalizeTripNo(
                $request->input('trip_no', Transaction::TRIP_NO_MIN)
            );
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionUpdatePayloadFromRequest(Request $request): array
    {
        $payload = array_merge($this->transactionPayloadFromRequest($request), [
            'doc_date' => $request->doc_date,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
        ]);

        unset($payload['ref_no'], $payload['created_by']);

        return $payload;
    }

    /**
     * Display the specified resource.
     */
    public function show($transaction)
    {
        $id = (int) $transaction;

        // Skip eager-loading `driver` — TransactionPersonnelService resolves from
        // transactionWorkers.user (same rows) and avoids a duplicate tb_user query.
        // Eager-load signatures so the blade does not lazy-query tb_transaction_sign.
        $relations = [
            'hospital:id,hospital_name,parent_zone_id',
            'factory:id,full_name',
            'wasteType:id,waste_name',
            'car:id,car_no',
            'transactionWorkers' => fn ($query) => $query
                ->where('inactive', 0)
                ->with('user:id,full_name,uname,user_code'),
            'details' => function ($query) {
                // Do not eager-load details.wasteType here — show UI only uses
                // $transaction->wasteType; nested load duplicates the same whereIn query.
                $query->select('id', 'transaction_id', 'seq', 'waste_type_id', 'qr_id',
                    'tank_weight', 'waste_weight', 'tank_waste_weight',
                    'is_scan', 'inactive')
                    ->where('inactive', 0)
                    ->whereNull('delete_at')
                    ->with([
                        'tank:id,qrcode,tank_code',
                    ])
                    ->orderBy('seq');
            },
            'signatures',
            'collectionSatisfaction',
        ];

        $model = Transaction::with($relations)->find($id)
            ?? TransactionArchive::with($relations)->findOrFail($id);

        if ($model instanceof Transaction) {
            TransactionShowParentZoneHydrator::hydrate($model);
            $weighComplete = \App\Support\FactoryVisitWeighing::completeTransactionIdSet([(int) $model->id]);
            $model->factory_weighing_complete = isset($weighComplete[(int) $model->id]);
        }

        $isArchived = $model instanceof TransactionArchive;

        $seriesContext = $model instanceof Transaction
            ? app(TransactionRecurrenceSeriesService::class)->contextForTransaction($model)
            : [
                'series' => null,
                'siblings' => collect(),
                'stats' => ['total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'editable' => 0],
                'can_extend' => false,
                'extend_hint' => null,
            ];

        $resolutionEvents = app(CustomerPortalQueryService::class)
            ->resolutionEventsForTransaction((int) $model->id);

        $editHistoryEvents = app(TransactionEditHistoryService::class)
            ->eventsForTransaction((int) $model->id, 30);

        $personnel = app(TransactionPersonnelService::class);
        $resolvedDriver = $personnel->resolveDriverUser($model);
        $collectionWorkers = $personnel->resolveWorkerUsers($model);

        // Add Detail modal on show has no UI trigger — skip WasteType::active() scan.
        $wasteTypes = collect();

        return view('transactions.show', compact(
            'isArchived',
            'seriesContext',
            'resolutionEvents',
            'editHistoryEvents',
            'resolvedDriver',
            'collectionWorkers',
            'wasteTypes',
        ))->with('transaction', $model);
    }

    /**
     * หน้าจัดการชุดรายการล่วงหน้า
     */
    public function recurrenceSeries(string $seriesId)
    {
        $anchor = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->orderBy('recurrence_index')
            ->firstOrFail();

        return redirect()->route('hospitals.collection-jobs', array_filter([
            'hospital' => $anchor->hospital_id,
            'series_id' => $seriesId,
            'anchor' => request()->integer('anchor') ?: $anchor->id,
        ]));
    }

    /**
     * ขยายชุดล่วงหน้า — สร้างรายการเพิ่มจนถึง repeat_until
     */
    public function extendRecurrenceSeries(
        Request $request,
        string $seriesId,
        TransactionRecurrenceSeriesService $seriesService,
        TransactionRecurrenceService $recurrence,
    ): RedirectResponse {
        $result = $seriesService->extend($seriesId, $recurrence);

        $anchor = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->orderBy('recurrence_index')
            ->first();

        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeModuleReturnUrl($returnTo, 'hospitals.collection-jobs')) {
            return redirect()->to($this->relativeApplicationUrl($returnTo))
                ->with($result['created_count'] > 0 ? 'success' : 'info', $result['message']);
        }

        return redirect()->route('hospitals.collection-jobs', array_filter([
            'hospital' => $anchor?->hospital_id,
            'series_id' => $seriesId,
            'anchor' => $anchor?->id,
        ]))->with($result['created_count'] > 0 ? 'success' : 'info', $result['message']);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        if (! TransactionEditEligibility::canEdit($transaction)) {
            return redirect()
                ->route('transactions.show', $transaction)
                ->with('error', TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถแก้ไขรายการนี้ได้');
        }

        $form = $this->transactionsFormLookups();

        $factories = $this->factoriesForTransactionForm();

        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();

        $users = $this->usersForTransactionForm();

        $cars = $this->carsForTransactionForm();

        $transaction->loadMissing('hospital.parentZone');
        $formRouteId = old('route_parent_zone_id', $transaction->route_parent_zone_id);
        if ($formRouteId === null || $formRouteId === '') {
            $hpz = $transaction->hospital?->parentZone;
            if ($hpz && $hpz->parent_id !== null) {
                $formRouteId = $hpz->id;
            }
        }

        $seriesSummary = TransactionEditEligibility::seriesSummary($transaction);

        return view('transactions.edit', array_merge($form, compact(
            'transaction',
            'factories',
            'wasteTypes',
            'users',
            'cars',
            'formRouteId',
            'seriesSummary',
        )));
    }

    /**
     * Preview how many series rows would be updated for a given edit scope.
     */
    public function seriesEditPreview(Request $request, Transaction $transaction, TransactionSeriesUpdateService $seriesUpdate): JsonResponse
    {
        $request->validate([
            'scope' => 'nullable|in:single,this_and_following',
        ]);

        if (! TransactionEditEligibility::canEdit($transaction)) {
            return response()->json([
                'message' => TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถแก้ไขรายการนี้ได้',
            ], 422);
        }

        return response()->json(
            $seriesUpdate->preview($transaction, (string) $request->input('scope', 'single'))
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction, TransactionSeriesUpdateService $seriesUpdate)
    {
        if (! TransactionEditEligibility::canEdit($transaction)) {
            throw ValidationException::withMessages([
                'edit' => TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถแก้ไขรายการนี้ได้',
            ]);
        }

        $this->lockTransactionHospitalOnEdit($request, $transaction);

        $request->validate([
            'doc_date' => 'required|date|after_or_equal:today',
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
            'edit_scope' => 'nullable|in:single,this_and_following',
            'collection_schedule_strict' => ['nullable', 'boolean'],
            'trip_no' => 'nullable|integer|min:'.Transaction::TRIP_NO_MIN.'|max:'.Transaction::TRIP_NO_MAX,
            'allow_portal_defer' => 'nullable|boolean',
        ]);

        $this->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id
        );
        $this->assertHospitalAvailableForDates(
            (int) $request->hospital_id,
            [$request->date('doc_date')->toDateString()],
            (int) $transaction->id,
        );
        if ($request->filled('car_id') && (int) $request->car_id > 0) {
            $this->assertCarMatchesRoute((int) $request->route_parent_zone_id, (int) $request->car_id);
        }
        $this->assertDistinctWorkerSlots($request);
        $this->assertDailyCrewConsistency($request, (int) $transaction->id);
        $this->assertPersonnelAvailableForDates(
            $request,
            [$request->date('doc_date')->toDateString()],
            $this->excludeTransactionIdsForPersonnelCheck($request, $transaction),
        );
        $this->assertPersonnelOnRequestRoute($request);

        $scope = (string) $request->input('edit_scope', 'single');
        $payload = $this->transactionUpdatePayloadFromRequest($request);
        $hospital = Hospital::query()
            ->select('id', 'collection_schedule_strict')
            ->findOrFail((int) $request->hospital_id);
        $this->syncHospitalCollectionScheduleStrictFromForm($request, $hospital);
        $result = $seriesUpdate->apply(
            $transaction,
            $scope,
            array_merge($payload, TransactionPersonnelPayload::fromRequest($request)),
            (int) auth()->id(),
        );

        app(TransactionTankService::class)->afterSave(
            $transaction->fresh(),
            null,
            (int) $request->waste_type_id,
        );

        if ($result['updated_count'] === 0) {
            throw ValidationException::withMessages([
                'edit_scope' => 'ไม่มีรายการที่แก้ไขได้ในขอบเขตที่เลือก',
            ]);
        }

        $message = $result['updated_count'] > 1
            ? "อัปเดต {$result['updated_count']} รายการในชุดล่วงหน้าเรียบร้อยแล้ว"
            : 'อัปเดตรายการเรียบร้อยแล้ว';

        if ($result['skipped_count'] > 0) {
            $message .= " (ข้าม {$result['skipped_count']} รายการที่แก้ไขไม่ได้)";
        }

        return $this->redirectAfterFormSave(
            $request,
            $this->transactionFormReturnRoutes(),
            $this->relativeRoute('transactions.show', $transaction->fresh()),
            $message
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Transaction $transaction, TransactionSeriesUpdateService $seriesUpdate): RedirectResponse|JsonResponse
    {
        $scope = $this->normalizeDeleteScope((string) $request->input('delete_scope', 'single'), $transaction);

        if ($scope !== 'entire_series' && ! TransactionEditEligibility::canDelete($transaction)) {
            $message = TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถลบรายการนี้ได้';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()
                ->back()
                ->with('error', $message);
        }

        $targets = TransactionEditEligibility::seriesCandidates($transaction, $scope);
        $result = $seriesUpdate->deleteTargets($targets);

        if ($result['deleted_count'] === 0) {
            $message = 'ไม่มีรายการที่ลบได้ในขอบเขตที่เลือก';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = $result['deleted_count'] > 1
            ? "ลบ {$result['deleted_count']} รายการในชุดล่วงหน้าเรียบร้อยแล้ว"
            : 'ลบรายการเรียบร้อยแล้ว';

        if ($result['skipped_count'] > 0) {
            $message .= " (ข้าม {$result['skipped_count']} รายการที่ลบไม่ได้)";
        }

        return $this->respondAfterListMutation(
            $request,
            'transactions.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            $message
        );
    }

    /**
     * ขั้นที่ 1 — เริ่มเดินทาง (ทดสอบจากเว็บ) → LINE + ลิงก์ติดตาม
     */
    public function startDeparture(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($denied = $this->denyUnlessWebCollectionStatusAdmin($transaction)) {
            return $denied;
        }

        if ((int) $transaction->inactive === 1) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'ไม่สามารถดำเนินการรายการที่ถูกยกเลิกได้', 'error');
        }

        if ($transaction->departure_started_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'เริ่มเดินทางแล้ว', 'error');
        }

        if ($transaction->checked_in_at || $transaction->completed_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'รายการนี้ดำเนินการไปแล้ว', 'error');
        }

        $transaction->loadMissing('hospital');
        $nextHospitalId = $transaction->next_hospital_id ?? $transaction->hospital_id;

        $channelSettings = app(\App\Services\ChannelSettingsService::class);
        $testLat = $channelSettings->get('line', 'web_test_driver_lat');
        $testLng = $channelSettings->get('line', 'web_test_driver_lng');
        $driverLat = is_numeric($testLat) ? (float) $testLat : null;
        $driverLng = is_numeric($testLng) ? (float) $testLng : null;

        $lineService = app(\App\Services\LineCollectionNotificationService::class);
        $result = $lineService->startDeparture(
            $transaction,
            $nextHospitalId ? (int) $nextHospitalId : null,
            $driverLat,
            $driverLng,
        );

        if ($driverLat !== null && $driverLng !== null) {
            $lineService->reportLocation($transaction->fresh(), $driverLat, $driverLng);
        }

        $message = $result['fnsuccess'] === 'true'
            ? ($result['message'] ?? 'บันทึกการเดินทางแล้ว')
            : ($result['message'] ?? 'ไม่สำเร็จ');

        if (($result['line_sent'] ?? false) && ! empty($result['track_url'])) {
            $message .= ' · ส่ง LINE และลิงก์ติดตามแล้ว';
        } elseif ($result['fnsuccess'] === 'true') {
            $message .= ' · (LINE อาจยังไม่ส่ง — ตรวจผู้รับ/การตั้งค่า รพ.)';
        }

        if ($driverLat !== null && $driverLng !== null) {
            $message .= sprintf(' · พิกัดทดสอบ %.7f,%.7f', $driverLat, $driverLng);
        }

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            $message,
            $result['fnsuccess'] === 'true' ? 'success' : 'error'
        );
    }

    /**
     * ขั้นที่ 2 — เช็คอิน (ถึงหน้างาน)
     */
    public function checkIn(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($denied = $this->denyUnlessWebCollectionStatusAdmin($transaction)) {
            return $denied;
        }

        if ((int) $transaction->inactive === 1) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'ไม่สามารถเช็คอินรายการที่ถูกยกเลิกได้', 'error');
        }

        if (! $transaction->departure_started_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'กรุณากด «กำลังเดินทาง» ก่อนเช็คอิน', 'error');
        }

        if ($transaction->checked_in_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'รายการนี้เช็คอินแล้ว', 'error');
        }

        if ($transaction->completed_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'รายการนี้เสร็จสิ้นแล้ว ไม่สามารถเช็คอินได้', 'error');
        }

        $docDate = Carbon::parse($transaction->doc_date)->startOfDay();
        if ($docDate->gt(now()->startOfDay())) {
            return $this->redirectAfterTransactionCollectionAction(
                $transaction,
                'ยังไม่ถึงวันเก็บขน (doc_date: '.$docDate->format('d/m/Y').')',
                'error'
            );
        }

        $result = app(\App\Services\TransactionCollectionStatusService::class)->checkIn(
            $transaction,
            null,
            null,
            null,
            auth()->id(),
        );

        if ($result['fnsuccess'] !== 'true') {
            return $this->redirectAfterTransactionCollectionAction($transaction, $result['message'], 'error');
        }

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            'บันทึกเช็คอิน (ถึงหน้างาน) เรียบร้อยแล้ว'
        );
    }

    /**
     * ขั้นที่ 3 — เช็คเอาท์จากโรงพยาบาล (ทดสอบจากเว็บ)
     */
    public function hospitalCheckOut(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($denied = $this->denyUnlessWebCollectionStatusAdmin($transaction)) {
            return $denied;
        }

        if ((int) $transaction->inactive === 1) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'ไม่สามารถบันทึกรายการที่ถูกยกเลิกได้', 'error');
        }

        if (! $transaction->checked_in_at) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'กรุณาเช็คอินก่อนเช็คเอาท์', 'error');
        }

        $weightMax = TransactionDtl::WEIGHT_MAX_KG;
        $request->validate([
            'details' => 'nullable|array|min:1',
            'details.*.qrcode' => 'nullable|string|max:50',
            'details.*.tank_weight' => 'required_with:details|numeric|min:0|max:'.$weightMax,
            'details.*.waste_weight' => 'required_with:details|numeric|min:0|max:'.$weightMax,
            'tank_weight' => 'nullable|numeric|min:0|max:'.$weightMax,
            'waste_weight' => 'nullable|numeric|min:0|max:'.$weightMax,
        ], [
            'details.*.tank_weight.max' => 'น้ำหนักถังต้องไม่เกิน :max กิโลกรัม',
            'details.*.waste_weight.max' => 'น้ำหนักมูลฝอยต้องไม่เกิน :max กิโลกรัม',
            'tank_weight.max' => 'น้ำหนักถังต้องไม่เกิน :max กิโลกรัม',
            'waste_weight.max' => 'น้ำหนักมูลฝอยต้องไม่เกิน :max กิโลกรัม',
        ]);

        $detailRows = null;
        if ($request->has('details') && is_array($request->input('details'))) {
            $detailRows = array_values(array_filter(
                $request->input('details'),
                fn ($row) => is_array($row)
                    && (($row['tank_weight'] ?? '') !== '' || ($row['waste_weight'] ?? '') !== ''),
            ));
            if ($detailRows === []) {
                return $this->redirectAfterTransactionCollectionAction($transaction, 'กรุณาระบุรายละเอียดถังอย่างน้อย 1 รายการ', 'error');
            }
        } elseif ($request->has('tank_weight') && $request->has('waste_weight')) {
            $detailRows = [[
                'qrcode' => null,
                'tank_weight' => (float) $request->input('tank_weight'),
                'waste_weight' => (float) $request->input('waste_weight'),
            ]];
        }

        $result = app(\App\Services\TransactionCollectionStatusService::class)->checkOutHospital(
            $transaction,
            auth()->id(),
            $detailRows,
            bypassFieldRequirements: \App\Support\TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user()),
        );

        $message = $result['fnsuccess'] === 'true'
            ? ($result['message'] ?? 'บันทึกเช็คเอาท์จากโรงพยาบาลแล้ว')
            : ($result['message'] ?? 'บันทึกไม่สำเร็จ');

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            $message,
            $result['fnsuccess'] === 'true' ? 'success' : 'error'
        );
    }

    /**
     * ขั้นที่ 4 — รับมอบที่ศูนย์กำจัด (ทดสอบจากเว็บ / แทนลายเซ็น fac)
     */
    public function factoryComplete(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($denied = $this->denyUnlessWebFactoryCollectionAction($transaction)) {
            return $denied;
        }

        if ((int) $transaction->inactive === 1) {
            return $this->redirectAfterTransactionCollectionAction($transaction, 'ไม่สามารถบันทึกรายการที่ถูกยกเลิกได้', 'error');
        }

        $request->validate([
            'details' => 'nullable|array|min:1',
            'details.*.qrcode' => 'nullable|string|max:50',
            'details.*.gross_weight' => 'required_with:details|numeric|min:0.01',
        ]);

        $detailRows = null;
        if ($request->has('details') && is_array($request->input('details'))) {
            $detailRows = array_values(array_filter(
                $request->input('details'),
                fn ($row) => is_array($row) && ($row['gross_weight'] ?? '') !== '',
            ));
            if ($detailRows === []) {
                return $this->redirectAfterTransactionCollectionAction($transaction, 'กรุณาระบุน้ำหนักรวมถังอย่างน้อย 1 รายการ', 'error');
            }
        }

        $result = app(\App\Services\TransactionCollectionStatusService::class)->completeAtFactory(
            $transaction,
            auth()->id(),
            $detailRows,
        );

        $message = $result['fnsuccess'] === 'true'
            ? 'บันทึกรับมอบที่ศูนย์กำจัดเรียบร้อย'
            : ($result['message'] ?? 'บันทึกไม่สำเร็จ');

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            $message,
            $result['fnsuccess'] === 'true' ? 'success' : 'error'
        );
    }

    /** @deprecated ใช้ hospitalCheckOut */
    public function markComplete(Request $request, Transaction $transaction): RedirectResponse
    {
        return $this->hospitalCheckOut($request, $transaction);
    }

    /**
     * Bulk เปลี่ยนสถานะรายการขนส่ง (เคลียร์งานค้าง)
     */
    public function bulkStatusAction(Request $request, TransactionBulkStatusService $bulkStatus): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(TransactionBulkStatus::OPTIONS)),
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ]);

        $targetStatus = $request->input('status');
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));

        $result = $bulkStatus->apply($ids, $targetStatus, auth()->id());

        $label = TransactionBulkStatus::label($targetStatus);
        if ($result['processed'] === 0) {
            return $this->respondAfterListMutation(
                $request,
                'transactions.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                "ไม่สามารถเปลี่ยนสถานะเป็น「{$label}」ได้".($result['skipped'] !== [] ? ' (ข้าม '.count($result['skipped']).' รายการ)' : '')
            );
        }

        $message = "เปลี่ยนสถานะเป็น「{$label}」สำเร็จ {$result['processed']} รายการ";
        if ($result['skipped'] !== []) {
            $message .= ' · ข้าม '.count($result['skipped']).' รายการ';
        }

        $response = $this->respondAfterListMutation(
            $request,
            'transactions.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            $message
        );

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data['processed'] = $result['processed'];
            $data['skipped'] = $result['skipped'];

            return response()->json($data, 200);
        }

        return $response;
    }

    /**
     * จัดการงานค้าง — ยกเลิก / รวมวัน (batch)
     */
    public function resolveBacklogAction(Request $request, TransactionBacklogResolutionService $resolution): JsonResponse|RedirectResponse
    {
        $maxBatch = TransactionBacklogScope::MAX_BATCH;
        $request->validate(
            [
                'ids' => "required|array|min:1|max:{$maxBatch}",
                'ids.*' => 'integer',
                'action' => 'required|in:'.implode(',', TransactionBacklogScope::RESOLVE_ACTIONS),
                'reason_code' => 'required|string|max:64',
                'reason_note' => 'nullable|string|max:1000',
                'target_doc_date' => 'nullable|date|required_if:action,merge_to_date',
            ],
            [
                'ids.max' => "เลือกได้สูงสุด {$maxBatch} รายการต่อครั้ง — แบ่งทำเป็นชุด หรือลดจำนวนที่เลือก",
                'ids.required' => 'กรุณาเลือกรายการอย่างน้อย 1 รายการ',
                'ids.min' => 'กรุณาเลือกรายการอย่างน้อย 1 รายการ',
            ],
        );

        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));

        $user = auth()->user();
        if (! $user || ! \App\Support\BacklogResolutionPolicy::canResolve($user)) {
            return $this->respondAfterListMutation(
                $request,
                'transactions.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                'ไม่มีสิทธิ์จัดการงานค้าง — ติดต่อเจ้าหน้าที่โรงกำจัดหรือผู้ดูแลระบบ'
            );
        }

        try {
            $result = $resolution->apply(
                $ids,
                $request->string('action')->toString(),
                $request->string('reason_code')->toString(),
                $request->input('reason_note'),
                $request->input('target_doc_date'),
                $user,
                'web',
            );
        } catch (\InvalidArgumentException $e) {
            return $this->respondAfterListMutation(
                $request,
                'transactions.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                $e->getMessage()
            );
        }

        if ($result['processed'] === 0) {
            return $this->respondAfterListMutation(
                $request,
                'transactions.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                'ไม่สามารถจัดการงานค้างได้'.($result['skipped'] !== [] ? ' (ข้าม '.count($result['skipped']).' รายการ)' : '')
            );
        }

        $message = "จัดการงานค้างสำเร็จ {$result['processed']} รายการ";
        if ($result['skipped'] !== []) {
            $message .= ' · ข้าม '.count($result['skipped']).' รายการ';
        }

        $response = $this->respondAfterListMutation(
            $request,
            'transactions.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            $message
        );

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data['batch_id'] = $result['batch_id'];
            $data['processed'] = $result['processed'];
            $data['skipped'] = $result['skipped'];
            $data['resolutions'] = $result['resolutions'];

            return response()->json($data, 200);
        }

        return $response;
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

        app(TransactionEditHistoryService::class)->recordRequestEdit(
            $transaction,
            (string) $request->reason,
            (int) auth()->id(),
        );

        return $this->redirectBackOrTo(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit'],
            $this->relativeRoute('transactions.show', $transaction),
            'ส่งคำขอแก้ไขข้อมูลเรียบร้อยแล้ว'
        );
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

        app(TransactionEditHistoryService::class)->recordApproveEdit(
            $transaction,
            (int) auth()->id(),
            $request->approve_note,
        );

        return $this->redirectBackOrTo(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit'],
            $this->relativeRoute('transactions.show', $transaction),
            'อนุมัติการแก้ไขข้อมูลเรียบร้อยแล้ว'
        );
    }

    /**
     * Complete edit
     */
    public function completeEdit(Request $request, Transaction $transaction)
    {
        $this->lockTransactionHospitalOnEdit($request, $transaction);

        $request->validate([
            'doc_date' => 'required|date|after_or_equal:today',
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
            'trip_no' => 'nullable|integer|min:'.Transaction::TRIP_NO_MIN.'|max:'.Transaction::TRIP_NO_MAX,
        ]);

        $this->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id
        );
        $this->assertDailyCrewConsistency($request, (int) $transaction->id);

        $beforeState = app(TransactionEditHistoryService::class)->captureState($transaction);

        $transaction->update(array_merge(
            $this->transactionUpdatePayloadFromRequest($request),
            [
                'edit_by' => auth()->id(),
                'update_by' => auth()->id(),
            ],
        ));

        $fresh = $transaction->fresh();
        app(TransactionTankService::class)->afterSave(
            $fresh,
            null,
            (int) $request->waste_type_id,
        );
        app(TransactionPersonnelService::class)->afterSave($fresh, TransactionPersonnelPayload::fromRequest($request));

        app(TransactionEditHistoryService::class)->recordChange(
            $beforeState,
            $fresh,
            (int) auth()->id(),
            'single',
        );

        return $this->redirectAfterFormSave(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit', 'transactions.create'],
            $this->relativeRoute('transactions.show', $transaction),
            'แก้ไขข้อมูลเรียบร้อยแล้ว'
        );
    }

    /**
     * Add transaction detail
     */
    public function addDetail(Request $request, Transaction $transaction)
    {
        $weightMax = TransactionDtl::WEIGHT_MAX_KG;
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0|max:'.$weightMax,
            'waste_weight' => 'required|numeric|min:0|max:'.$weightMax,
        ]);

        $history = app(TransactionEditHistoryService::class);
        $before = $history->sumDetailWeights($transaction);

        $detail = TransactionDtl::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->details()->count() + 1,
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'is_scan' => 'N',
            'update_by' => auth()->id(),
        ]);

        $transaction->unsetRelation('details');
        $after = $history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
        );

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
        $weightMax = TransactionDtl::WEIGHT_MAX_KG;
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0|max:'.$weightMax,
            'waste_weight' => 'required|numeric|min:0|max:'.$weightMax,
            'is_scan' => 'nullable|in:Y,N',
        ]);

        $history = app(TransactionEditHistoryService::class);
        $before = $history->sumDetailWeights($transaction);
        $oldWaste = round((float) $detail->waste_weight, 2);
        $oldTank = round((float) $detail->tank_weight, 2);
        $oldGross = round((float) $detail->tank_waste_weight, 2);

        $detail->update([
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'is_scan' => $request->is_scan ?? 'N',
            'update_by' => auth()->id(),
        ]);

        $transaction->unsetRelation('details');
        $after = $history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $newWaste = round((float) $request->waste_weight, 2);
        $newTank = round((float) $request->tank_weight, 2);
        $newGross = round($newTank + $newWaste, 2);
        $extra = [];
        if (abs($oldWaste - $newWaste) >= 0.001) {
            $extra[] = [
                'field' => 'detail_waste_'.$detail->id,
                'label' => 'น้ำหนักขยะ (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldWaste, 2, '.', '').' กก.',
                'to' => number_format($newWaste, 2, '.', '').' กก.',
            ];
        }
        if (abs($oldTank - $newTank) >= 0.001) {
            $extra[] = [
                'field' => 'detail_tank_'.$detail->id,
                'label' => 'น้ำหนักถัง (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldTank, 2, '.', '').' กก.',
                'to' => number_format($newTank, 2, '.', '').' กก.',
            ];
        }
        if ($extra === [] && abs($oldGross - $newGross) >= 0.001) {
            $extra[] = [
                'field' => 'detail_gross_'.$detail->id,
                'label' => 'น้ำหนักรวม (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldGross, 2, '.', '').' กก.',
                'to' => number_format($newGross, 2, '.', '').' กก.',
            ];
        }

        $history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
            extraChanges: $extra,
        );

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
        $history = app(TransactionEditHistoryService::class);
        $before = $history->sumDetailWeights($transaction);

        $detail->update(['delete_at' => now()]);

        $transaction->unsetRelation('details');
        $after = $history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
            extraChanges: [[
                'field' => 'detail_delete_'.$detail->id,
                'label' => 'ลบรายละเอียด #'.($detail->seq ?? $detail->id),
                'from' => number_format((float) $detail->waste_weight, 2, '.', '').' กก.',
                'to' => '—',
            ]],
        );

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
            $data = $transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'display_ref_no' => TransactionRefNo::display($transaction->ref_no, $transaction->id),
                    'type' => 'transaction',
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
     * @return array{hospitals: \Illuminate\Support\Collection, parentZoneRoutes: \Illuminate\Support\Collection}
     */
    private function transactionsFormLookups(): array
    {
        $factoryIdsByHospital = $this->factoryIdsLinkedToHospitals();

        $hospitalRows = Hospital::active()
            ->select('id', 'hospital_name', 'hospital_code', 'time_in', 'time_out', 'collection_schedule', 'collection_schedule_note', 'collection_schedule_strict', 'parent_zone_id', 'hospital_type_id', 'contract_start_date', 'contract_end_date')
            ->with(['parentZone:id,parent_id,parent_zone_name,parent_zone_code,applies_all_regions', 'parentZone.parentZone:id,parent_zone_name'])
            ->orderBy('hospital_name', 'asc')
            ->get();

        $contractDefaults = HospitalContract::query()
            ->where('inactive', 0)
            ->whereIn('hospital_id', $hospitalRows->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->unique('hospital_id')
            ->keyBy('hospital_id');

        $hospitals = $hospitalRows
            ->map(function (Hospital $hospital) use ($factoryIdsByHospital, $contractDefaults) {
                $schedule = is_array($hospital->collection_schedule) ? $hospital->collection_schedule : null;
                $contract = $contractDefaults->get($hospital->id);

                return [
                    'id' => $hospital->id,
                    'hospital_name' => $hospital->hospital_name,
                    'hospital_code' => $hospital->hospital_code,
                    'list_subline' => $hospital->transactionDropdownSubline(),
                    'has_route' => $hospital->hasAssignedWorkRoute(),
                    'hospital_type_id' => $hospital->hospital_type_id ? (int) $hospital->hospital_type_id : null,
                    'factory_ids' => $factoryIdsByHospital[$hospital->id] ?? [],
                    'time_in' => $hospital->time_in,
                    'time_out' => $hospital->time_out,
                    'collection_schedule' => $schedule,
                    'has_collection_schedule' => HospitalCollectionSchedule::hasEnabledSlots($schedule),
                    'schedule_display' => HospitalCollectionSchedule::forDisplay(
                        $schedule,
                        $hospital->collection_schedule_note
                    ),
                    'collection_schedule_note' => HospitalCollectionSchedule::toDisplayText(
                        $schedule,
                        $hospital->collection_schedule_note
                    ),
                    'time_presets' => HospitalCollectionSchedule::timePresetsForForm(
                        $schedule,
                        $hospital->time_in,
                        $hospital->time_out
                    ),
                    'collection_schedule_strict' => (bool) $hospital->collection_schedule_strict,
                    'parent_zone_id' => $hospital->parent_zone_id,
                    'region_id' => $hospital->resolvedRegionId(),
                    'contract_start_date' => $hospital->contract_start_date?->format('Y-m-d'),
                    'contract_end_date' => $hospital->contract_end_date?->format('Y-m-d'),
                    'contract_tankcar' => $contract?->tankcar,
                    'contract_qty' => $contract?->qty !== null ? (int) $contract->qty : null,
                ];
            });

        $parentZoneRoutes = ParentZone::query()
            ->active()
            ->routes()
            ->with(['parentZone:id,parent_zone_name', 'hospitalTypes:id', 'thailandProvinces'])
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name', 'asc')
            ->get()
            ->map(function (ParentZone $z) {
                return [
                    'id' => $z->id,
                    'label' => $z->routeHospitalDisplayLabel(),
                    'region_name' => $z->routeRegionLabel(),
                    'parent_id' => $z->parent_id,
                    'applies_all_regions' => $z->isAllRegionsRoute(),
                    'hospital_type_ids' => $z->isAllRegionsRoute()
                        ? $z->hospitalTypes->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                        : [],
                ];
            });

        return [
            'hospitals' => $hospitals,
            'parentZoneRoutes' => $parentZoneRoutes,
        ];
    }

    private function assertRouteIsWorkLine(int $routeParentZoneId): void
    {
        $this->assertRouteHospitalAndFactory($routeParentZoneId, 0, 0);
    }

    private function assertHospitalMatchesRoute(int $routeParentZoneId, int $hospitalId): void
    {
        $this->assertRouteHospitalAndFactory($routeParentZoneId, $hospitalId, 0);
    }

    /**
     * โหลดสายงาน + รพ. ครั้งเดียว แล้วตรวจโรงกำจัด (ข้ามข้อที่ id = 0)
     */
    private function assertRouteHospitalAndFactory(int $routeParentZoneId, int $hospitalId, int $factoryId): void
    {
        $route = ParentZone::query()->active()->with('hospitalTypes')->find($routeParentZoneId);
        if (! $route || ! $route->isRoute()) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค) ไม่ใช่เฉพาะภูมิภาค',
            ]);
        }

        if ($hospitalId < 1) {
            return;
        }

        $hospital = Hospital::query()->active()->find($hospitalId);
        if (! $hospital) {
            return;
        }
        if (! $route->matchesHospital($hospital)) {
            throw ValidationException::withMessages([
                'hospital_id' => $route->isAllRegionsRoute()
                    ? 'โรงพยาบาลที่เลือกไม่อยู่ในประเภทที่สายงานนี้รองรับ'
                    : 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานหรือภูมิภาคของสายนี้',
            ]);
        }

        if ($factoryId < 1) {
            return;
        }

        if (! Factory::query()->active()->whereKey($factoryId)->exists()) {
            return;
        }

        $contractFactoryIds = $this->linkedFactoryIdsForHospital($hospitalId);
        $service = app(TransactionFactorySelectionService::class);

        if (! $service->factoryIsAllowed($route, $hospital, $contractFactoryIds, $factoryId)) {
            throw ValidationException::withMessages([
                'factory_id' => 'โรงกำจัดที่เลือกไม่อยู่ในรายการที่อนุญาตสำหรับโรงพยาบาลและสายงานนี้',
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
            ->with(['workRoutes:id', 'departments:id,dep_id'])
            ->orderBy('full_name', 'asc')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'user_level' => $user->user_level,
                'uname' => $user->uname,
                'user_code' => $user->user_code,
                'department_ids' => $user->departmentIds(),
                'work_route_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function carsForTransactionForm()
    {
        return Car::active()
            ->select('id', 'car_no')
            ->with(['parentZones:id'])
            ->orderBy('car_no', 'asc')
            ->get()
            ->map(fn (Car $car) => [
                'id' => $car->id,
                'car_no' => $car->car_no,
                'work_route_ids' => $car->workRouteIds(),
            ]);
    }

    private function assertDistinctWorkerSlots(Request $request): void
    {
        $seen = [];
        foreach ([1, 2, 3, 4, 5] as $workerSlot) {
            $workerId = (int) $request->input('worker_id'.$workerSlot, 0);
            if ($workerId < 1) {
                continue;
            }
            if (isset($seen[$workerId])) {
                throw ValidationException::withMessages([
                    'worker_id'.$workerSlot => 'พนักงานเก็บขนต่อช่องต้องไม่ซ้ำกัน',
                ]);
            }
            $seen[$workerId] = $workerSlot;
        }
    }

    private function assertDailyCrewConsistency(Request $request, ?int $excludeTransactionId = null): void
    {
        $driverId = (int) $request->input('driver_id', 0);
        $docDateRaw = $request->input('doc_date');
        if ($driverId <= 0 || ! $docDateRaw) {
            return;
        }

        $docDate = \Carbon\Carbon::parse($docDateRaw)->toDateString();
        $tripNo = Transaction::normalizeTripNo($request->input('trip_no', Transaction::TRIP_NO_MIN));
        $service = app(TransactionDailyCrewService::class);
        $crew = $service->resolve($driverId, $docDate, $excludeTransactionId, $tripNo);
        $submittedWorkers = $service->submittedWorkerIdsFromRequest($request);
        $carId = (int) $request->input('car_id', 0);

        if ($crew !== null) {
            if (! $service->workersMatch($crew['workers'], $submittedWorkers)) {
                throw ValidationException::withMessages([
                    'worker_id1' => 'ชุดพนักงานเก็บขนต้องตรงกับรายการแรกของเที่ยวที่ '.$tripNo.' (รายการ #'.$crew['source_transaction_id'].')',
                ]);
            }

            $lockedCarId = $crew['car_id'];
            if ($lockedCarId !== null && $lockedCarId > 0 && $carId !== $lockedCarId) {
                throw ValidationException::withMessages([
                    'car_id' => 'รถต้องตรงกับรายการแรกของเที่ยวที่ '.$tripNo.' ('.($crew['car_no'] ?? $lockedCarId).')',
                ]);
            }
        } elseif ($carId > 0) {
            $blocked = $service->carIdsBlockedForDate($docDate, $excludeTransactionId, $driverId);
            if (in_array($carId, $blocked, true)) {
                throw ValidationException::withMessages([
                    'car_id' => 'รถคันนี้ถูกใช้งานโดยคนขับอื่นในวันนี้แล้ว',
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $docDates
     */
    private function assertHospitalAvailableForDates(int $hospitalId, array $docDates, ?int $excludeTransactionId = null): void
    {
        if ($hospitalId <= 0 || $docDates === []) {
            return;
        }

        $service = app(TransactionDailyHospitalBlockService::class);

        foreach ($docDates as $docDate) {
            if (! is_string($docDate) || trim($docDate) === '') {
                continue;
            }
            if ($service->hospitalHasActiveJobOnDate($hospitalId, $docDate, $excludeTransactionId)) {
                throw ValidationException::withMessages([
                    'hospital_id' => 'โรงพยาบาลนี้มีรายการเก็บขนในวันที่ '.\Carbon\Carbon::parse($docDate)->format('d/m/Y').' แล้ว',
                ]);
            }
        }
    }

    /**
     * @param  list<array{doc_date: string}>  $occurrences
     */
    private function assertUniquePersonnelPerDateInBatch(array $occurrences): void
    {
        $dates = array_column($occurrences, 'doc_date');
        if (count($dates) !== count(array_unique($dates))) {
            throw ValidationException::withMessages([
                'doc_date' => 'ไม่สามารถสร้างหลายรายการในวันเดียวกันพร้อมกันได้ — แยกบันทึกทีละรายการ',
            ]);
        }
    }

    /**
     * @param  list<string>  $docDates
     * @param  list<int>  $excludeTransactionIds
     */
    private function assertPersonnelAvailableForDates(
        Request $request,
        array $docDates,
        array $excludeTransactionIds = [],
    ): void {
        $driverId = (int) $request->input('driver_id', 0);
        $workerIds = [];
        foreach ([1, 2, 3, 4, 5] as $slot) {
            $workerId = (int) $request->input('worker_id'.$slot, 0);
            if ($workerId > 0) {
                $workerIds[] = $workerId;
            }
        }

        $userIds = array_values(array_unique(array_filter([$driverId, ...$workerIds], fn (int $id) => $id > 0)));
        if ($userIds === []) {
            return;
        }

        $names = User::query()
            ->whereIn('id', $userIds)
            ->get(['id', 'full_name', 'uname'])
            ->keyBy('id');

        $service = app(TransactionDailyPersonnelBlockService::class);
        $uniqueDates = array_values(array_unique(array_filter(
            $docDates,
            fn ($d) => is_string($d) && trim($d) !== '',
        )));

        foreach ($uniqueDates as $docDate) {
            foreach ($userIds as $userId) {
                $conflict = $service->findConflict($userId, $docDate, $excludeTransactionIds);
                if ($conflict === null) {
                    continue;
                }

                // คนขับคนเดิม / พนักงานในทีมเดิม — หลายรายการต่อวันได้ (รถ/ชุดทีมบังคับที่ assertDailyCrewConsistency)
                if ($service->isReusableOnSameCrew($conflict, $driverId, $userId)) {
                    continue;
                }

                $user = $names->get($userId);
                $displayName = trim((string) ($user?->full_name ?: $user?->uname ?: $userId));
                $dateLabel = Carbon::parse($docDate)->format('d/m/Y');
                $field = $userId === $driverId ? 'driver_id' : 'worker_id1';
                foreach ([1, 2, 3, 4, 5] as $slot) {
                    if ((int) $request->input('worker_id'.$slot, 0) === $userId) {
                        $field = 'worker_id'.$slot;
                        break;
                    }
                }

                throw ValidationException::withMessages([
                    $field => "{$displayName} ถูกมอบหมายแล้วในรายการ {$conflict['ref_display']} วันที่ {$dateLabel} ({$conflict['role_label']})",
                ]);
            }
        }
    }

    private function normalizeDeleteScope(string $scope, Transaction $transaction): string
    {
        $validScopes = ['single', 'this_and_following', 'entire_series'];
        if (! in_array($scope, $validScopes, true)) {
            return 'single';
        }

        if (in_array($scope, ['this_and_following', 'entire_series'], true) && ! $transaction->recurrence_series_id) {
            return 'single';
        }

        return $scope;
    }

    /**
     * @return list<int>
     */
    private function excludeTransactionIdsForPersonnelCheck(Request $request, Transaction $transaction): array
    {
        $scope = (string) $request->input('edit_scope', 'single');
        if ($scope === 'this_and_following') {
            $partition = TransactionEditEligibility::partitionSeriesTargets($transaction, $scope);

            return array_map(fn (Transaction $tx) => (int) $tx->id, $partition['will_update']);
        }

        return [(int) $transaction->id];
    }

    private function assertPersonnelMatchesRoute(int $routeParentZoneId, int $userId, string $field = 'driver_id'): void
    {
        $this->assertPersonnelMatchesRouteBatch($routeParentZoneId, [$field => $userId]);
    }

    /**
     * @param  array<string, int>  $fieldToUserId
     */
    private function assertPersonnelOnRequestRoute(Request $request): void
    {
        $fields = ['driver_id' => (int) $request->input('driver_id', 0)];
        foreach ([1, 2, 3, 4, 5] as $workerSlot) {
            $workerId = (int) $request->input('worker_id'.$workerSlot, 0);
            if ($workerId > 0) {
                $fields['worker_id'.$workerSlot] = $workerId;
            }
        }

        $this->assertPersonnelMatchesRouteBatch((int) $request->route_parent_zone_id, $fields);
    }

    /**
     * @param  array<string, int>  $fieldToUserId
     */
    private function assertPersonnelMatchesRouteBatch(int $routeParentZoneId, array $fieldToUserId): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $fieldToUserId),
            fn (int $id) => $id > 0,
        )));
        if ($ids === []) {
            return;
        }

        $users = User::query()
            ->active()
            ->with(['workRoutes:id'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        foreach ($fieldToUserId as $field => $userId) {
            $userId = (int) $userId;
            if ($userId < 1) {
                continue;
            }
            $user = $users->get($userId);
            if (! $user) {
                continue;
            }
            $routeIds = $user->workRouteIds();
            if ($routeIds === []) {
                throw ValidationException::withMessages([
                    $field => 'บุคลากรที่เลือกยังไม่ได้ผูกสายงาน',
                ]);
            }
            if (! in_array($routeParentZoneId, $routeIds, true)) {
                throw ValidationException::withMessages([
                    $field => 'บุคลากรที่เลือกไม่ได้อยู่ในสายงานนี้',
                ]);
            }
        }
    }

    private function assertCarMatchesRoute(int $routeParentZoneId, int $carId): void
    {
        $car = Car::query()->active()->find($carId);
        if (! $car) {
            return;
        }
        $routeIds = $car->workRouteIds();
        if ($routeIds === []) {
            throw ValidationException::withMessages([
                'car_id' => 'รถคันที่เลือกยังไม่ได้ผูกสายงาน',
            ]);
        }
        if (! in_array($routeParentZoneId, $routeIds, true)) {
            throw ValidationException::withMessages([
                'car_id' => 'รถคันที่เลือกไม่ได้อยู่ในสายงานนี้',
            ]);
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function factoriesForTransactionForm()
    {
        return Factory::active()
            ->select('id', 'full_name', 'parent_zone_id')
            ->with(['parentZone:id,parent_id,parent_zone_name'])
            ->orderBy('full_name', 'asc')
            ->get()
            ->map(fn (Factory $factory) => [
                'id' => $factory->id,
                'full_name' => $factory->full_name,
                'parent_zone_id' => $factory->parent_zone_id,
                'region_id' => $factory->resolvedRegionId(),
            ]);
    }

    /**
     * เปลี่ยนสถานะเก็บขนจากเว็บ (4 ขั้น) — เฉพาะ Super Admin / Admin / System Admin
     */
    private function denyUnlessWebCollectionStatusAdmin(Transaction $transaction): ?RedirectResponse
    {
        if (\App\Support\TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user())) {
            return null;
        }

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            'เฉพาะ Super Admin เท่านั้นที่เปลี่ยนสถานะเก็บขนจากเว็บได้',
            'error',
        );
    }

    /**
     * รับมอบ / หน้ารถปฏิบัติงาน — Admin หรือพนักงานปฏิบัติการโรงกำจัด (สิทธิ์รายการเก็บขน)
     */
    private function denyUnlessWebFactoryCollectionAction(Transaction $transaction): ?RedirectResponse
    {
        $user = auth()->user();
        if ($user && \App\Support\TransactionCollectionWebPolicy::canPerformFactoryActions($user, $transaction)) {
            return null;
        }

        return $this->redirectAfterTransactionCollectionAction(
            $transaction,
            'ไม่มีสิทธิ์บันทึกรับมอบที่ศูนย์กำจัดสำหรับรายการนี้',
            'error',
        );
    }

    /** หลังกดทดสอบ 3 ขั้นบนหน้ารายละเอียด — กลับหน้าเดิมเสมอ (path สัมพันธ์กับโฮสต์ปัจจุบัน) */
    private function redirectAfterTransactionCollectionAction(
        Transaction $transaction,
        string $message,
        string $flashKey = 'success',
    ): RedirectResponse {
        $path = '/transactions/'.(int) $transaction->getKey();

        return $this->redirectToRelative($path, $flashKey, $message);
    }

    /**
     * @return array<int, list<int>>
     */
    private function factoryIdsLinkedToHospitals(): array
    {
        $service = app(HospitalFactoryMappingService::class);
        $linked = $service->contractFactoryIdsByHospital();
        foreach ($service->defaultFactoryIdsByHospital() as $hospitalId => $factoryIds) {
            $linked[$hospitalId] = $factoryIds;
        }

        return $linked;
    }

    /**
     * @return list<int>
     */
    private function linkedFactoryIdsForHospital(int $hospitalId): array
    {
        return $this->factoryIdsLinkedToHospitals()[$hospitalId] ?? [];
    }

    private function assertFactoryMatchesRouteRegion(int $routeParentZoneId, int $hospitalId, int $factoryId): void
    {
        $this->assertRouteHospitalAndFactory($routeParentZoneId, $hospitalId, $factoryId);
    }
}
