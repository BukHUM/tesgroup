<?php

namespace App\Http\Controllers;

use App\Support\SchemaCache;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\HospitalType;
use App\Models\ThailandProvince;
use App\Services\ParentZone\RegionTreeEntityCountService;
use App\Services\RouteEntityAssignmentService;
use App\Services\ThailandProvinceCatalog;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\ParentZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ParentZoneController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const REGIONS_LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status', 'has_routes'];

    private const REGIONS_LIST_SESSION_KEY = 'parent-zones.regions.index.last_query';

    private const ROUTES_LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status', 'region'];

    private const ROUTES_LIST_SESSION_KEY = 'parent-zones.routes.index.last_query';
    /**
     * เดิมชี้มาที่รวมภาค+สาย — เปลี่ยนให้ไปหน้าภูมิภาคเป็นค่าเริ่มต้น
     */
    public function index()
    {
        return redirect()->to($this->relativeRoute('parent-zones.regions.index'));
    }

    /**
     * รายการภูมิภาค (ระดับภาคเท่านั้น parent_id = null)
     */
    public function regionsIndex(Request $request)
    {
        $query = $this->buildRegionsIndexQuery($request);
        $this->applyStandardRegionOrdering($query);

        $regionStatsRow = ParentZone::query()
            ->regions()
            ->selectRaw('
                COUNT(*) as regions,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as regions_active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as regions_inactive
            ')
            ->first();

        $stats = [
            'regions' => (int) ($regionStatsRow->regions ?? 0),
            'regions_active' => (int) ($regionStatsRow->regions_active ?? 0),
            'regions_inactive' => (int) ($regionStatsRow->regions_inactive ?? 0),
            'routes' => ParentZone::routes()->count(),
            'regions_with_routes' => ParentZone::regions()->has('childZones')->count(),
        ];

        $perPage = $this->resolvePerPage($request, 20);
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->regionsIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()->forPage($currentPage, $perPage)->get();
            app(RegionTreeEntityCountService::class)->attachHospitalAndFactoryCounts($items);
            $regions = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $regions = $query->paginate($perPage)->withQueryString();
        }

        app(RegionTreeEntityCountService::class)->attachHospitalAndFactoryCounts($regions->getCollection());

        $this->rememberListQuery($request, self::REGIONS_LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($regions, $request, 'parent-zones.regions.index')) {
            return $redirect;
        }

        return view('parent-zones.regions-index', compact('regions', 'stats'));
    }

    /**
     * @param  array{regions: int, regions_active: int, regions_inactive: int, routes: int, regions_with_routes: int}  $stats
     */
    private function regionsIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('has_routes')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['regions_active'];
            }
            if ($request->status === 'inactive') {
                return $stats['regions_inactive'];
            }

            return $stats['regions'];
        }

        return $stats['regions'];
    }

    public function regionsCreate()
    {
        return view('parent-zones.regions-create');
    }

    public function regionsStore(Request $request)
    {
        $request->validate([
            'parent_zone_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('tb_parent_zone', 'parent_zone_code'),
            ],
            'parent_zone_name' => 'required|string|max:255',
            'inactive' => 'boolean',
        ]);

        ParentZone::create([
            'parent_id' => null,
            'parent_zone_code' => $request->parent_zone_code,
            'parent_zone_name' => $request->parent_zone_name,
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return redirect()->to(route('parent-zones.regions.index', [], false))
            ->with('success', 'เพิ่มข้อมูลภูมิภาคเรียบร้อยแล้ว');
    }

    /**
     * รายการสายงาน (ระดับสาย อยู่ภายใต้ภาค)
     */
    public function routesIndex(Request $request)
    {
        $query = $this->buildRoutesIndexQuery($request);

        $query->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name');

        $routeStatsRow = ParentZone::query()
            ->routes()
            ->selectRaw('
                COUNT(*) as routes,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as routes_active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as routes_inactive
            ')
            ->first();

        $stats = [
            'regions' => ParentZone::regions()->count(),
            'routes' => (int) ($routeStatsRow->routes ?? 0),
            'routes_active' => (int) ($routeStatsRow->routes_active ?? 0),
            'routes_inactive' => (int) ($routeStatsRow->routes_inactive ?? 0),
            'hospitals_on_routes' => Hospital::query()
                ->whereIn('parent_zone_id', ParentZone::routes()->select('id'))
                ->count(),
        ];

        $perPage = $this->resolvePerPage($request, 20);
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->routesIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()->forPage($currentPage, $perPage)->get();
            $routes = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $routes = $query->paginate($perPage)->withQueryString();
        }

        $orphanRoutes = collect();
        if (! $request->filled('region')) {
            $orphanQuery = ParentZone::whereNotNull('parent_id')
                ->whereDoesntHave('parentZone')
                ->orderBy('parent_zone_name');
            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $orphanQuery->where(function ($q) use ($search) {
                    $q->where('parent_zone_name', 'like', "%{$search}%")
                        ->orWhere('parent_zone_code', 'like', "%{$search}%");
                });
            }
            if ($request->filled('status')) {
                if ($request->status === 'active') {
                    $orphanQuery->where('inactive', 0);
                } elseif ($request->status === 'inactive') {
                    $orphanQuery->where('inactive', 1);
                }
            }
            $orphanRoutes = $orphanQuery
                ->with($this->routeStaffRelations())
                ->withCount(['hospitals as hospitals_count'])
                ->limit(50)
                ->get();
        }

        $regionOptions = $this->sortRegionsByStandardOrder(
            ParentZone::regions()->active()->get()
        );

        $this->rememberListQuery($request, self::ROUTES_LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($routes, $request, 'parent-zones.routes.index')) {
            return $redirect;
        }

        $hospitalTypeOptions = $this->hospitalTypesForRouteForm();
        $routeProvinceFormData = $this->routeProvinceFormData();

        $openCreateModal = $request->query('open') === 'create'
            || ($request->session()->get('errors') && old('zone_kind') !== 'route' && (old('parent_ids') !== null || old('apply_all_regions') !== null));

        $initialEditRoute = null;
        $openEditModal = $request->query('open') === 'edit';
        if ($openEditModal && $request->filled('route')) {
            $editRouteModel = ParentZone::query()
                ->routes()
                ->with(['hospitalTypes', 'thailandProvinces', 'parentZone'])
                ->find((int) $request->query('route'));
            if ($editRouteModel !== null) {
                $initialEditRoute = $this->routeFormPayload($editRouteModel, $request);
            }
        } elseif (old('zone_kind') === 'route' && $request->session()->get('errors')) {
            $openEditModal = true;
        }

        $routes->getCollection()->transform(function (ParentZone $route) {
            $route->setAttribute('route_form_payload', $this->routeFormPayload($route));

            return $route;
        });

        $orphanRoutes = $orphanRoutes->map(function (ParentZone $route) {
            $route->setAttribute('route_form_payload', $this->routeFormPayload($route));

            return $route;
        });

        return view('parent-zones.routes-index', compact(
            'routes',
            'orphanRoutes',
            'stats',
            'regionOptions',
            'hospitalTypeOptions',
            'routeProvinceFormData',
            'openCreateModal',
            'openEditModal',
            'initialEditRoute',
        ));
    }

    /**
     * @param  array{regions: int, routes: int, routes_active: int, routes_inactive: int, hospitals_on_routes: int}  $stats
     */
    private function routesIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('region')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['routes_active'];
            }
            if ($request->status === 'inactive') {
                return $stats['routes_inactive'];
            }

            return $stats['routes'];
        }

        return $stats['routes'];
    }

    public function routesCreate()
    {
        return redirect()->route('parent-zones.routes.index', ['open' => 'create']);
    }

    public function routesStore(Request $request)
    {
        try {
            $request->validate([
            'parent_ids' => 'nullable|array|min:1',
            'parent_ids.*' => [
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(function ($q) {
                    $q->whereNull('parent_id');
                }),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(function ($q) {
                    $q->whereNull('parent_id');
                }),
            ],
            'apply_all_regions' => 'nullable|boolean',
            'parent_zone_code' => [
                'required',
                'string',
                'max:50',
            ],
            'parent_zone_name' => 'required|string|max:255',
            'inactive' => 'boolean',
            'mobile_allow_outside_factory_checkin' => 'nullable|boolean',
            'mobile_skip_tank_on_truck' => 'nullable|boolean',
            'hospital_type_ids' => [
                Rule::requiredIf(fn () => $request->boolean('apply_all_regions')),
                'nullable',
                'array',
                'min:1',
            ],
            'hospital_type_ids.*' => [
                'integer',
                Rule::exists('tb_hospital_type', 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'thailand_province_ids' => ['nullable', 'array'],
            'thailand_province_ids.*' => [
                'integer',
                Rule::exists('tb_thailand_province', 'id')->where(fn ($q) => $q->where('inactive', false)),
            ],
        ], [
            'parent_ids.min' => 'กรุณาเลือกภูมิภาคอย่างน้อย 1 รายการ',
            'hospital_type_ids.required' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
            'hospital_type_ids.min' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
        ]);
        } catch (ValidationException $e) {
            $e->redirectTo(route('parent-zones.routes.index', ['open' => 'create']));
            throw $e;
        }

        $routeCode = trim((string) $request->parent_zone_code);
        $routeName = trim((string) $request->parent_zone_name);
        $inactive = $request->boolean('inactive') ? 1 : 0;
        $allowOutsideFactory = $request->boolean('mobile_allow_outside_factory_checkin');
        $skipTankOnTruck = $request->boolean('mobile_skip_tank_on_truck');

        if ($request->boolean('apply_all_regions')) {
            $duplicateAllRegions = ParentZone::query()
                ->routes()
                ->where('applies_all_regions', true)
                ->where('parent_zone_code', $routeCode)
                ->exists();

            if ($duplicateAllRegions) {
                throw ValidationException::withMessages([
                    'parent_zone_code' => ['รหัสสายซ้ำสำหรับสายงานทุกภูมิภาค'],
                ]);
            }

            $route = ParentZone::create([
                'parent_id' => null,
                'applies_all_regions' => true,
                'parent_zone_code' => $routeCode,
                'parent_zone_name' => $routeName,
                'inactive' => $inactive,
                'mobile_allow_outside_factory_checkin' => $allowOutsideFactory,
                'mobile_skip_tank_on_truck' => $skipTankOnTruck,
                'update_by' => auth()->id() ?? 0,
            ]);

            $this->syncRouteHospitalTypes($route, $request->input('hospital_type_ids', []), true);
            $this->syncRouteProvinces($route, [], true);

            return redirect()->to(route('parent-zones.routes.index', [], false))
                ->with('success', 'เพิ่มสายงานทุกภูมิภาคเรียบร้อยแล้ว (1 รายการ)');
        }

        $regionIds = collect($request->input('parent_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($regionIds->isEmpty() && $request->filled('parent_id')) {
            $regionIds = collect([(int) $request->input('parent_id')]);
        }

        if ($regionIds->isEmpty()) {
            throw ValidationException::withMessages([
                'parent_ids' => ['กรุณาเลือกภูมิภาคอย่างน้อย 1 รายการ'],
            ]);
        }

        $regionsById = ParentZone::query()
            ->whereIn('id', $regionIds->all())
            ->pluck('parent_zone_name', 'id');

        $existingParentIds = ParentZone::query()
            ->routes()
            ->where('applies_all_regions', false)
            ->where('parent_zone_code', $routeCode)
            ->whereIn('parent_id', $regionIds->all())
            ->pluck('parent_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($existingParentIds->isNotEmpty()) {
            $regionNames = $existingParentIds
                ->map(fn (int $id) => (string) ($regionsById[$id] ?? 'ID '.$id))
                ->implode(', ');

            throw ValidationException::withMessages([
                'parent_zone_code' => ["รหัสสายซ้ำในภูมิภาคที่เลือก: {$regionNames}"],
            ]);
        }

        $provinceIds = [];
        if ($regionIds->count() === 1) {
            try {
                $provinceIds = $this->resolveRouteProvinceIds($request, (int) $regionIds->first(), false);
            } catch (ValidationException $e) {
                throw $e;
            }
        }

        DB::transaction(function () use ($regionIds, $routeCode, $routeName, $inactive, $provinceIds, $allowOutsideFactory, $skipTankOnTruck) {
            foreach ($regionIds as $regionId) {
                $route = ParentZone::create([
                    'parent_id' => (int) $regionId,
                    'applies_all_regions' => false,
                    'parent_zone_code' => $routeCode,
                    'parent_zone_name' => $routeName,
                    'inactive' => $inactive,
                    'mobile_allow_outside_factory_checkin' => $allowOutsideFactory,
                    'mobile_skip_tank_on_truck' => $skipTankOnTruck,
                    'update_by' => auth()->id() ?? 0,
                ]);

                if ($regionIds->count() === 1) {
                    $this->syncRouteProvinces($route, $provinceIds, false);
                }
            }
        });

        $createdCount = $regionIds->count();

        return redirect()->to(route('parent-zones.routes.index', [], false))
            ->with('success', $createdCount === 1
                ? 'เพิ่มข้อมูลสายงานเรียบร้อยแล้ว'
                : 'เพิ่มข้อมูลสายงานเรียบร้อยแล้ว ('.number_format($createdCount).' ภูมิภาค)');
    }

    public function show(Request $request, ParentZone $parentZone)
    {
        $zoneEntityOrder = fn ($q) => $q->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name');

        $parentZone->load([
            'parentZone',
            'thailandProvinces',
            'hospitalTypes',
            'childZones' => function ($q) use ($zoneEntityOrder) {
                $q->withCount(['hospitals', 'factories', 'cars'])
                    ->with([
                        'hospitals' => fn ($h) => $zoneEntityOrder($h)->orderBy('hospital_name'),
                        'factories' => fn ($f) => $zoneEntityOrder($f)->orderBy('shot_name'),
                    ])
                    ->orderBy('parent_zone_code')
                    ->orderBy('parent_zone_name');
            },
            'hospitals' => fn ($h) => $zoneEntityOrder($h)->orderBy('hospital_name'),
            'factories' => fn ($f) => $zoneEntityOrder($f)->orderBy('shot_name'),
            'cars' => function ($q) {
                $q->select('tb_car.id', 'tb_car.car_no', 'tb_car.brand', 'tb_car.model', 'tb_car.inactive')
                    ->orderBy('tb_car.car_no');
            },
            'users' => fn ($q) => $q->where('tb_user.inactive', 0)
                ->orderByRaw('COALESCE(NULLIF(tb_user.full_name, \'\'), tb_user.uname)')
                ->with(['departments', 'department']),
        ]);

        $assigner = $parentZone->isRoute() ? app(RouteEntityAssignmentService::class) : null;

        $hospitalsList = $parentZone->isRegion()
            ? $parentZone->allHospitalsInRegionTree()
            : ($assigner !== null ? $assigner->displayedHospitals($parentZone) : $parentZone->hospitals);

        $factoriesList = $parentZone->isRegion()
            ? $parentZone->allFactoriesInRegionTree()
            : ($assigner !== null ? $assigner->displayedFactories($parentZone) : $parentZone->factories);

        $hospitalsPaginator = $this->paginateCollection($hospitalsList, $request, 'hospitals_page');
        $factoriesPaginator = $this->paginateCollection($factoriesList, $request, 'factories_page');

        $regionOptions = collect();
        $hospitalTypeOptions = collect();
        $routeProvinceFormData = ['region_codes_by_id' => [], 'provinces' => []];
        $routeFormPayload = null;
        $openCreateModal = false;
        $openEditModal = false;
        $initialEditRoute = null;

        if ($parentZone->isRoute()) {
            $regionOptions = $this->sortRegionsByStandardOrder(
                ParentZone::regions()->active()->get()
            );
            $hospitalTypeOptions = $this->hospitalTypesForRouteForm();
            $routeProvinceFormData = $this->routeProvinceFormData();
            $routeFormPayload = $this->routeFormPayload($parentZone, $request);
            $routeFormPayload['return_to'] = route('parent-zones.show', $parentZone);

            $openEditModal = $request->query('open') === 'edit'
                || (old('zone_kind') === 'route' && $request->session()->get('errors'));
            if ($openEditModal) {
                $initialEditRoute = $routeFormPayload;
            }
        }

        $assignableUsers = collect();
        $assignableHospitals = collect();
        $assignableFactories = collect();
        $selectedStaffIds = [];
        $selectedHospitalIds = [];
        $selectedFactoryIds = [];

        if ($parentZone->isRoute() && $assigner !== null) {
            $assignableUsers = $assigner->assignableUsers($parentZone);
            $assignableHospitals = $assigner->assignableHospitals($parentZone);
            $assignableFactories = $assigner->assignableFactories($parentZone);
            $selectedStaffIds = $parentZone->users->pluck('id')->map(fn ($id) => (int) $id)->all();
            $selectedHospitalIds = $parentZone->hospitals->pluck('id')->map(fn ($id) => (int) $id)->all();
            $selectedFactoryIds = $parentZone->factories->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return view('parent-zones.show', compact(
            'parentZone',
            'hospitalsList',
            'factoriesList',
            'hospitalsPaginator',
            'factoriesPaginator',
            'regionOptions',
            'hospitalTypeOptions',
            'routeProvinceFormData',
            'routeFormPayload',
            'openCreateModal',
            'openEditModal',
            'initialEditRoute',
            'assignableUsers',
            'assignableHospitals',
            'assignableFactories',
            'selectedStaffIds',
            'selectedHospitalIds',
            'selectedFactoryIds',
        ));
    }

    public function syncRouteStaff(Request $request, ParentZone $parentZone, RouteEntityAssignmentService $assigner): RedirectResponse
    {
        $request->validate([
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer',
        ]);

        try {
            $assigner->syncStaff($parentZone, $request->input('user_ids', []));
        } catch (ValidationException $e) {
            return redirect()
                ->route('parent-zones.show', ['parentZone' => $parentZone, 'open' => 'assign-staff'])
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('parent-zones.show', $parentZone)
            ->with('success', 'อัปเดตเจ้าหน้าที่ในสายงานเรียบร้อยแล้ว');
    }

    public function syncRouteHospitals(Request $request, ParentZone $parentZone, RouteEntityAssignmentService $assigner): RedirectResponse
    {
        $request->validate([
            'hospital_ids' => 'nullable|array',
            'hospital_ids.*' => 'integer',
        ]);

        try {
            $assigner->syncHospitals($parentZone, $request->input('hospital_ids', []));
        } catch (ValidationException $e) {
            return redirect()
                ->route('parent-zones.show', ['parentZone' => $parentZone, 'open' => 'assign-hospitals'])
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('parent-zones.show', $parentZone)
            ->with('success', 'อัปเดตรายการโรงพยาบาลในสายงานเรียบร้อยแล้ว');
    }

    public function syncRouteFactories(Request $request, ParentZone $parentZone, RouteEntityAssignmentService $assigner): RedirectResponse
    {
        $request->validate([
            'factory_ids' => 'nullable|array',
            'factory_ids.*' => 'integer',
        ]);

        try {
            $assigner->syncFactories($parentZone, $request->input('factory_ids', []));
        } catch (ValidationException $e) {
            return redirect()
                ->route('parent-zones.show', ['parentZone' => $parentZone, 'open' => 'assign-factories'])
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('parent-zones.show', $parentZone)
            ->with('success', 'อัปเดตรายการโรงกำจัดในสายงานเรียบร้อยแล้ว');
    }

    public function edit(ParentZone $parentZone)
    {
        if ($parentZone->isRoute()) {
            return redirect()->route('parent-zones.routes.index', [
                'open' => 'edit',
                'route' => $parentZone->id,
            ]);
        }

        $regions = $this->sortRegionsByStandardOrder(
            ParentZone::regions()
                ->active()
                ->where('id', '!=', $parentZone->id)
                ->get()
        );

        return view('parent-zones.edit', compact('parentZone', 'regions'));
    }

    public function update(Request $request, ParentZone $parentZone)
    {
        try {
            $request->validate([
            'zone_kind' => 'required|in:region,route',
            'applies_all_regions' => 'nullable|boolean',
            'parent_zone_code' => [
                Rule::requiredIf(fn () => $request->input('zone_kind') === 'route'),
                'nullable',
                'string',
                'max:50',
            ],
            'parent_zone_name' => 'required|string|max:255',
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(function ($q) use ($parentZone) {
                    $q->whereNull('parent_id')->where('id', '!=', $parentZone->id);
                }),
            ],
            'inactive' => 'boolean',
            'mobile_allow_outside_factory_checkin' => 'nullable|boolean',
            'mobile_skip_tank_on_truck' => 'nullable|boolean',
            'hospital_type_ids' => [
                Rule::requiredIf(fn () => $request->input('zone_kind') === 'route' && $request->boolean('applies_all_regions')),
                'nullable',
                'array',
                'min:1',
            ],
            'hospital_type_ids.*' => [
                'integer',
                Rule::exists('tb_hospital_type', 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'thailand_province_ids' => ['nullable', 'array'],
            'thailand_province_ids.*' => [
                'integer',
                Rule::exists('tb_thailand_province', 'id')->where(fn ($q) => $q->where('inactive', false)),
            ],
        ], [
            'hospital_type_ids.required' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
            'hospital_type_ids.min' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
        ]);
        } catch (ValidationException $e) {
            if ($parentZone->isRoute() || $request->input('zone_kind') === 'route') {
                $e->redirectTo($this->routeFormValidationRedirectUrl($parentZone, $request));
            }
            throw $e;
        }

        $isRoute = $request->zone_kind === 'route';
        $allRegionsRoute = $isRoute && $request->boolean('applies_all_regions');
        $provinceIds = [];

        if ($isRoute && ! $allRegionsRoute && $request->filled('parent_id')) {
            try {
                $provinceIds = $this->resolveRouteProvinceIds($request, (int) $request->parent_id, false);
            } catch (ValidationException $e) {
                return $this->redirectRouteFormWithInput($parentZone, $e->errors());
            }
        }

        if ($isRoute && ! $allRegionsRoute && empty($request->parent_id)) {
            return $this->redirectRouteFormWithInput($parentZone, ['parent_id' => 'กรุณาเลือกภูมิภาค (ภาค) สำหรับสายงาน']);
        }

        if (! $isRoute && $request->filled('parent_id')) {
            return back()->withInput()->withErrors(['parent_id' => 'ระดับภูมิภาคไม่ต้องเลือกภาคหลัก']);
        }

        $newParentId = $isRoute
            ? ($allRegionsRoute ? null : (int) $request->parent_id)
            : null;

        if ($newParentId !== null && ParentZone::wouldAssignParentCreateCycle($parentZone, $newParentId)) {
            if ($isRoute) {
                return $this->redirectRouteFormWithInput($parentZone, ['parent_id' => 'ไม่สามารถเลือกภาคนี้ได้ (จะทำให้เกิดวงโซ่ในลำดับชั้น)']);
            }

            return back()->withInput()->withErrors(['parent_id' => 'ไม่สามารถเลือกภาคนี้ได้ (จะทำให้เกิดวงโซ่ในลำดับชั้น)']);
        }

        if ($parentZone->isRegion() && ParentZone::where('parent_id', $parentZone->id)->exists() && $newParentId !== null) {
            return back()->withInput()->withErrors(['zone_kind' => 'ภาคนี้มีสายงานย่อยอยู่แล้ว ไม่สามารถเปลี่ยนเป็นระดับสายได้']);
        }

        if ($isRoute && $allRegionsRoute) {
            $duplicateAllRegions = ParentZone::query()
                ->routes()
                ->where('applies_all_regions', true)
                ->where('id', '!=', $parentZone->id)
                ->where('parent_zone_code', trim((string) $request->parent_zone_code))
                ->exists();

            if ($duplicateAllRegions) {
                return $this->redirectRouteFormWithInput($parentZone, [
                    'parent_zone_code' => 'รหัสสายซ้ำสำหรับสายงานทุกภูมิภาค',
                ]);
            }
        } elseif ($isRoute && $newParentId !== null) {
            $duplicateInRegion = ParentZone::query()
                ->routes()
                ->where('applies_all_regions', false)
                ->where('id', '!=', $parentZone->id)
                ->where('parent_id', $newParentId)
                ->where('parent_zone_code', trim((string) $request->parent_zone_code))
                ->exists();

            if ($duplicateInRegion) {
                return $this->redirectRouteFormWithInput($parentZone, [
                    'parent_zone_code' => 'รหัสสายซ้ำในภูมิภาคที่เลือก',
                ]);
            }
        }

        $parentZone->update([
            'parent_id' => $newParentId,
            'applies_all_regions' => $isRoute ? $allRegionsRoute : false,
            'parent_zone_code' => $request->parent_zone_code,
            'parent_zone_name' => $request->parent_zone_name,
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'mobile_allow_outside_factory_checkin' => $isRoute && $request->boolean('mobile_allow_outside_factory_checkin'),
            'mobile_skip_tank_on_truck' => $isRoute && $request->boolean('mobile_skip_tank_on_truck'),
            'update_by' => auth()->id() ?? 0,
        ]);

        if ($isRoute) {
            $this->syncRouteHospitalTypes($parentZone, $request->input('hospital_type_ids', []), $allRegionsRoute);
            $this->syncRouteProvinces($parentZone, $provinceIds, $allRegionsRoute);
        }

        $list = $parentZone->isRoute()
            ? ($this->isValidRouteShowReturnUrl((string) $request->input('return_to', ''), $parentZone)
                ? (string) $request->input('return_to')
                : route('parent-zones.routes.index'))
            : route('parent-zones.regions.index');

        return redirect()->to($list)
            ->with('success', 'อัปเดตข้อมูลเรียบร้อยแล้ว');
    }

    public function destroy(Request $request, ParentZone $parentZone): RedirectResponse|JsonResponse
    {
        $wasRoute = $parentZone->isRoute();
        [$routeName, $sessionKey, $queryKeys] = $this->parentZoneListConfig($wasRoute);

        try {
            $wasActive = $this->deleteParentZoneRecord($parentZone);

            return $this->respondInactiveAwareDestroy(
                $request,
                $routeName,
                $sessionKey,
                $queryKeys,
                $wasActive,
                $wasRoute ? 'ระงับสายงานเรียบร้อยแล้ว' : 'ระงับภูมิภาคเรียบร้อยแล้ว',
                $wasRoute ? 'ลบสายงานออกจากระบบเรียบร้อยแล้ว' : 'ลบภูมิภาคออกจากระบบเรียบร้อยแล้ว'
            );
        } catch (\RuntimeException $e) {
            return $this->respondInactiveAwareDestroyError(
                $request,
                $routeName,
                $sessionKey,
                $queryKeys,
                $e
            );
        }
    }

    public function regionsExport(Request $request): StreamedResponse
    {
        $query = $this->buildRegionsIndexQuery($request);
        $this->applyStandardRegionOrdering($query);
        $items = $query->get();
        app(RegionTreeEntityCountService::class)->attachHospitalAndFactoryCounts($items);
        $rows = $items->values()->map(fn (ParentZone $z, int $i) => [
            $i + 1,
            $z->id,
            $z->parent_zone_code ?? '',
            $z->parent_zone_name,
            (int) ($z->routes_count ?? $z->childZones()->count()),
            (int) ($z->hospitals_count ?? 0),
            (int) ($z->factories_count ?? 0),
            (int) $z->inactive === 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อภูมิภาค', 'จำนวนสาย', 'โรงพยาบาล', 'โรงกำจัดมูลฝอย', 'สถานะ'],
            $rows,
            'ภูมิภาค_'.now()->format('Y-m-d_His').'.xlsx',
            'ภูมิภาค'
        );
    }

    public function routesExport(Request $request): StreamedResponse
    {
        $query = $this->buildRoutesIndexQuery($request);
        $query->orderBy('parent_id')->orderBy('parent_zone_name');
        $items = $query->get();
        $rows = $items->values()->map(fn (ParentZone $z, int $i) => [
            $i + 1,
            $z->id,
            $z->parent_zone_code ?? '',
            $z->parent_zone_name,
            $z->parentZone?->parent_zone_name ?? '',
            $z->routeStaffSummaryText() ?: '—',
            (int) ($z->hospitals_count ?? $z->hospitals()->count()),
            (int) $z->inactive === 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อสายงาน', 'ภูมิภาค', 'เจ้าหน้าที่', 'โรงพยาบาล', 'สถานะ'],
            $rows,
            'สายงาน_'.now()->format('Y-m-d_His').'.xlsx',
            'สายงาน'
        );
    }

    public function regionsBulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            ParentZone::class,
            'parent-zones.regions.index',
            self::REGIONS_LIST_SESSION_KEY,
            self::REGIONS_LIST_QUERY_KEYS,
            fn (ParentZone $zone) => $this->deleteParentZoneRecord($zone)
        );
    }

    public function routesBulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            ParentZone::class,
            'parent-zones.routes.index',
            self::ROUTES_LIST_SESSION_KEY,
            self::ROUTES_LIST_QUERY_KEYS,
            fn (ParentZone $zone) => $this->deleteParentZoneRecord($zone)
        );
    }

    /**
     * @return array<string, \Closure>
     */
    private function routeStaffRelations(): array
    {
        return [
            'users' => fn ($q) => $q->where('tb_user.inactive', 0)
                ->orderByRaw('COALESCE(NULLIF(tb_user.full_name, \'\'), tb_user.uname)')
                ->with(['departments', 'department']),
        ];
    }

    private function buildRegionsIndexQuery(Request $request): Builder
    {
        $query = ParentZone::regions()
            ->withCount(['childZones as routes_count']);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('parent_zone_name', 'like', "%{$search}%")
                    ->orWhere('parent_zone_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        }

        if ($request->filled('has_routes')) {
            if ($request->has_routes === 'yes') {
                $query->has('childZones');
            } elseif ($request->has_routes === 'no') {
                $query->doesntHave('childZones');
            }
        }

        return $query;
    }

    private function buildRoutesIndexQuery(Request $request): Builder
    {
        $query = ParentZone::routes()
            ->with(array_merge(
                ['parentZone', 'hospitalTypes', 'thailandProvinces'],
                $this->routeStaffRelations(),
            ))
            ->withCount(['hospitals as hospitals_count']);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('parent_zone_name', 'like', "%{$search}%")
                    ->orWhere('parent_zone_code', 'like', "%{$search}%")
                    ->orWhereHas('parentZone', function ($p) use ($search) {
                        $p->where('parent_zone_name', 'like', "%{$search}%")
                            ->orWhere('parent_zone_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        }

        if ($request->filled('region')) {
            $query->where(function ($q) use ($request) {
                $q->where('parent_id', (int) $request->region)
                    ->orWhere('applies_all_regions', true);
            });
        }

        return $query;
    }

    private function deleteParentZoneRecord(ParentZone $parentZone): bool
    {
        return $this->deleteWithInactiveThenPermanent(
            $parentZone,
            ['update_by' => auth()->id() ?? 0],
            fn (ParentZone $zone) => $this->assertParentZoneCanBePermanentlyDeleted($zone)
        );
    }

    private function assertParentZoneCanBePermanentlyDeleted(ParentZone $parentZone): void
    {
        if ($parentZone->childZones()->exists()) {
            throw new \RuntimeException('ยังมีสายงานย่อยอยู่');
        }

        if (Hospital::where('parent_zone_id', $parentZone->id)->exists()) {
            throw new \RuntimeException('มีโรงพยาบาลอ้างอิงอยู่');
        }

        if ($parentZone->cars()->exists()) {
            throw new \RuntimeException('มีรถผูกกับสายงานนี้');
        }
    }

    /**
     * @return array{0: string, 1: string, 2: array<int, string>}
     */
    private function parentZoneListConfig(bool $wasRoute): array
    {
        if ($wasRoute) {
            return ['parent-zones.routes.index', self::ROUTES_LIST_SESSION_KEY, self::ROUTES_LIST_QUERY_KEYS];
        }

        return ['parent-zones.regions.index', self::REGIONS_LIST_SESSION_KEY, self::REGIONS_LIST_QUERY_KEYS];
    }

    /**
     * @param  Collection<int, ParentZone>  $regions
     * @return Collection<int, ParentZone>
     */
    protected function sortRegionsByStandardOrder(Collection $regions)
    {
        $order = ParentZone::STANDARD_REGION_CODES;

        return $regions->sortBy(function (ParentZone $r) use ($order) {
            $i = array_search($r->parent_zone_code, $order, true);

            return $i !== false ? $i : 9999;
        })->values();
    }

    /** เรียงภูมิภาคมาตรฐานก่อน (สำหรับ query builder) */
    protected function applyStandardRegionOrdering(Builder $query): void
    {
        $codes = ParentZone::STANDARD_REGION_CODES;
        if (count($codes) === 0) {
            $query->orderBy('parent_zone_name');

            return;
        }

        $cases = [];
        $bindings = [];
        foreach ($codes as $i => $code) {
            $cases[] = 'WHEN parent_zone_code = ? THEN '.(int) $i;
            $bindings[] = $code;
        }
        $sql = 'CASE '.implode(' ', $cases).' ELSE 99 END, parent_zone_name ASC';
        $query->orderByRaw($sql, $bindings);
    }

    /**
     * @return Collection<int, HospitalType>
     */
    protected function hospitalTypesForRouteForm(): Collection
    {
        if (! SchemaCache::hasTable('tb_hospital_type')) {
            return collect();
        }

        return HospitalType::query()->active()->orderBy('type_name')->get();
    }

    /**
     * @param  list<int|string>|null  $typeIds
     */
    protected function syncRouteHospitalTypes(ParentZone $zone, ?array $typeIds, bool $allRegions): void
    {
        if (! SchemaCache::hasTable('tb_parent_zone_hospital_type')) {
            return;
        }

        if (! $allRegions) {
            $zone->hospitalTypes()->detach();

            return;
        }

        $ids = collect($typeIds ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $zone->hospitalTypes()->sync($ids);
    }

    /**
     * @return array{region_codes_by_id: array<int, string>, provinces: list<array{id: int, name_th: string, region_code: string}>}
     */
    /**
     * @return array<string, mixed>
     */
    protected function routeFormPayload(ParentZone $route, ?Request $request = null): array
    {
        $route->loadMissing(['hospitalTypes', 'thailandProvinces', 'parentZone']);

        $payload = [
            'id' => (int) $route->id,
            'update_url' => route('parent-zones.update', $route),
            'parent_zone_code' => (string) ($route->parent_zone_code ?? ''),
            'parent_zone_name' => (string) $route->parent_zone_name,
            'parent_id' => $route->parent_id ? (int) $route->parent_id : null,
            'applies_all_regions' => (bool) $route->applies_all_regions,
            'inactive' => (int) $route->inactive,
            'mobile_allow_outside_factory_checkin' => (bool) ($route->mobile_allow_outside_factory_checkin ?? false),
            'mobile_skip_tank_on_truck' => (bool) ($route->mobile_skip_tank_on_truck ?? false),
            'hospital_type_ids' => $route->hospitalTypes->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'thailand_province_ids' => $this->selectedProvinceIdsForRoute($route),
        ];

        if ($request !== null && old('zone_kind') === 'route' && (
            (int) $request->query('route') === (int) $route->id
            || $this->isValidRouteShowReturnUrl((string) old('return_to', ''), $route)
        )) {
            $payload['parent_zone_code'] = (string) old('parent_zone_code', $payload['parent_zone_code']);
            $payload['parent_zone_name'] = (string) old('parent_zone_name', $payload['parent_zone_name']);
            $payload['parent_id'] = old('parent_id') !== null && old('parent_id') !== ''
                ? (int) old('parent_id')
                : $payload['parent_id'];
            $payload['applies_all_regions'] = (bool) old('applies_all_regions', $payload['applies_all_regions']);
            $payload['inactive'] = (int) old('inactive', $payload['inactive']);
            $payload['mobile_allow_outside_factory_checkin'] = (bool) old(
                'mobile_allow_outside_factory_checkin',
                $payload['mobile_allow_outside_factory_checkin'] ?? false,
            );
            $payload['mobile_skip_tank_on_truck'] = (bool) old(
                'mobile_skip_tank_on_truck',
                $payload['mobile_skip_tank_on_truck'] ?? false,
            );
            $payload['hospital_type_ids'] = collect(old('hospital_type_ids', $payload['hospital_type_ids']))
                ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->values()->all();
            $payload['thailand_province_ids'] = collect(old('thailand_province_ids', $payload['thailand_province_ids']))
                ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->values()->all();
            $returnTo = old('return_to');
            if (is_string($returnTo) && $returnTo !== '') {
                $payload['return_to'] = $returnTo;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, string|list<string>>|\Illuminate\Support\MessageBag  $errors
     */
    protected function redirectRouteFormWithInput(ParentZone $route, array|\Illuminate\Support\MessageBag $errors): RedirectResponse
    {
        return redirect()
            ->to($this->routeFormValidationRedirectUrl($route, request()))
            ->withInput()
            ->withErrors($errors);
    }

    protected function routeFormValidationRedirectUrl(ParentZone $route, Request $request): string
    {
        $returnTo = (string) $request->input('return_to', '');
        if ($this->isValidRouteShowReturnUrl($returnTo, $route)) {
            return $returnTo.(str_contains($returnTo, '?') ? '&' : '?').'open=edit';
        }

        return route('parent-zones.routes.index', [
            'open' => 'edit',
            'route' => $route->id,
        ]);
    }

    protected function isValidRouteShowReturnUrl(string $url, ParentZone $route): bool
    {
        if ($url === '' || ! $route->isRoute()) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $expected = parse_url(route('parent-zones.show', $route), PHP_URL_PATH) ?? '';

        return rtrim($path, '/') === rtrim($expected, '/');
    }

    protected function routeProvinceFormData(): array
    {
        if (! SchemaCache::hasTable('tb_thailand_province') || ! SchemaCache::hasTable('tb_parent_zone_thailand_province')) {
            return ['region_codes_by_id' => [], 'provinces' => []];
        }

        return app(ThailandProvinceCatalog::class)->provincesForRouteForm();
    }

    /**
     * @return list<int>
     */
    protected function selectedProvinceIdsForRoute(ParentZone $route): array
    {
        if (! $route->isRoute() || $route->isAllRegionsRoute()) {
            return [];
        }

        $route->loadMissing('thailandProvinces');
        if ($route->thailandProvinces->isNotEmpty()) {
            return $route->thailandProvinces->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if (! SchemaCache::hasTable('tb_thailand_province') || ! $route->parent_id) {
            return [];
        }

        $region = $route->relationLoaded('parentZone')
            ? $route->parentZone
            : ParentZone::query()->find($route->parent_id);

        if ($region === null || ! $region->parent_zone_code) {
            return [];
        }

        $nameBlob = trim((string) $route->parent_zone_name);
        if ($nameBlob === '') {
            return [];
        }

        $names = preg_split('/\s*[,，、]\s*/u', $nameBlob) ?: [];
        $ids = [];

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $id = ThailandProvince::query()
                ->active()
                ->where('region_code', $region->parent_zone_code)
                ->where('name_th', $name)
                ->value('id');

            if ($id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<int>
     */
    protected function resolveRouteProvinceIds(Request $request, int $regionParentZoneId, bool $allRegions): array
    {
        if ($allRegions || ! SchemaCache::hasTable('tb_parent_zone_thailand_province')) {
            return [];
        }

        $rawIds = $request->input('thailand_province_ids', []);
        if (! is_array($rawIds) || $rawIds === []) {
            return [];
        }

        $provinceIds = collect($rawIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($provinceIds === []) {
            return [];
        }

        $region = ParentZone::query()->regions()->find($regionParentZoneId);
        if ($region === null) {
            throw ValidationException::withMessages([
                'thailand_province_ids' => ['ไม่พบภูมิภาคที่เลือก'],
            ]);
        }

        $provinces = ThailandProvince::query()
            ->active()
            ->whereIn('id', $provinceIds)
            ->get(['id', 'region_code', 'name_th']);

        if ($provinces->count() !== count($provinceIds)) {
            throw ValidationException::withMessages([
                'thailand_province_ids' => ['มีจังหวัดที่เลือกไม่ถูกต้องหรือไม่พบในระบบ'],
            ]);
        }

        $invalid = $provinces->first(
            fn (ThailandProvince $p) => (string) $p->region_code !== (string) $region->parent_zone_code
        );

        if ($invalid !== null) {
            throw ValidationException::withMessages([
                'thailand_province_ids' => ['จังหวัด '.$invalid->name_th.' ไม่อยู่ในภูมิภาคที่เลือก'],
            ]);
        }

        return $provinceIds;
    }

    /**
     * @param  list<int|string>|null  $provinceIds
     */
    protected function syncRouteProvinces(ParentZone $zone, ?array $provinceIds, bool $allRegions): void
    {
        if (! SchemaCache::hasTable('tb_parent_zone_thailand_province')) {
            return;
        }

        if ($allRegions || ! $zone->isRoute()) {
            $zone->thailandProvinces()->detach();

            return;
        }

        $ids = collect($provinceIds ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $zone->thailandProvinces()->sync($ids);
    }

    private function paginateCollection(Collection $items, Request $request, string $pageName, int $perPage = 10): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input($pageName, 1));
        $items = $items->values();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
                'query' => $request->query(),
            ]
        );
    }
}
