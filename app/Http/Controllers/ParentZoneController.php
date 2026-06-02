<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\ParentZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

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
            $orphanRoutes = $orphanQuery->withCount(['hospitals as hospitals_count'])->limit(50)->get();
        }

        $regionOptions = $this->sortRegionsByStandardOrder(
            ParentZone::regions()->active()->get()
        );

        $this->rememberListQuery($request, self::ROUTES_LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($routes, $request, 'parent-zones.routes.index')) {
            return $redirect;
        }

        return view('parent-zones.routes-index', compact('routes', 'orphanRoutes', 'stats', 'regionOptions'));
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
        $regions = $this->sortRegionsByStandardOrder(
            ParentZone::regions()->active()->get()
        );

        return view('parent-zones.routes-create', compact('regions'));
    }

    public function routesStore(Request $request)
    {
        $request->validate([
            'parent_id' => [
                'required',
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(function ($q) {
                    $q->whereNull('parent_id');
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
        ], [
            'parent_zone_code.unique' => 'รหัสสายซ้ำในระบบ',
        ]);

        ParentZone::create([
            'parent_id' => (int) $request->parent_id,
            'parent_zone_code' => trim((string) $request->parent_zone_code),
            'parent_zone_name' => trim((string) $request->parent_zone_name),
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return redirect()->to(route('parent-zones.routes.index', [], false))
            ->with('success', 'เพิ่มข้อมูลสายงานเรียบร้อยแล้ว');
    }

    public function show(ParentZone $parentZone)
    {
        $zoneEntityOrder = fn ($q) => $q->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name');

        $parentZone->load([
            'parentZone',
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
        ]);

        $hospitalsList = $parentZone->isRegion()
            ? $parentZone->allHospitalsInRegionTree()
            : $parentZone->hospitals;

        $factoriesList = $parentZone->isRegion()
            ? $parentZone->allFactoriesInRegionTree()
            : $parentZone->factories;

        return view('parent-zones.show', compact('parentZone', 'hospitalsList', 'factoriesList'));
    }

    public function edit(ParentZone $parentZone)
    {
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
        $request->validate([
            'zone_kind' => 'required|in:region,route',
            'parent_zone_code' => [
                Rule::requiredIf(fn () => $request->input('zone_kind') === 'route'),
                'nullable',
                'string',
                'max:50',
                Rule::unique('tb_parent_zone', 'parent_zone_code')->ignore($parentZone->id),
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
        ]);

        $isRoute = $request->zone_kind === 'route';

        if ($isRoute && empty($request->parent_id)) {
            return back()->withInput()->withErrors(['parent_id' => 'กรุณาเลือกภูมิภาค (ภาค) สำหรับสายงาน']);
        }

        if (! $isRoute && $request->filled('parent_id')) {
            return back()->withInput()->withErrors(['parent_id' => 'ระดับภูมิภาคไม่ต้องเลือกภาคหลัก']);
        }

        $newParentId = $isRoute ? (int) $request->parent_id : null;

        if ($newParentId !== null && ParentZone::wouldAssignParentCreateCycle($parentZone, $newParentId)) {
            return back()->withInput()->withErrors(['parent_id' => 'ไม่สามารถเลือกภาคนี้ได้ (จะทำให้เกิดวงโซ่ในลำดับชั้น)']);
        }

        if ($parentZone->isRegion() && ParentZone::where('parent_id', $parentZone->id)->exists() && $newParentId !== null) {
            return back()->withInput()->withErrors(['zone_kind' => 'ภาคนี้มีสายงานย่อยอยู่แล้ว ไม่สามารถเปลี่ยนเป็นระดับสายได้']);
        }

        $parentZone->update([
            'parent_id' => $newParentId,
            'parent_zone_code' => $request->parent_zone_code,
            'parent_zone_name' => $request->parent_zone_name,
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        $list = $parentZone->isRoute()
            ? route('parent-zones.routes.index')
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
        $rows = $items->values()->map(fn (ParentZone $z, int $i) => [
            $i + 1,
            $z->id,
            $z->parent_zone_code ?? '',
            $z->parent_zone_name,
            (int) ($z->routes_count ?? $z->childZones()->count()),
            (int) ($z->hospitals_count ?? $z->hospitals()->count()),
            (int) ($z->factories_count ?? $z->factories()->count()),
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
            (int) ($z->hospitals_count ?? $z->hospitals()->count()),
            (int) $z->inactive === 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อสายงาน', 'ภูมิภาค', 'โรงพยาบาล', 'สถานะ'],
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

    private function buildRegionsIndexQuery(Request $request): Builder
    {
        $query = ParentZone::regions()
            ->withCount([
                'childZones as routes_count',
                'hospitals as hospitals_count',
                'factories as factories_count',
            ]);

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
            ->with('parentZone')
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
            $query->where('parent_id', (int) $request->region);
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
}
