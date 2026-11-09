<?php

namespace App\Http\Controllers;

use App\Actions\AddTransactionDetail;
use App\Actions\ApproveTransactionEdit;
use App\Actions\CompleteTransactionEdit;
use App\Actions\CreateTransaction;
use App\Actions\DeleteTransactionDetail;
use App\Actions\DestroyTransaction;
use App\Actions\RequestTransactionEdit;
use App\Actions\UpdateTransaction;
use App\Actions\UpdateTransactionDetail;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Http\Requests\ApproveTransactionEditRequest;
use App\Http\Requests\CompleteTransactionEditRequest;
use App\Http\Requests\DeleteTransactionDetailRequest;
use App\Http\Requests\DeleteTransactionRequest;
use App\Http\Requests\RequestTransactionEditRequest;
use App\Http\Requests\StoreTransactionDetailRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionDetailRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\HospitalContract;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\TransactionArchive;
use App\Models\TransactionDtl;
use App\Models\TransactionSign;
use App\Models\User;
use App\Models\WasteType;
use App\Services\ChannelSettingsService;
use App\Services\LineCollectionNotificationService;
use App\Services\NotificationDispatcherService;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\TransactionBacklogResolutionService;
use App\Services\TransactionBulkStatusService;
use App\Services\TransactionCollectionStatusService;
use App\Services\TransactionDailyCrewService;
use App\Services\TransactionDailyHospitalBlockService;
use App\Services\TransactionDailyPersonnelBlockService;
use App\Services\TransactionEditHistoryService;
use App\Services\TransactionIndexRowHydrator;
use App\Services\TransactionPerformanceService;
use App\Services\TransactionPersonnelService;
use App\Services\TransactionRecurrenceSeriesService;
use App\Services\TransactionRecurrenceService;
use App\Services\TransactionSeriesUpdateService;
use App\Services\TransactionUnifiedQueryService;
use App\Services\TransactionWriteGuard;
use App\Support\BacklogResolutionPolicy;
use App\Support\FactoryVisitWeighing;
use App\Support\HospitalCollectionSchedule;
use App\Support\PerPage;
use App\Support\TransactionBacklogScope;
use App\Support\TransactionBulkStatus;
use App\Support\TransactionCollectionWebPolicy;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionShowParentZoneHydrator;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TransactionController extends Controller
{
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = [
        'page', 'search', 'status', 'start_date', 'end_date',
        'hospital_id', 'factory_id', 'waste_type', 'route_parent_zone_id',
    ];

    private const LIST_SESSION_KEY = 'transactions.index.last_query';

    protected $performanceService;

    public function __construct(
        TransactionPerformanceService $performanceService,
        private readonly TransactionWriteGuard $writeGuard,
    ) {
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

        $user = $request->user();
        $workRouteOptions = $unified->filterRouteOptions($user);
        $unified->sanitizeRouteFilter($request, $user, array_column($workRouteOptions, 'id'));

        $indexStats = $unified->indexStats($request, $startDate, $endDate, $user);

        $indexTable = $unified->resolveIndexTable($request, $startDate, $endDate);
        $query = $unified->indexTableAlias($request, $startDate, $endDate, 't')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->selectRaw('t.*, h.hospital_name, h.parent_zone_id as hospital_parent_zone_id, f.full_name as factory_name');

        $unified->applyIndexFilters($query, $request, $startDate, $endDate, 't');
        $unified->applyWorkRouteScope($query, $user);

        $transactions = $query->orderBy('t.created_at', 'desc')
            ->paginate(PerPage::fromRequest())
            ->withQueryString();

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
            'workRouteOptions',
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
    public function store(StoreTransactionRequest $request, CreateTransaction $createTransaction)
    {
        $result = $createTransaction->handle($request);

        $created = $result['transactions'];
        $hospital = $result['hospital'];
        $seriesId = $result['series_id'];
        $occurrences = $result['occurrences'];

        $transaction = $created[0];
        $factoryName = $transaction->factory_id
            ? Factory::query()->whereKey($transaction->factory_id)->value('full_name')
            : null;
        $factoryName = is_string($factoryName) && $factoryName !== '' ? $factoryName : null;
        $count = count($created);
        $message = $count > 1
            ? "สร้างรายการล่วงหน้า {$count} รายการ (ชุดเดียวกัน) เรียบร้อยแล้ว"
            : 'เพิ่มรายการเรียบร้อยแล้ว';
        $detail = $count > 1
            ? "สร้าง {$count} รายการจาก {$hospital->hospital_name} ถึง ".Carbon::parse($occurrences[array_key_last($occurrences)]['doc_date'])->format('d/m/Y')
            : ($factoryName !== null
                ? "รายการขนส่ง #{$transaction->ref_no} จาก {$hospital->hospital_name} ไป {$factoryName}"
                : "รายการขนส่ง #{$transaction->ref_no} จาก {$hospital->hospital_name} (พักศูนย์ขนถ่าย ยังไม่ระบุโรงกำจัดปลายทาง)");

        app(NotificationDispatcherService::class)->dispatch(
            'transaction_created',
            $count > 1 ? 'สร้างรายการล่วงหน้าหลายรอบ' : 'รายการใหม่ถูกสร้าง',
            $detail,
            [
                'transaction_id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'hospital_name' => $hospital->hospital_name,
                'factory_name' => $factoryName ?? '',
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
            'factory:id,shot_name,full_name',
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
            $weighComplete = FactoryVisitWeighing::completeTransactionIdSet([(int) $model->id]);
            $model->factory_weighing_complete = isset($weighComplete[(int) $model->id]);
        }

        $isArchived = $model instanceof TransactionArchive;

        if (! $isArchived && $model->isViaTransfer()) {
            $model->load([
                'transferFactory:id,shot_name,full_name',
                'transferLoads' => fn ($query) => $query
                    ->active()
                    ->orderBy('loaded_at')
                    ->orderBy('id')
                    ->with([
                        'loadedOntoCar:id,car_no,vehicle_kind',
                        'shipment' => fn ($shipmentQuery) => $shipmentQuery->with([
                            'destinationFactory:id,shot_name,full_name',
                            'headCar:id,car_no,vehicle_kind',
                            'trailerCar:id,car_no,vehicle_kind',
                            'driver:id,full_name,uname,user_code',
                        ]),
                    ]),
            ]);
        }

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
    public function update(UpdateTransactionRequest $request, Transaction $transaction, UpdateTransaction $updateTransaction)
    {
        $result = $updateTransaction->handle($request, $transaction);

        return $this->redirectAfterFormSave(
            $request,
            $this->transactionFormReturnRoutes(),
            $this->relativeRoute('transactions.show', $result['transaction']),
            $result['message']
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeleteTransactionRequest $request, Transaction $transaction, DestroyTransaction $destroyTransaction): RedirectResponse|JsonResponse
    {
        $result = $destroyTransaction->handle($request, $transaction);

        return $this->respondAfterListMutation(
            $request,
            'transactions.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            $result['message']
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

        $channelSettings = app(ChannelSettingsService::class);
        $testLat = $channelSettings->get('line', 'web_test_driver_lat');
        $testLng = $channelSettings->get('line', 'web_test_driver_lng');
        $driverLat = is_numeric($testLat) ? (float) $testLat : null;
        $driverLng = is_numeric($testLng) ? (float) $testLng : null;

        $lineService = app(LineCollectionNotificationService::class);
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

        $result = app(TransactionCollectionStatusService::class)->checkIn(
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

        $result = app(TransactionCollectionStatusService::class)->checkOutHospital(
            $transaction,
            auth()->id(),
            $detailRows,
            bypassFieldRequirements: TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user()),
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

        $result = app(TransactionCollectionStatusService::class)->completeAtFactory(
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
        if (! $user || ! BacklogResolutionPolicy::canResolve($user)) {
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
    public function requestEdit(RequestTransactionEditRequest $request, Transaction $transaction, RequestTransactionEdit $action)
    {
        $result = $action->handle($request, $transaction);

        return $this->redirectBackOrTo(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit'],
            $this->relativeRoute('transactions.show', $result['transaction']),
            $result['message']
        );
    }

    /**
     * Approve edit request
     */
    public function approveEdit(ApproveTransactionEditRequest $request, Transaction $transaction, ApproveTransactionEdit $action)
    {
        $result = $action->handle($request, $transaction);

        return $this->redirectBackOrTo(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit'],
            $this->relativeRoute('transactions.show', $result['transaction']),
            $result['message']
        );
    }

    /**
     * Complete edit
     */
    public function completeEdit(CompleteTransactionEditRequest $request, Transaction $transaction, CompleteTransactionEdit $action)
    {
        $result = $action->handle($request, $transaction);

        return $this->redirectAfterFormSave(
            $request,
            ['transactions.index', 'transactions.show', 'transactions.edit', 'transactions.create'],
            $this->relativeRoute('transactions.show', $result['transaction']),
            $result['message']
        );
    }

    /**
     * Add transaction detail
     */
    public function addDetail(StoreTransactionDetailRequest $request, Transaction $transaction, AddTransactionDetail $addDetail)
    {
        $result = $addDetail->handle($request, $transaction);

        return response()->json([
            'success' => true,
            'detail' => $result['detail'],
            'message' => $result['message'],
        ]);
    }

    /**
     * Update transaction detail
     */
    public function updateDetail(
        UpdateTransactionDetailRequest $request,
        Transaction $transaction,
        TransactionDtl $detail,
        UpdateTransactionDetail $updateDetail,
    ) {
        $result = $updateDetail->handle($request, $transaction, $detail);

        return response()->json([
            'success' => true,
            'detail' => $result['detail'],
            'message' => $result['message'],
        ]);
    }

    /**
     * Delete transaction detail
     */
    public function deleteDetail(
        DeleteTransactionDetailRequest $request,
        Transaction $transaction,
        TransactionDtl $detail,
        DeleteTransactionDetail $deleteDetail,
    ) {
        $result = $deleteDetail->handle($transaction, $detail);

        return response()->json([
            'success' => true,
            'message' => $result['message'],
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

        $signature = TransactionSign::create([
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
            'message' => 'เพิ่มลายเซ็นต์เรียบร้อยแล้ว',
        ]);
    }

    /**
     * Search for transactions (AJAX)
     */
    public function search(Request $request, TransactionUnifiedQueryService $unified)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $query = (string) $request->get('q', '');
            $limit = (int) $request->get('limit', 20);
            $data = $unified->autocompleteSuggestions($query, $limit);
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
     * @return array{hospitals: Collection, parentZoneRoutes: Collection}
     */
    private function transactionsFormLookups(): array
    {
        $factoryIdsByHospital = $this->factoryIdsLinkedToHospitals();

        $hospitalRows = Hospital::active()
            ->select('id', 'hospital_name', 'hospital_code', 'time_in', 'time_out', 'collection_schedule', 'collection_schedule_note', 'collection_schedule_strict', 'parent_zone_id', 'hospital_type_id', 'contract_start_date', 'contract_end_date', 'default_tankcar')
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
                    'default_tankcar' => filled($hospital->default_tankcar) ? strtoupper((string) $hospital->default_tankcar) : null,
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

    /**
     * โหลดสายงาน + รพ. ครั้งเดียว แล้วตรวจโรงกำจัด (ข้ามข้อที่ id = 0)
     */
    private function assertRouteHospitalAndFactory(int $routeParentZoneId, int $hospitalId, int $factoryId, bool $allowAnyFactory = false): void
    {
        $this->writeGuard->assertRouteHospitalAndFactory($routeParentZoneId, $hospitalId, $factoryId, $allowAnyFactory);
    }

    /**
     * @return Collection<int, array<string, mixed>>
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
     * @return Collection<int, array<string, mixed>>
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
        $this->writeGuard->assertDistinctWorkerSlots($request);
    }

    private function assertDailyCrewConsistency(Request $request, ?int $excludeTransactionId = null): void
    {
        $this->writeGuard->assertDailyCrewConsistency($request, $excludeTransactionId);
    }

    /**
     * @param  list<string>  $docDates
     */
    private function assertHospitalAvailableForDates(int $hospitalId, array $docDates, ?int $excludeTransactionId = null): void
    {
        $this->writeGuard->assertHospitalAvailableForDates($hospitalId, $docDates, $excludeTransactionId);
    }

    /**
     * @param  list<array{doc_date: string}>  $occurrences
     */
    private function assertUniquePersonnelPerDateInBatch(array $occurrences): void
    {
        $this->writeGuard->assertUniquePersonnelPerDateInBatch($occurrences);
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
        $this->writeGuard->assertPersonnelAvailableForDates($request, $docDates, $excludeTransactionIds);
    }

    /**
     * @param  array<string, int>  $fieldToUserId
     */
    private function assertPersonnelOnRequestRoute(Request $request): void
    {
        $this->writeGuard->assertPersonnelOnRequestRoute($request);
    }

    /**
     * @param  array<string, int>  $fieldToUserId
     */
    private function assertPersonnelMatchesRouteBatch(int $routeParentZoneId, array $fieldToUserId): void
    {
        $this->writeGuard->assertPersonnelMatchesRouteBatch($routeParentZoneId, $fieldToUserId);
    }

    private function assertCarMatchesRoute(int $routeParentZoneId, int $carId): void
    {
        $this->writeGuard->assertCarMatchesRoute($routeParentZoneId, $carId);
    }

    /**
     * @return Collection<int, array<string, mixed>>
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
        if (TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user())) {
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
        if ($user && TransactionCollectionWebPolicy::canPerformFactoryActions($user, $transaction)) {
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
        return $this->writeGuard->factoryIdsLinkedToHospitals();
    }

    /**
     * @return list<int>
     */
    private function linkedFactoryIdsForHospital(int $hospitalId): array
    {
        return $this->writeGuard->linkedFactoryIdsForHospital($hospitalId);
    }
}
