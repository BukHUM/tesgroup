<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Http\Controllers\Concerns\ValidatesHospitalTypeName;
use App\Imports\HospitalFactoryMappingExcelImport;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\HospitalType;
use App\Models\LinePendingLink;
use App\Models\ParentZone;
use App\Models\Printer;
use App\Models\Scale;
use App\Models\TankQrcode;
use App\Models\Transaction;
use App\Services\GooglePlacesSearchService;
use App\Services\HospitalCollectionStatsService;
use App\Services\HospitalEmailSyncService;
use App\Services\HospitalFactoryMappingImportService;
use App\Services\HospitalFactoryMappingService;
use App\Services\HospitalRegionAssignerService;
use App\Services\HospitalTypeSyncService;
use App\Services\LineCollectionNotificationService;
use App\Services\LineMessagingService;
use App\Services\Mobile\MobileSignModeService;
use App\Services\TransactionFactorySelectionService;
use App\Services\TransactionIndexRowHydrator;
use App\Services\TransactionRecurrenceSeriesService;
use App\Services\TransactionUnifiedQueryService;
use App\Support\AuditLogRecorder;
use App\Support\HospitalBillingRateType;
use App\Support\HospitalCollectionSchedule;
use App\Support\HospitalCoordinates;
use App\Support\HospitalEmailPayload;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HospitalController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;
    use ValidatesHospitalTypeName;

    private const LIST_QUERY_KEYS = [
        'page', 'per_page', 'search', 'status', 'zone', 'type', 'region_status',
        'schedule_strict', 'has_schedule', 'line_linked', 'line_notify', 'contract_expiring', 'line_no_coords', 'no_coords', 'no_route', 'strict_no_schedule', 'operational',
    ];

    private const LIST_SESSION_KEY = 'hospitals.index.last_query';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Hospital::class);

        $query = $this->buildHospitalIndexQuery($request);
        $stats = Hospital::indexSummaryStats();

        $perPage = $this->resolvePerPage($request, 20);
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->hospitalIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('hospital_name', 'asc')
                ->forPage($currentPage, $perPage)
                ->get();
            $hospitals = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $hospitals = $query->orderBy('hospital_name', 'asc')->paginate($perPage);
        }

        $parentZones = $this->orderedActiveRegions();

        $hospitalTypes = $this->hospitalTypesForFilter();

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($hospitals, $request, 'hospitals.index')) {
            return $redirect;
        }

        $factoryDisplayByHospitalId = app(HospitalFactoryMappingService::class)
            ->primaryDisplayByHospitals($hospitals->getCollection());

        return view('hospitals.index', compact('hospitals', 'stats', 'parentZones', 'hospitalTypes', 'factoryDisplayByHospitalId'));
    }

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildHospitalIndexQuery($request)->orderBy('hospital_name')->get();
        $rows = $items->values()->map(function (Hospital $h, int $i) {
            $scheduleText = $h->collectionScheduleSummary(200);
            if ($scheduleText === '' && $h->hasCollectionScheduleContent()) {
                $scheduleText = HospitalCollectionSchedule::toDisplayText(
                    is_array($h->collection_schedule) ? $h->collection_schedule : null,
                    $h->collection_schedule_note
                );
            }

            return [
                $i + 1,
                $h->id,
                $h->hospital_code ?? '',
                $h->hospital_name,
                $h->resolvedHospitalType() ?? '',
                $h->parentZone?->parentZone?->parent_zone_name ?? $h->parentZone?->parent_zone_name ?? '',
                $h->tel ?? '',
                $h->resolvedPrimaryEmail() ?? '',
                (int) $h->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
                $h->collection_schedule_strict ? 'ใช่' : 'ไม่',
                $scheduleText ?: '—',
                ($h->active_line_recipients_count ?? 0) > 0
                    ? 'ผูก '.$h->active_line_recipients_count.' คน'
                    : '—',
                $h->line_notify_enabled ? 'เปิด' : 'ปิด',
                $h->contract_end_date?->format('Y-m-d') ?? '—',
                $h->hasCoordinates() ? 'มี' : 'ไม่มี',
            ];
        });

        return SpreadsheetExporter::download(
            [
                'ลำดับ', 'ID', 'รหัส', 'ชื่อโรงพยาบาล', 'ประเภท', 'ภูมิภาค/สาย', 'โทรศัพท์', 'อีเมล', 'สถานะ',
                'เข้าตามเวลาที่กำหนด', 'ตารางเวลาเข้าเก็บ', 'ผู้รับ LINE', 'แจ้ง LINE', 'วันสิ้นสุดสัญญา', 'พิกัด',
            ],
            $rows,
            'โรงพยาบาล_'.now()->format('Y-m-d_His').'.xlsx',
            'โรงพยาบาล'
        );
    }

    public function exportFactoryMapping(HospitalFactoryMappingService $mappingService): StreamedResponse
    {
        $rows = $mappingService->exportRows();

        return SpreadsheetExporter::download(
            $mappingService->exportHeaders(),
            $rows,
            'โรงพยาบาล_โรงกำจัด_'.now()->format('Y-m-d_His').'.xlsx',
            'รพ-โรงกำจัด'
        );
    }

    public function importFactoryMappingPreview(Request $request): JsonResponse
    {
        $payload = $this->parseHospitalFactoryMappingUpload($request);
        $plan = app(HospitalFactoryMappingImportService::class)->buildImportPlan($payload, onlyChanged: true);

        $preview = collect($plan['planned'])
            ->take(25)
            ->map(fn (array $item) => [
                'hospital_name' => $item['hospital_name'],
                'from_factory_label' => $item['from_factory_label'],
                'to_factory_label' => $item['to_factory_label'],
            ])
            ->values()
            ->all();

        return response()->json([
            'update_count' => count($plan['planned']),
            'skipped_same' => $plan['skipped_same'],
            'not_found' => $plan['not_found'],
            'skipped_empty' => $plan['skipped_empty'],
            'unresolved_factory' => $plan['unresolved_factory'],
            'preview' => $preview,
        ]);
    }

    public function importFactoryMapping(Request $request): RedirectResponse
    {
        $payload = $this->parseHospitalFactoryMappingUpload($request);
        $service = app(HospitalFactoryMappingImportService::class);
        $plan = $service->buildImportPlan($payload, onlyChanged: true);

        if ($plan['planned'] === []) {
            $message = 'ไม่มีรายการที่ต้องอัปเดต (ตรงกับระบบแล้ว '.$plan['skipped_same'].' รายการ';
            if ($plan['not_found'] > 0) {
                $message .= ', ไม่พบโรงพยาบาล '.$plan['not_found'].' รายการ';
            }
            if ($plan['unresolved_factory'] > 0) {
                $message .= ', ไม่พบโรงกำจัด '.$plan['unresolved_factory'].' รายการ';
            }
            $message .= ')';

            return redirect()->route('hospitals.index')->with('success', $message);
        }

        $stats = $service->applyImportPlan($plan['planned']);
        $message = 'นำเข้าโรงกำจัดแล้ว '.$stats['updated'].' โรงพยาบาล';
        if ($plan['skipped_same'] > 0) {
            $message .= ' · ข้ามที่ตรงแล้ว '.$plan['skipped_same'].' รายการ';
        }
        if ($plan['not_found'] > 0) {
            $message .= ' · ไม่พบโรงพยาบาล '.$plan['not_found'].' รายการ';
        }
        if ($plan['unresolved_factory'] > 0) {
            $message .= ' · ไม่พบโรงกำจัด '.$plan['unresolved_factory'].' รายการ';
        }

        return redirect()->route('hospitals.index')->with('success', $message);
    }

    /**
     * @return list<array{hospital_id: int, factory_label: string}>
     */
    private function parseHospitalFactoryMappingUpload(Request $request): array
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        return (new HospitalFactoryMappingExcelImport)->parsePayloadFromPath(
            $request->file('file')->getRealPath()
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            Hospital::class,
            'hospitals.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (Hospital $hospital) => $this->deleteHospitalRecord($hospital)
        );
    }

    /**
     * ลบรายการเดียว: ใช้งานอยู่ → ระงับ (soft) | ระงับแล้ว → ลบถาวร (ถ้าไม่มีข้อมูลอ้างอิง)
     */
    private function deleteHospitalRecord(Hospital $hospital): bool
    {
        return $this->deleteWithInactiveThenPermanent(
            $hospital,
            ['updated_by' => auth()->id()],
            fn (Hospital $h) => $this->assertHospitalCanBePermanentlyDeleted($h)
        );
    }

    private function assertHospitalCanBePermanentlyDeleted(Hospital $hospital): void
    {
        if ($hospital->transactions()->exists()) {
            throw new \RuntimeException('มีธุรกรรมอ้างอิงอยู่');
        }

        if ($hospital->contracts()->exists()) {
            throw new \RuntimeException('มีสัญญาอ้างอิงอยู่');
        }

        if (Printer::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีปริ๊นเตอร์ผูกกับโรงพยาบาลนี้');
        }

        if (Scale::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีเครื่องชั่งผูกกับโรงพยาบาลนี้');
        }

        if (TankQrcode::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีถังขยะผูกกับโรงพยาบาลนี้');
        }
    }

    private function buildHospitalIndexQuery(Request $request): Builder
    {
        $newHospitalThreshold = now()->subMonth();
        $query = Hospital::with([
            'hospitalType:id,type_name',
            'parentZone.parentZone',
            'parentZone.thailandProvinces',
            'activeLineRecipients' => fn ($q) => $q
                ->select('id', 'hospital_id', 'display_name', 'line_user_id')
                ->orderBy('id')
                ->limit(3),
        ])->withCount([
            'activeLineRecipients as active_line_recipients_count',
            'activeTransactions as active_collection_transactions_count',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('hospital_name', 'like', "%{$search}%")
                    ->orWhere('hospital_code', 'like', "%{$search}%")
                    ->orWhere('tel', 'like', "%{$search}%")
                    ->orWhereHas('emails', fn ($q) => $q->where('inactive', 0)->where('email', 'like', "%{$search}%"))
                    ->orWhereHas('emails', function ($eq) use ($search) {
                        $eq->where('inactive', 0)->where('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('hospitalType', function ($t) use ($search) {
                        $t->where('type_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'suspended') {
                $query->where('inactive', 1);
            } elseif ($request->status === 'new') {
                $query->where('inactive', 0)
                    ->where('created_at', '>=', $newHospitalThreshold);
            }
        } else {
            $query->where('inactive', 0);
        }

        if ($request->filled('zone')) {
            $zoneId = (int) $request->zone;
            $query->where(function ($q) use ($zoneId) {
                $q->where('parent_zone_id', $zoneId)
                    ->orWhereHas('parentZone', function ($p) use ($zoneId) {
                        $p->where('parent_id', $zoneId);
                    });
            });
        }

        if ($request->filled('type')) {
            $query->whereHas('hospitalType', function ($t) use ($request) {
                $t->where('type_name', $request->type);
            });
        }

        $this->applyHospitalRegionStatusFilter($query, $request);

        $this->applyHospitalOperationalFilters($query, $request);

        return $query;
    }

    /**
     * When the index has no extra filters, row counts match summary stat buckets.
     *
     * @param  array<string, int>  $stats
     */
    private function hospitalIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($this->hospitalIndexUsesComplexFilters($request)) {
            return null;
        }

        if ($request->filled('operational')) {
            return match ($request->input('operational')) {
                'schedule_strict' => $stats['strict'],
                'has_schedule' => $stats['has_schedule'],
                'no_schedule' => max(0, $stats['active'] - $stats['has_schedule']),
                'line_linked' => $stats['line_linked'],
                'line_not_linked' => $stats['line_not_linked'],
                'line_notify' => $stats['line_notify'],
                'contract_expiring' => $stats['contract_expiring'],
                'line_no_coords' => $stats['line_no_coords'],
                'no_coords' => $stats['no_coords'],
                'no_route' => $stats['no_route'],
                'strict_no_schedule' => $stats['strict_no_schedule'],
                'data_review' => $stats['data_review'],
                default => null,
            };
        }

        if ($request->boolean('schedule_strict')) {
            return $stats['strict'];
        }

        if ($request->has('has_schedule')) {
            return $request->boolean('has_schedule') ? $stats['has_schedule'] : max(0, $stats['active'] - $stats['has_schedule']);
        }

        if ($request->has('line_linked')) {
            return $request->boolean('line_linked') ? $stats['line_linked'] : $stats['line_not_linked'];
        }

        if ($request->boolean('line_notify')) {
            return $stats['line_notify'];
        }

        if ($request->boolean('contract_expiring')) {
            return $stats['contract_expiring'];
        }

        if ($request->boolean('line_no_coords')) {
            return $stats['line_no_coords'];
        }

        if ($request->boolean('no_coords')) {
            return $stats['no_coords'];
        }

        if ($request->boolean('no_route')) {
            return $stats['no_route'];
        }

        if ($request->boolean('strict_no_schedule')) {
            return $stats['strict_no_schedule'];
        }

        if ($request->filled('region_status') && $request->input('region_status') === 'missing') {
            return $stats['missing_region'];
        }

        if ($request->filled('status')) {
            return match ($request->status) {
                'active' => $stats['active'],
                'suspended' => $stats['suspended'],
                'new' => $stats['new'],
                default => $stats['total'],
            };
        }

        return $stats['active'];
    }

    private function applyHospitalOperationalFilters(Builder $query, Request $request): void
    {
        if ($request->filled('operational')) {
            match ($request->input('operational')) {
                'schedule_strict' => $query->strictSchedule(),
                'has_schedule' => $query->withActiveCollectionTransactions(),
                'no_schedule' => $query->withoutActiveCollectionTransactions(),
                'line_linked' => $query->withActiveLineRecipients(),
                'line_not_linked' => $query->withoutActiveLineRecipients(),
                'line_notify' => $query->lineNotifyEnabled(),
                'contract_expiring' => $query->contractExpiringWithinDays(30),
                'line_no_coords' => $query->lineWithoutCoordinates(),
                'no_coords' => $query->withoutCoordinates(),
                'no_route' => $query->withoutWorkRoute(),
                'strict_no_schedule' => $query->strictSchedule()->withoutScheduleContent(),
                'data_review' => $query->needsDataReview(),
                default => null,
            };

            return;
        }

        if ($request->boolean('schedule_strict')) {
            $query->strictSchedule();
        }

        if ($request->has('has_schedule')) {
            if ($request->boolean('has_schedule')) {
                $query->withActiveCollectionTransactions();
            } else {
                $query->withoutActiveCollectionTransactions();
            }
        }

        if ($request->has('line_linked')) {
            if ($request->boolean('line_linked')) {
                $query->withActiveLineRecipients();
            } else {
                $query->withoutActiveLineRecipients();
            }
        }

        if ($request->boolean('line_notify')) {
            $query->lineNotifyEnabled();
        }

        if ($request->boolean('contract_expiring')) {
            $query->contractExpiringWithinDays(30);
        }

        if ($request->boolean('line_no_coords')) {
            $query->lineWithoutCoordinates();
        }

        if ($request->boolean('no_coords')) {
            $query->withoutCoordinates();
        }

        if ($request->boolean('no_route')) {
            $query->withoutWorkRoute();
        }

        if ($request->boolean('strict_no_schedule')) {
            $query->strictSchedule()->withoutScheduleContent();
        }
    }

    private function hospitalIndexUsesComplexFilters(Request $request): bool
    {
        return $request->filled('search')
            || $request->filled('zone')
            || $request->filled('type')
            || $request->filled('region_status')
            || $request->filled('operational')
            || ($request->filled('status') && $this->hospitalIndexOperationalFilterCount($request) > 0)
            || $this->hospitalIndexOperationalFilterCount($request) > 1;
    }

    private function applyHospitalRegionStatusFilter(Builder $query, Request $request): void
    {
        if (! $request->filled('region_status')) {
            return;
        }

        match ($request->input('region_status')) {
            'missing' => $query->whereNull('parent_zone_id'),
            'assigned' => $query->whereNotNull('parent_zone_id'),
            default => null,
        };
    }

    /** @return int จำนวนตัวกรองการดำเนินงานที่เปิดพร้อมกัน (มากกว่า 1 = ต้องนับจาก query จริง) */
    private function hospitalIndexOperationalFilterCount(Request $request): int
    {
        $count = 0;

        if ($request->boolean('schedule_strict')) {
            $count++;
        }
        if ($request->has('has_schedule')) {
            $count++;
        }
        if ($request->has('line_linked')) {
            $count++;
        }
        if ($request->boolean('line_notify')) {
            $count++;
        }
        if ($request->boolean('contract_expiring')) {
            $count++;
        }
        if ($request->boolean('line_no_coords')) {
            $count++;
        }
        if ($request->boolean('no_coords')) {
            $count++;
        }
        if ($request->boolean('no_route')) {
            $count++;
        }
        if ($request->boolean('strict_no_schedule')) {
            $count++;
        }

        return $count;
    }

    /**
     * AJAX search for hospital suggestions
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        try {
            $hospitals = Hospital::with(['parentZone.parentZone', 'hospitalType:id,type_name'])
                ->where('inactive', 0)
                ->where(function ($q) use ($query) {
                    $q->where('hospital_name', 'like', "%{$query}%")
                        ->orWhere('hospital_code', 'like', "%{$query}%")
                        ->orWhere('tel', 'like', "%{$query}%")
                        ->orWhereHas('emails', fn ($q) => $q->where('inactive', 0)->where('email', 'like', "%{$query}%"))
                        ->orWhereHas('emails', function ($eq) use ($query) {
                            $eq->where('inactive', 0)->where('email', 'like', "%{$query}%");
                        })
                        ->orWhereHas('hospitalType', function ($t) use ($query) {
                            $t->where('type_name', 'like', "%{$query}%");
                        });
                })
                ->limit(10)
                ->get()
                ->map(function (Hospital $hospital) {
                    $pz = $hospital->parentZone;
                    $zone = 'ไม่ระบุเขต';
                    if ($pz) {
                        if ($pz->parent_id && $pz->relationLoaded('parentZone') && $pz->parentZone) {
                            $zone = $pz->parentZone->parent_zone_name.' / '.$pz->parent_zone_name;
                        } else {
                            $zone = $pz->parent_zone_name;
                        }
                    }

                    return [
                        'id' => $hospital->id,
                        'name' => $hospital->hospital_name,
                        'code' => $hospital->hospital_code,
                        'tel' => $hospital->tel,
                        'email' => $hospital->resolvedPrimaryEmail(),
                        'type' => $hospital->resolvedHospitalType(),
                        'zone' => $zone,
                        'url' => route('hospitals.show', $hospital->id),
                    ];
                });

            return response()->json($hospitals);
        } catch (\Exception $e) {
            \Log::error('Hospital search error: '.$e->getMessage());

            return response()->json([]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Hospital::class);

        $regions = $this->orderedActiveRegions();
        $routesByRegionId = $this->routesByRegionIdPayload();
        $hospitalTypes = $this->activeHospitalTypesForForm();

        $linePendingLinks = $this->linePendingLinksForForm();

        $allRoutes = $this->allRoutesForHospitalForm();
        $allFactories = $this->factoriesForHospitalForm();

        return view('hospitals.create', compact('regions', 'routesByRegionId', 'allRoutes', 'allFactories', 'hospitalTypes', 'linePendingLinks'));
    }

    /**
     * Create a hospital type from the hospital form modal.
     */
    public function ajaxStoreHospitalType(Request $request): JsonResponse
    {
        if (! SchemaCache::hasTable('tb_hospital_type')) {
            return response()->json([
                'message' => 'ยังไม่ได้ติดตั้งตารางประเภทโรงพยาบาล — รัน php artisan migrate',
            ], 503);
        }

        try {
            $validated = $request->validate(
                $this->hospitalTypeNameRules(),
                $this->hospitalTypeNameMessages()
            );
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return response()->json([
                'message' => $first ?: 'กรุณาตรวจสอบข้อมูลที่กรอก',
                'errors' => $e->errors(),
            ], 422);
        }

        $type = HospitalType::create([
            'type_name' => trim($validated['type_name']),
            'inactive' => 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'เพิ่มประเภทโรงพยาบาลเรียบร้อยแล้ว',
            'type' => [
                'id' => $type->id,
                'name' => $type->type_name,
            ],
        ]);
    }

    /**
     * Create a route (สายงาน) under a region from the hospital form modal.
     */
    public function ajaxStoreRoute(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'parent_id' => [
                    'required',
                    'integer',
                    Rule::exists('tb_parent_zone', 'id')->where(function ($q) {
                        $q->whereNull('parent_id')->where('inactive', 0);
                    }),
                ],
                'parent_zone_code' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('tb_parent_zone', 'parent_zone_code'),
                ],
                'parent_zone_name' => 'required|string|max:255',
                'inactive' => 'boolean',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'กรุณาตรวจสอบข้อมูลที่กรอก',
                'errors' => $e->errors(),
            ], 422);
        }

        $route = ParentZone::create([
            'parent_id' => (int) $validated['parent_id'],
            'parent_zone_code' => $validated['parent_zone_code'],
            'parent_zone_name' => $validated['parent_zone_name'],
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'เพิ่มสายงานเรียบร้อยแล้ว',
            'region_id' => $route->parent_id,
            'route' => [
                'id' => $route->id,
                'label' => $route->parent_zone_name,
                'code' => $route->parent_zone_code,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Hospital::class);

        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => ['nullable', 'email', 'max:255'],
            'route_id' => ['nullable', 'integer', Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->where(function ($qq) {
                $qq->whereNotNull('parent_id')->orWhere('applies_all_regions', true);
            })->where('inactive', 0))],
            'region_id' => ['nullable', 'integer'],
            'hospital_type' => $this->hospitalTypeValidationRules(),
            'collection_schedule_json' => ['nullable', 'string', 'max:16000'],
            'collection_schedule_strict' => ['nullable', 'boolean'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'contract_document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
            'line_near_distance_km' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'line_recipients_json' => ['nullable', 'string', 'max:32000'],
            'map_coords' => ['required', 'string', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'billing_rate_type' => ['nullable', 'string', Rule::in(array_keys(HospitalBillingRateType::options()))],
            'billing_rate_amount' => ['nullable', 'numeric', 'min:0'],
            'billing_monthly_cap_kg' => ['nullable', 'numeric', 'min:0'],
            'billing_note' => ['nullable', 'string', 'max:2000'],
            'customer_confirm_pin' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'customer_sign_mode' => ['nullable', 'string', Rule::in(['inherit', 'signature', 'pin', 'none', ''])],
            'default_factory_id' => ['nullable', 'integer', Rule::exists('tb_factory', 'id')->where('inactive', 0)],
            'default_tankcar' => ['nullable', 'string', Rule::in(['N', 'Y', 'X'])],
        ], [
            'map_coords.required' => 'กรุณาระบุพิกัดสถานที่ — กรอกละติจูด,ลองจิจูด หรือเลือกจากแผนที่',
            'customer_confirm_pin.regex' => 'PIN ลูกค้าต้องเป็นตัวเลข 6 หลัก',
            'customer_sign_mode.in' => 'วิธียืนยันลูกค้าไม่ถูกต้อง',
            'default_tankcar.in' => 'สถานะการขนย้ายถังเริ่มต้นไม่ถูกต้อง',
        ]);

        try {
            $parentZoneId = $this->validateAndResolveParentZoneId($request);
            $this->assertDefaultFactoryAllowed($request);
            $collectionSchedule = $this->resolveCollectionScheduleFromRequest($request);
            $coordinates = $this->resolveCoordinatesFromRequest($request);
            $billing = $this->resolveBillingFromRequest($request);

            DB::beginTransaction();

            $hospital = Hospital::create([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'hospital_code' => $request->hospital_code,
                'payment_type1' => $billing['payment_type1'],
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'billing_rate_amount' => $billing['billing_rate_amount'],
                'billing_monthly_cap_kg' => $billing['billing_monthly_cap_kg'],
                'billing_note' => $billing['billing_note'],
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
                'address' => $request->filled('address') ? trim((string) $request->address) : null,
                'time_in' => $this->normalizeHospitalTime($request->time_in, 'time_in'),
                'time_out' => $this->normalizeHospitalTime($request->time_out, 'time_out'),
                'note' => $request->note,
                'collection_schedule' => $collectionSchedule['collection_schedule'],
                'collection_schedule_note' => $collectionSchedule['collection_schedule_note'],
                'collection_schedule_strict' => $request->boolean('collection_schedule_strict'),
                'contract_start_date' => $request->filled('contract_start_date') ? $request->date('contract_start_date') : null,
                'contract_end_date' => $request->filled('contract_end_date') ? $request->date('contract_end_date') : null,
                'parent_zone_id' => $parentZoneId,
                'default_factory_id' => $request->filled('default_factory_id') ? (int) $request->default_factory_id : null,
                'default_tankcar' => $request->filled('default_tankcar') ? strtoupper((string) $request->default_tankcar) : null,
                'line_notify_enabled' => true,
                'line_near_distance_km' => $request->filled('line_near_distance_km')
                    ? $request->line_near_distance_km
                    : null,
                'customer_sign_mode' => $this->resolveCustomerSignModeFromRequest($request),
                'inactive' => 0,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $this->storeContractDocumentIfUploaded($request, $hospital);
            $this->persistLineRecipientsFromStash($hospital, $request->input('line_recipients_json'));
            $this->applyCustomerConfirmPinFromRequest($hospital, $request);
            $fresh = $hospital->fresh();
            app(HospitalTypeSyncService::class)->afterSave($fresh, $request->input('hospital_type'));
            app(HospitalEmailSyncService::class)->afterSave($fresh, HospitalEmailPayload::fromRequest($request));

            DB::commit();

            return $this->redirectAfterHospitalSave(
                $request,
                $hospital,
                'เพิ่มโรงพยาบาลเรียบร้อยแล้ว'
            );

        } catch (ValidationException $e) {
            return $this->redirectAfterHospitalStoreFailure($hospital ?? null)
                ->withInput()
                ->withErrors($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->redirectAfterHospitalStoreFailure($hospital ?? null)
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาด: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Hospital $hospital, Request $request, HospitalCollectionStatsService $collectionStats)
    {
        $this->authorize('view', $hospital);

        $hospital->load([
            'hospitalType:id,type_name',
            'parentZone.parentZone',
            'parentZone.thailandProvinces',
            'emails' => fn ($q) => $q->where('inactive', 0)->orderByDesc('is_primary')->orderBy('label'),
            'lineRecipients' => fn ($q) => $q->orderByDesc('is_active')->orderBy('id'),
        ]);

        $statsFilter = $collectionStats->resolveFilter($request);
        $collectionReport = $collectionStats->aggregateReport($hospital->id, $statsFilter);
        $dashboardMetrics = $collectionStats->dashboardMetrics(
            $hospital->id,
            $statsFilter,
            $collectionReport['totals'],
        );
        $linkedTanks = $collectionStats->linkedTanksSummary($hospital->id);
        $factoryMapping = app(HospitalFactoryMappingService::class)->resolveForHospital($hospital);
        $factoriesById = Factory::query()
            ->whereIn('id', array_values(array_unique(array_merge(
                $factoryMapping['default_factory_ids'] ?? [],
                $factoryMapping['contract_factory_ids'],
                $factoryMapping['plan_factory_ids'],
                $factoryMapping['route_factory_ids'],
                $factoryMapping['latest_transaction'] ? [$factoryMapping['latest_transaction']['factory_id']] : [],
            ))))
            ->get(['id', 'full_name', 'shot_name'])
            ->keyBy('id');

        return view('hospitals.show', compact(
            'hospital',
            'statsFilter',
            'collectionReport',
            'dashboardMetrics',
            'linkedTanks',
            'factoryMapping',
            'factoriesById',
        ));
    }

    /**
     * รายการเก็บขนของโรงพยาบาล — ค้นจาก รพ. แล้วเลือกแก้ไขรายการล่วงหน้าได้
     */
    public function collectionJobs(
        Request $request,
        Hospital $hospital,
        TransactionUnifiedQueryService $unified,
        TransactionRecurrenceSeriesService $seriesService,
    ) {
        $request->merge(['hospital_id' => (string) $hospital->id]);

        $seriesId = $request->input('series_id');
        $seriesMode = is_string($seriesId) && $seriesId !== '';
        $anchor = null;
        $seriesContext = null;

        if ($seriesMode) {
            $anchor = Transaction::query()
                ->with('hospital:id,hospital_name')
                ->where('recurrence_series_id', $seriesId)
                ->where('hospital_id', $hospital->id)
                ->orderBy('recurrence_index')
                ->first();

            if ($anchor === null) {
                abort(404, 'ไม่พบชุดรายการล่วงหน้าของโรงพยาบาลนี้');
            }

            $anchorId = $request->integer('anchor');
            if ($anchorId > 0) {
                $anchorCandidate = Transaction::query()
                    ->where('recurrence_series_id', $seriesId)
                    ->where('hospital_id', $hospital->id)
                    ->where('id', $anchorId)
                    ->first();
                if ($anchorCandidate !== null) {
                    $anchor = $anchorCandidate;
                }
            }

            $seriesContext = $seriesService->contextForTransaction($anchor);
            $seriesContext['series']?->loadMissing(['hospital:id,hospital_name', 'creator:id,full_name']);
        }

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (! $startDate) {
            $startDate = ($seriesMode && ($seriesContext['series'] ?? null))
                ? $seriesContext['series']->doc_date_start->format('Y-m-d')
                : now()->subMonth()->format('Y-m-d');
        }
        if (! $endDate) {
            $endDate = ($seriesMode && ($seriesContext['series'] ?? null))
                ? $seriesContext['series']->repeat_until->format('Y-m-d')
                : now()->addYear()->format('Y-m-d');
        }

        $query = $unified->indexTableAlias($request, $startDate, $endDate, 't')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->where('t.hospital_id', $hospital->id)
            ->selectRaw('t.*, h.hospital_name, h.parent_zone_id as hospital_parent_zone_id, f.full_name as factory_name');

        if ($seriesMode) {
            $query->where('t.recurrence_series_id', $seriesId);
        }

        $unified->applyIndexFilters($query, $request, $startDate, $endDate, 't');

        if ($seriesMode) {
            $query->orderBy('t.recurrence_index')->orderBy('t.doc_date')->orderBy('t.time_in');
        } else {
            $query->orderBy('t.doc_date')->orderBy('t.time_in');
        }

        $transactions = $query
            ->paginate($seriesMode ? 500 : 20)
            ->withQueryString();

        $this->hydrateTransactionIndexRows($transactions);

        $returnTo = route('hospitals.collection-jobs', array_filter(array_merge(
            ['hospital' => $hospital->id],
            $request->only(['start_date', 'end_date', 'status', 'search', 'page', 'series_id', 'anchor'])
        ), static fn ($value) => $value !== null && $value !== ''));

        return view('hospitals.collection-jobs', compact(
            'hospital',
            'transactions',
            'startDate',
            'endDate',
            'request',
            'returnTo',
            'seriesMode',
            'seriesId',
            'seriesContext',
            'anchor',
        ));
    }

    /**
     * @param  LengthAwarePaginator<int, object>  $transactions
     */
    private function hydrateTransactionIndexRows(LengthAwarePaginator $transactions): void
    {
        app(TransactionIndexRowHydrator::class)->hydrate($transactions);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Hospital $hospital)
    {
        $this->authorize('update', $hospital);

        $regions = $this->orderedActiveRegions();
        $routesByRegionId = $this->routesByRegionIdPayload();

        $initialRegionId = null;
        $initialRouteId = null;
        $hospital->loadMissing('parentZone');
        $pz = $hospital->parentZone;
        if ($pz) {
            if ($pz->isRoute()) {
                $initialRegionId = $pz->parent_id;
                $initialRouteId = $pz->id;
            } elseif ($pz->isRegion()) {
                $initialRegionId = $pz->id;
                $initialRouteId = null;
            }
        }

        $hospitalTypes = $this->activeHospitalTypesForForm($hospital->resolvedHospitalType());
        $hospital->load(['lineRecipients' => fn ($q) => $q->orderByDesc('is_active')->orderBy('id')]);
        $lineMessaging = app(LineMessagingService::class);
        foreach ($hospital->lineRecipients as $recipient) {
            if (blank($recipient->line_picture_url)) {
                $resolved = $lineMessaging->resolveProfileFields(
                    $recipient->line_user_id,
                    $recipient->display_name,
                    null,
                );
                if (filled($resolved['pictureUrl'])) {
                    $recipient->update([
                        'line_picture_url' => $resolved['pictureUrl'],
                        'display_name' => $recipient->display_name ?: $resolved['displayName'],
                    ]);
                }
            }
        }
        $linePendingLinks = $this->linePendingLinksForForm($hospital);

        $allRoutes = $this->allRoutesForHospitalForm();
        $allFactories = $this->factoriesForHospitalForm();
        $selectedFactoryId = $this->resolveInitialFactoryIdForForm($hospital);

        return view('hospitals.edit', compact(
            'hospital',
            'regions',
            'routesByRegionId',
            'allRoutes',
            'allFactories',
            'selectedFactoryId',
            'initialRegionId',
            'initialRouteId',
            'hospitalTypes',
            'linePendingLinks',
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Hospital $hospital)
    {
        $this->authorize('update', $hospital);

        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => ['nullable', 'email', 'max:255'],
            'route_id' => ['nullable', 'integer', Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->where(function ($qq) {
                $qq->whereNotNull('parent_id')->orWhere('applies_all_regions', true);
            })->where('inactive', 0))],
            'region_id' => ['nullable', 'integer'],
            'hospital_type' => $this->hospitalTypeValidationRules(),
            'collection_schedule_json' => ['nullable', 'string', 'max:16000'],
            'collection_schedule_strict' => ['nullable', 'boolean'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'contract_document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
            'remove_contract_document' => ['nullable', 'boolean'],
            'line_near_distance_km' => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'map_coords' => ['required', 'string', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'billing_rate_type' => ['nullable', 'string', Rule::in(array_keys(HospitalBillingRateType::options()))],
            'billing_rate_amount' => ['nullable', 'numeric', 'min:0'],
            'billing_monthly_cap_kg' => ['nullable', 'numeric', 'min:0'],
            'billing_note' => ['nullable', 'string', 'max:2000'],
            'customer_confirm_pin' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'customer_sign_mode' => ['nullable', 'string', Rule::in(['inherit', 'signature', 'pin', 'none', ''])],
            'default_factory_id' => ['nullable', 'integer', Rule::exists('tb_factory', 'id')->where('inactive', 0)],
            'default_tankcar' => ['nullable', 'string', Rule::in(['N', 'Y', 'X'])],
        ], [
            'map_coords.required' => 'กรุณาระบุพิกัดสถานที่ — กรอกละติจูด,ลองจิจูด หรือเลือกจากแผนที่',
            'customer_confirm_pin.regex' => 'PIN ลูกค้าต้องเป็นตัวเลข 6 หลัก',
            'customer_sign_mode.in' => 'วิธียืนยันลูกค้าไม่ถูกต้อง',
            'default_tankcar.in' => 'สถานะการขนย้ายถังเริ่มต้นไม่ถูกต้อง',
        ]);

        try {
            $parentZoneId = $this->validateAndResolveParentZoneId($request);
            $this->assertDefaultFactoryAllowed($request, $hospital);
            $collectionSchedule = $this->resolveCollectionScheduleFromRequest($request);
            $coordinates = $this->resolveCoordinatesFromRequest($request);
            $billing = $this->resolveBillingFromRequest($request);

            DB::beginTransaction();

            $hospital->update([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'hospital_code' => $request->hospital_code,
                'payment_type1' => $billing['payment_type1'],
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'billing_rate_amount' => $billing['billing_rate_amount'],
                'billing_monthly_cap_kg' => $billing['billing_monthly_cap_kg'],
                'billing_note' => $billing['billing_note'],
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
                'address' => $request->filled('address') ? trim((string) $request->address) : null,
                'time_in' => $this->normalizeHospitalTime($request->time_in, 'time_in'),
                'time_out' => $this->normalizeHospitalTime($request->time_out, 'time_out'),
                'note' => $request->note,
                'collection_schedule' => $collectionSchedule['collection_schedule'],
                'collection_schedule_note' => $collectionSchedule['collection_schedule_note'],
                'collection_schedule_strict' => $request->boolean('collection_schedule_strict'),
                'contract_start_date' => $request->filled('contract_start_date') ? $request->date('contract_start_date') : null,
                'contract_end_date' => $request->filled('contract_end_date') ? $request->date('contract_end_date') : null,
                'parent_zone_id' => $parentZoneId,
                'default_factory_id' => $request->filled('default_factory_id') ? (int) $request->default_factory_id : null,
                'default_tankcar' => $request->filled('default_tankcar') ? strtoupper((string) $request->default_tankcar) : null,
                'line_notify_enabled' => true,
                'line_near_distance_km' => $request->filled('line_near_distance_km')
                    ? $request->line_near_distance_km
                    : null,
                'customer_sign_mode' => $this->resolveCustomerSignModeFromRequest($request),
                'updated_by' => auth()->id(),
            ]);

            if ($request->hasFile('contract_document')) {
                $this->storeContractDocumentIfUploaded($request, $hospital);
            } elseif ($request->boolean('remove_contract_document')) {
                $this->deleteStoredContractDocument($hospital);
                $hospital->update([
                    'contract_document_path' => null,
                    'contract_document_original_name' => null,
                ]);
            }

            $fresh = $hospital->fresh();
            app(HospitalTypeSyncService::class)->afterSave($fresh, $request->input('hospital_type'));
            app(HospitalEmailSyncService::class)->afterSave($fresh, HospitalEmailPayload::fromRequest($request));
            $this->applyCustomerConfirmPinFromRequest($hospital, $request);

            DB::commit();

            return $this->redirectAfterHospitalSave(
                $request,
                $hospital,
                'บันทึกข้อมูลโรงพยาบาลเรียบร้อยแล้ว'
            );

        } catch (ValidationException $e) {
            return redirect()
                ->to(route('hospitals.edit', ['hospital' => $hospital->getKey()], false))
                ->withInput()
                ->withErrors($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->to(route('hospitals.edit', ['hospital' => $hospital->getKey()], false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาด: '.$e->getMessage());
        }
    }

    /**
     * ดาวน์โหลดเอกสารสัญญาที่แนบไว้
     */
    public function downloadContractDocument(Hospital $hospital)
    {
        if (! $hospital->contract_document_path) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($hospital->contract_document_path)) {
            abort(404);
        }

        $filename = $hospital->contract_document_original_name ?: basename($hospital->contract_document_path);

        return response()->download($disk->path($hospital->contract_document_path), $filename);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Hospital $hospital): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $hospital);

        try {
            DB::beginTransaction();

            $wasActive = $this->deleteHospitalRecord($hospital);

            DB::commit();

            return $this->respondInactiveAwareDestroy(
                $request,
                'hospitals.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $wasActive,
                'ระงับโรงพยาบาลเรียบร้อยแล้ว',
                'ลบโรงพยาบาลออกจากระบบเรียบร้อยแล้ว'
            );

        } catch (\RuntimeException $e) {
            DB::rollBack();

            return $this->respondInactiveAwareDestroyError(
                $request,
                'hospitals.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $e
            );
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
                ], 422);
            }

            return back()->with('error', 'เกิดข้อผิดพลาด: '.$e->getMessage());
        }
    }

    /**
     * @return Collection<int, ParentZone>
     */
    protected function orderedActiveRegions()
    {
        $regions = ParentZone::regions()->active()->get();
        $order = ParentZone::STANDARD_REGION_CODES;

        return $regions->sortBy(function (ParentZone $r) use ($order) {
            $i = array_search($r->parent_zone_code, $order, true);

            return $i === false ? 999 : $i;
        })->values();
    }

    /**
     * @return array<int, string|Exists>
     */
    protected function hospitalTypeValidationRules(): array
    {
        $rules = ['required', 'string', 'max:50'];

        if (SchemaCache::hasTable('tb_hospital_type')) {
            $rules[] = Rule::exists('tb_hospital_type', 'type_name')->where('inactive', 0);
        }

        return $rules;
    }

    /**
     * @return Collection<int, string>
     */
    protected function hospitalTypesForFilter(): Collection
    {
        if (! SchemaCache::hasTable('tb_hospital_type')) {
            return collect();
        }

        return HospitalType::active()->orderBy('type_name')->pluck('type_name');
    }

    /**
     * Active types for create/edit dropdown; includes current value if missing from master.
     *
     * @return Collection<int, HospitalType|object{type_name: string}>
     */
    protected function activeHospitalTypesForForm(?string $currentType = null): Collection
    {
        if (! SchemaCache::hasTable('tb_hospital_type')) {
            return collect(['รัฐบาล', 'เอกชน', 'มหาวิทยาลัย', 'ทหาร'])
                ->map(fn (string $name) => (object) ['type_name' => $name]);
        }

        $types = HospitalType::active()->orderBy('type_name')->get();

        if ($currentType !== null && $currentType !== '' && ! $types->contains('type_name', $currentType)) {
            $types->push((object) [
                'type_name' => $currentType,
            ]);
            $types = $types->sortBy('type_name')->values();
        }

        return $types;
    }

    /**
     * @return array<string, list<array{id: int, label: string, code: string|null}>>
     */
    protected function routesByRegionIdPayload(): array
    {
        $routes = ParentZone::routes()
            ->active()
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name')
            ->get(['id', 'parent_id', 'parent_zone_name', 'parent_zone_code']);

        return $routes->groupBy(fn (ParentZone $z) => (string) $z->parent_id)
            ->map(fn ($group) => $group->map(fn (ParentZone $z) => [
                'id' => $z->id,
                'label' => $z->parent_zone_name,
                'code' => $z->parent_zone_code,
            ])->values()->all())
            ->toArray();
    }

    /**
     * @throws ValidationException
     */
    /**
     * รีเฟรชรายการ LINE รอผูก (ทัก OA แล้ว) — ใช้จากฟอร์มเพิ่ม/แก้ไขโรงพยาบาลโดยไม่รีโหลดทั้งหน้า
     */
    public function refreshLinePendingLinks(Request $request, ?Hospital $hospital = null): JsonResponse
    {
        $extraExclude = $request->input('exclude', []);
        if (is_string($extraExclude)) {
            $extraExclude = array_filter(array_map('trim', explode(',', $extraExclude)));
        }
        if (! is_array($extraExclude)) {
            $extraExclude = [];
        }

        $links = $this->linePendingLinksForForm($hospital, $extraExclude);

        return response()->json([
            'success' => true,
            'pending' => $this->serializeLinePendingLinks($links),
            'count' => $links->count(),
        ]);
    }

    /**
     * @param  list<string>  $extraExclude
     */
    protected function linePendingLinksForForm(?Hospital $hospital = null, array $extraExclude = []): Collection
    {
        $exclude = array_values(array_filter($extraExclude));
        if ($hospital !== null) {
            $hospital->loadMissing('lineRecipients');
            $exclude = array_values(array_unique(array_merge(
                $exclude,
                $hospital->lineRecipients->pluck('line_user_id')->filter()->all()
            )));
        }

        $links = LinePendingLink::query()
            ->when($exclude !== [], fn ($q) => $q->whereNotIn('line_user_id', $exclude))
            ->orderByDesc('last_seen_at')
            ->limit(30)
            ->get();

        app(LineMessagingService::class)->enrichPendingLinksWithoutProfile($links, 30);

        return $links;
    }

    /**
     * @return list<array{line_user_id: string, display_name: ?string, line_picture_url: ?string, last_seen_at: ?string}>
     */
    protected function serializeLinePendingLinks(Collection $links): array
    {
        return $links->map(fn (LinePendingLink $pending) => [
            'line_user_id' => $pending->line_user_id,
            'display_name' => $pending->display_name,
            'line_picture_url' => $pending->line_picture_url,
            'last_seen_at' => $pending->last_seen_at?->format('d/m/Y H:i'),
        ])->values()->all();
    }

    private function redirectAfterHospitalStoreFailure(?Hospital $hospital): RedirectResponse
    {
        if ($hospital instanceof Hospital && $hospital->getKey()) {
            return redirect()->to(route('hospitals.edit', ['hospital' => $hospital->getKey()], false));
        }

        return redirect()->to($this->relativeRoute('hospitals.create'));
    }

    private function redirectAfterHospitalSave(Request $request, Hospital $hospital, string $message): RedirectResponse
    {
        return $this->redirectAfterFormSave(
            $request,
            ['hospitals.index', 'hospitals.create', 'hospitals.edit', 'hospitals.show'],
            $this->relativeRoute('hospitals.edit', ['hospital' => $hospital->getKey()]),
            $message
        );
    }

    protected function validateAndResolveParentZoneId(Request $request): ?int
    {
        if (! $request->filled('route_id')) {
            return null;
        }

        $route = ParentZone::routes()->active()->find((int) $request->route_id);
        if (! $route) {
            throw ValidationException::withMessages(['route_id' => 'สายงานที่เลือกไม่ถูกต้องหรือถูกระงับ']);
        }

        $request->merge(['region_id' => $route->parent_id]);

        return (int) $route->id;
    }

    /**
     * @return list<array{id: int, region_id: int|null, region_name: string, label: string, code: string|null}>
     */
    protected function allRoutesForHospitalForm(): array
    {
        return ParentZone::routes()
            ->active()
            ->with([ParentZone::routeLabelEager(), 'thailandProvinces'])
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name')
            ->get(ParentZone::ROUTE_LABEL_COLUMNS)
            ->map(fn (ParentZone $route) => [
                'id' => $route->id,
                'region_id' => $route->isAllRegionsRoute() ? null : ($route->parent_id !== null ? (int) $route->parent_id : null),
                'region_name' => $route->isAllRegionsRoute() ? 'ทุกภูมิภาค' : ($route->parentZone?->parent_zone_name ?? '—'),
                'label' => $route->routeHospitalDisplayLabel(),
                'code' => $route->parent_zone_code,
                'applies_all_regions' => $route->isAllRegionsRoute(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, full_name: string, parent_zone_id: int|null, region_id: int|null}>
     */
    protected function factoriesForHospitalForm(): array
    {
        return Factory::active()
            ->select('id', 'full_name', 'parent_zone_id')
            ->with([ParentZone::routeLabelEager(), 'regions:id'])
            ->orderBy('full_name')
            ->get()
            ->map(fn (Factory $factory) => [
                'id' => $factory->id,
                'full_name' => $factory->full_name,
                'parent_zone_id' => $factory->parent_zone_id,
                'region_id' => $factory->resolvedRegionId(),
            ])
            ->values()
            ->all();
    }

    protected function resolveInitialFactoryIdForForm(Hospital $hospital): ?int
    {
        if (SchemaCache::hasColumn('tb_hospital', 'default_factory_id')) {
            $saved = (int) ($hospital->default_factory_id ?? 0);
            if ($saved > 0) {
                return $saved;
            }
        }

        $mapping = app(HospitalFactoryMappingService::class)->resolveForHospital($hospital);
        $primaryIds = $mapping['primary_factory_ids'] ?? [];

        return $primaryIds !== [] ? (int) $primaryIds[0] : null;
    }

    protected function assertDefaultFactoryAllowed(Request $request, ?Hospital $hospital = null): void
    {
        if (! $request->filled('default_factory_id')) {
            return;
        }

        $factoryId = (int) $request->input('default_factory_id');
        if ($factoryId < 1) {
            return;
        }

        if (! Factory::query()->active()->whereKey($factoryId)->exists()) {
            throw ValidationException::withMessages([
                'default_factory_id' => 'โรงกำจัดที่เลือกไม่ถูกต้องหรือถูกระงับแล้ว',
            ]);
        }

        $routeId = (int) $request->input('route_id', 0);
        if ($routeId < 1) {
            return;
        }

        $route = ParentZone::query()->active()->find($routeId);
        if (! $route || ! $route->isRoute()) {
            return;
        }

        $hospitalForCheck = $hospital ?? new Hospital([
            'parent_zone_id' => $routeId,
        ]);

        $service = app(TransactionFactorySelectionService::class);
        if (! $service->factoryIsAllowed($route, $hospitalForCheck, [], $factoryId)) {
            throw ValidationException::withMessages([
                'default_factory_id' => 'โรงกำจัดที่เลือกไม่อยู่ในรายการที่อนุญาตสำหรับสายงานนี้',
            ]);
        }
    }

    protected function storeContractDocumentIfUploaded(Request $request, Hospital $hospital): void
    {
        if (! $request->hasFile('contract_document')) {
            return;
        }

        $this->deleteStoredContractDocument($hospital);

        $file = $request->file('contract_document');
        $path = $file->store('hospital-contracts/'.$hospital->id, 'public');

        $hospital->update([
            'contract_document_path' => $path,
            'contract_document_original_name' => $file->getClientOriginalName(),
        ]);
    }

    protected function deleteStoredContractDocument(Hospital $hospital): void
    {
        if (! $hospital->contract_document_path) {
            return;
        }

        Storage::disk('public')->delete($hospital->contract_document_path);
    }

    public function storeLineRecipient(Request $request, Hospital $hospital): JsonResponse
    {
        $data = $request->validate([
            'line_user_id' => ['required', 'string', 'max:64', 'regex:/^U[a-zA-Z0-9]+$/'],
            'display_name' => ['nullable', 'string', 'max:120'],
            'line_picture_url' => ['nullable', 'string', 'max:512'],
            'role' => ['nullable', 'string', Rule::in(['primary', 'backup'])],
        ], [
            'line_user_id.required' => 'กรุณาระบุ LINE userId',
            'line_user_id.regex' => 'LINE userId ต้องขึ้นต้นด้วย U ตามด้วยตัวอักษร/ตัวเลข (ได้จาก Webhook หลังลูกค้า Add Friend — ไม่ใช่ชื่อ LINE หรือ @username)',
            'line_user_id.max' => 'LINE userId ยาวเกินไป',
        ], [
            'line_user_id' => 'LINE userId',
            'display_name' => 'ชื่อแสดง',
        ]);

        $exists = HospitalLineRecipient::query()
            ->where('hospital_id', $hospital->id)
            ->where('line_user_id', $data['line_user_id'])
            ->exists();

        if ($exists) {
            LinePendingLink::query()->where('line_user_id', $data['line_user_id'])->delete();

            return response()->json([
                'success' => false,
                'message' => 'ผู้รับ LINE นี้ถูกเพิ่มในโรงพยาบาลนี้แล้ว',
            ], 422);
        }

        $lineMessaging = app(LineMessagingService::class);
        $resolved = $lineMessaging->resolveProfileFields(
            $data['line_user_id'],
            $data['display_name'] ?? null,
            $data['line_picture_url'] ?? null,
        );

        $recipient = HospitalLineRecipient::create([
            'hospital_id' => $hospital->id,
            'line_user_id' => $data['line_user_id'],
            'display_name' => $resolved['displayName'],
            'line_picture_url' => $resolved['pictureUrl'],
            'role' => $data['role'] ?? 'primary',
            'is_active' => true,
            'linked_at' => now(),
            'linked_by' => auth()->id(),
            'opt_in_at' => now(),
        ]);

        LinePendingLink::query()->where('line_user_id', $data['line_user_id'])->delete();

        AuditLogRecorder::recordWorkflow(
            'line_recipient_add',
            'hospitals.line-recipients.store',
            $hospital,
            [
                'line_user_id' => $recipient->line_user_id,
                'display_name' => $recipient->display_name,
            ],
        );

        return response()->json([
            'success' => true,
            'recipient' => [
                'id' => $recipient->id,
                'line_user_id' => $recipient->line_user_id,
                'display_name' => $recipient->display_name,
                'line_picture_url' => $recipient->line_picture_url,
                'role' => $recipient->role,
                'is_active' => $recipient->is_active,
            ],
        ]);
    }

    public function destroyLineRecipient(Hospital $hospital, HospitalLineRecipient $recipient): JsonResponse
    {
        if ((int) $recipient->hospital_id !== (int) $hospital->id) {
            abort(404);
        }

        $lineUserId = $recipient->line_user_id;
        $now = now();

        $resolved = app(LineMessagingService::class)->resolveProfileFields(
            $lineUserId,
            $recipient->display_name,
            $recipient->line_picture_url,
        );

        $recipient->delete();

        $pending = LinePendingLink::query()->where('line_user_id', $lineUserId)->first();
        if ($pending) {
            $pending->update([
                'display_name' => $resolved['displayName'] ?: $pending->display_name,
                'line_picture_url' => $resolved['pictureUrl'] ?: $pending->line_picture_url,
                'last_event_type' => 'unlinked',
                'last_seen_at' => $now,
            ]);
            $pending->refresh();
        } else {
            $pending = LinePendingLink::create([
                'line_user_id' => $lineUserId,
                'display_name' => $resolved['displayName'],
                'line_picture_url' => $resolved['pictureUrl'],
                'last_event_type' => 'unlinked',
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        }

        if (blank($pending->line_picture_url)) {
            app(LineMessagingService::class)->applyProfileToPending($pending);
            $pending->refresh();
        }

        AuditLogRecorder::recordWorkflow(
            'line_recipient_remove',
            'hospitals.line-recipients.destroy',
            $hospital,
            [
                'line_user_id' => $lineUserId,
                'display_name' => $resolved['displayName'],
            ],
        );

        return response()->json([
            'success' => true,
            'pending' => [
                'line_user_id' => $pending->line_user_id,
                'display_name' => $pending->display_name,
                'line_picture_url' => $pending->line_picture_url,
                'last_seen_at' => $pending->last_seen_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    public function resolveMapUrl(Request $request): JsonResponse
    {
        $url = trim((string) $request->query('url', ''));
        if ($url === '') {
            return response()->json(['ok' => false, 'message' => 'กรุณาระบุลิงก์'], 422);
        }

        if (! HospitalCoordinates::isGoogleMapsUrl($url)) {
            return response()->json([
                'ok' => false,
                'message' => 'รองรับเฉพาะลิงก์ Google Maps (เช่น maps.app.goo.gl หรือ google.com/maps)',
            ], 422);
        }

        $pair = HospitalCoordinates::parse($url);
        if ($pair === null) {
            return response()->json([
                'ok' => false,
                'message' => 'ไม่สามารถดึงพิกัดจากลิงก์นี้ได้ — ลองคัดลอกพิกัดตรงๆ หรือเลือกจากแผนที่',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'lat' => $pair['lat'],
            'lng' => $pair['lng'],
            'display' => HospitalCoordinates::toDisplayString($pair['lat'], $pair['lng']),
        ]);
    }

    public function geocodeSearch(Request $request, GooglePlacesSearchService $placesSearch): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => [], 'provider' => 'none']);
        }

        $payload = $placesSearch->search($q, 8);

        return response()->json([
            'results' => $payload['results'],
            'provider' => $payload['provider'],
        ]);
    }

    public function resolveRegionFromCoordinates(Request $request, HospitalRegionAssignerService $assigner): JsonResponse
    {
        $resolved = $assigner->resolveFromCoordinates(
            $request->query('lat') !== null ? (string) $request->query('lat') : null,
            $request->query('lng') !== null ? (string) $request->query('lng') : null,
        );

        if ($resolved === null) {
            return response()->json([
                'ok' => false,
                'message' => 'ไม่สามารถระบุภูมิภาคจากพิกัดนี้ได้',
            ]);
        }

        $region = ParentZone::query()
            ->regions()
            ->active()
            ->where('parent_zone_code', $resolved['region_code'])
            ->first(['id', 'parent_zone_name', 'parent_zone_code']);

        if ($region === null) {
            return response()->json([
                'ok' => false,
                'message' => 'ไม่พบภูมิภาคในระบบสำหรับรหัส '.$resolved['region_code'],
            ]);
        }

        return response()->json([
            'ok' => true,
            'region_id' => $region->id,
            'region_name' => $region->parent_zone_name,
            'region_code' => $resolved['region_code'],
            'province' => $resolved['province'],
            'source' => $resolved['source'],
        ]);
    }

    public function reverseGeocodeAddress(Request $request, GooglePlacesSearchService $placesSearch): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $address = $placesSearch->reverseGeocode((string) $data['lat'], (string) $data['lng']);

        if ($address === null) {
            return response()->json([
                'ok' => false,
                'message' => 'ไม่สามารถดึงที่อยู่จากพิกัดนี้ได้',
            ]);
        }

        return response()->json([
            'ok' => true,
            'address' => $address,
        ]);
    }

    public function testLinePush(Request $request, Hospital $hospital, LineCollectionNotificationService $line): JsonResponse
    {
        $data = $request->validate([
            'line_user_id' => ['required', 'string', 'max:64', 'regex:/^U[a-zA-Z0-9]+$/'],
        ], [
            'line_user_id.required' => 'กรุณาระบุ LINE userId',
            'line_user_id.regex' => 'LINE userId ต้องขึ้นต้นด้วย U (ได้จาก Webhook — ไม่ใช่ชื่อ LINE)',
        ], [
            'line_user_id' => 'LINE userId',
        ]);

        $result = $line->sendTestToHospital($hospital, $data['line_user_id']);

        return response()->json([
            'success' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    private function persistLineRecipientsFromStash(Hospital $hospital, ?string $json): void
    {
        if ($json === null || trim($json) === '') {
            return;
        }

        $items = json_decode($json, true);
        if (! is_array($items)) {
            return;
        }

        $lineMessaging = app(LineMessagingService::class);
        $seenUserIds = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $lineUserId = trim((string) ($item['line_user_id'] ?? ''));
            if ($lineUserId === '' || ! preg_match('/^U[a-zA-Z0-9]+$/', $lineUserId)) {
                continue;
            }

            if (isset($seenUserIds[$lineUserId])) {
                continue;
            }
            $seenUserIds[$lineUserId] = true;

            if (HospitalLineRecipient::query()
                ->where('hospital_id', $hospital->id)
                ->where('line_user_id', $lineUserId)
                ->exists()) {
                continue;
            }

            $resolved = $lineMessaging->resolveProfileFields(
                $lineUserId,
                $item['display_name'] ?? null,
                $item['line_picture_url'] ?? null,
            );

            HospitalLineRecipient::create([
                'hospital_id' => $hospital->id,
                'line_user_id' => $lineUserId,
                'display_name' => $resolved['displayName'],
                'line_picture_url' => $resolved['pictureUrl'],
                'role' => in_array($item['role'] ?? 'primary', ['primary', 'backup'], true) ? $item['role'] : 'primary',
                'is_active' => true,
                'linked_at' => now(),
                'linked_by' => auth()->id(),
                'opt_in_at' => now(),
            ]);

            LinePendingLink::query()->where('line_user_id', $lineUserId)->delete();
        }
    }

    /**
     * @return array{latitude: ?string, longitude: ?string}
     */
    private function resolveCoordinatesFromRequest(Request $request): array
    {
        $lat = trim((string) $request->input('latitude', ''));
        $lng = trim((string) $request->input('longitude', ''));

        if ($request->filled('map_coords')) {
            $parsed = HospitalCoordinates::parse($request->input('map_coords'));
            if ($parsed) {
                $lat = $parsed['lat'];
                $lng = $parsed['lng'];
            } elseif ($lat === '' && $lng === '') {
                throw ValidationException::withMessages([
                    'map_coords' => ['รูปแบบพิกัดไม่ถูกต้อง — ใช้ ละติจูด,ลองจิจูด หรือลิงก์ Google Maps'],
                ]);
            }
        }

        if ($lat !== '' && $lng !== '') {
            $pair = HospitalCoordinates::normalizePair($lat, $lng);
            if ($pair) {
                return [
                    'latitude' => $pair['lat'],
                    'longitude' => $pair['lng'],
                ];
            }

            throw ValidationException::withMessages([
                'map_coords' => ['พิกัดไม่ถูกต้อง — ละติจูดต้องอยู่ระหว่าง -90 ถึง 90 และลองจิจูด -180 ถึง 180'],
            ]);
        }

        throw ValidationException::withMessages([
            'map_coords' => ['กรุณาระบุพิกัดสถานที่ — กรอกละติจูด,ลองจิจูด หรือเลือกจากแผนที่'],
        ]);
    }

    private function normalizeHospitalTime(mixed $value, string $field = 'time_in'): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $invalid = static fn () => ValidationException::withMessages([
            $field => ['รูปแบบเวลาไม่ถูกต้อง — กรอกแบบ 24 ชม. เช่น 09:00 หรือ 17:30'],
        ]);

        if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
                throw $invalid();
            }

            return sprintf('%02d:%02d:00', $h, $min);
        }

        if (preg_match('/^(\d{2})(\d{2})$/', $value, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d:00', $h, $min);
            }
        }

        throw $invalid();
    }

    /**
     * @return array{collection_schedule: array<string, mixed>|null, collection_schedule_note: string|null}
     */
    private function resolveCollectionScheduleFromRequest(Request $request): array
    {
        $schedule = HospitalCollectionSchedule::validateFromRequest($request->input('collection_schedule_json'));
        if (HospitalCollectionSchedule::isEmpty($schedule)) {
            return [
                'collection_schedule' => null,
                'collection_schedule_note' => null,
            ];
        }

        $note = HospitalCollectionSchedule::toDisplayText($schedule, null);

        return [
            'collection_schedule' => $schedule,
            'collection_schedule_note' => $note !== '' ? $note : null,
        ];
    }

    /**
     * @return array{
     *     payment_type1: string|null,
     *     billing_rate_amount: float|null,
     *     billing_monthly_cap_kg: float|null,
     *     billing_note: string|null
     * }
     */
    private function resolveBillingFromRequest(Request $request): array
    {
        $rateKey = $request->filled('billing_rate_type')
            ? (string) $request->input('billing_rate_type')
            : null;

        $paymentType1 = HospitalBillingRateType::legacyLabelFromKey($rateKey);

        $amount = $request->filled('billing_rate_amount')
            ? (float) $request->input('billing_rate_amount')
            : null;

        $monthlyCap = null;
        if ($rateKey === HospitalBillingRateType::PER_KG && $request->filled('billing_monthly_cap_kg')) {
            $monthlyCap = (float) $request->input('billing_monthly_cap_kg');
        }

        $note = $request->filled('billing_note')
            ? trim((string) $request->input('billing_note'))
            : null;

        return [
            'payment_type1' => $paymentType1,
            'billing_rate_amount' => $amount,
            'billing_monthly_cap_kg' => $monthlyCap,
            'billing_note' => $note !== '' ? $note : null,
        ];
    }

    private function applyCustomerConfirmPinFromRequest(Hospital $hospital, Request $request): void
    {
        if (! $request->filled('customer_confirm_pin')) {
            return;
        }

        $pin = trim((string) $request->input('customer_confirm_pin'));
        if ($pin === '') {
            return;
        }

        $hospital->setCustomerConfirmPin($pin);
        $hospital->save();
    }

    private function resolveCustomerSignModeFromRequest(Request $request): ?string
    {
        $raw = strtolower(trim((string) $request->input('customer_sign_mode', '')));
        if ($raw === '' || $raw === MobileSignModeService::MODE_INHERIT) {
            return null;
        }

        return app(MobileSignModeService::class)->normalizeMode($raw, 'customer');
    }
}
