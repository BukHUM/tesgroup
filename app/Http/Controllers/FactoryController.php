<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Factory;
use App\Models\HospitalContract;
use App\Models\ParentZone;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FactoryController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status', 'zone', 'region_status'];

    private const LIST_SESSION_KEY = 'factories.index.last_query';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Factory::class);

        $query = $this->buildFactoryIndexQuery($request);

        $statsRow = Factory::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as stopped
            ')
            ->first();

        $activeCount = (int) ($statsRow->active ?? 0);
        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => $activeCount,
            'operating' => $activeCount,
            'stopped' => (int) ($statsRow->stopped ?? 0),
        ];

        $perPage = $this->resolvePerPage($request, 20);
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->factoryIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('shot_name', 'asc')
                ->forPage($currentPage, $perPage)
                ->get();
            $factories = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $factories = $query->orderBy('shot_name', 'asc')->paginate($perPage);
        }

        $regions = ParentZone::query()
            ->active()
            ->regions()
            ->orderBy('parent_zone_name', 'asc')
            ->get(['id', 'parent_zone_name', 'parent_zone_code']);

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($factories, $request, 'factories.index')) {
            return $redirect;
        }

        return view('factories.index', compact('factories', 'stats', 'regions'));
    }

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildFactoryIndexQuery($request)->orderBy('shot_name')->get();
        $rows = $items->values()->map(fn (Factory $f, int $i) => [
            $i + 1,
            $f->id,
            $f->factory_code ?? '',
            $f->shot_name,
            $f->full_name ?? '',
            $f->parentZone?->parent_zone_name ?? '',
            $f->phone ?? '',
            (int) $f->inactive === 0 ? 'ใช้งาน' : 'หยุดดำเนินการ',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อย่อ', 'ชื่อเต็ม', 'เขตพื้นที่', 'โทรศัพท์', 'สถานะ'],
            $rows,
            'โรงกำจัด_'.now()->format('Y-m-d_His').'.xlsx',
            'โรงกำจัด'
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            Factory::class,
            'factories.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (Factory $factory) => $this->deleteFactoryRecord($factory)
        );
    }

    private function deleteFactoryRecord(Factory $factory): void
    {
        $this->deleteWithInactiveThenPermanent(
            $factory,
            ['update_by' => auth()->id()],
            fn (Factory $f) => $this->assertFactoryCanBePermanentlyDeleted($f)
        );
    }

    private function assertFactoryCanBePermanentlyDeleted(Factory $factory): void
    {
        if ($factory->transactions()->exists()) {
            throw new \RuntimeException('มีธุรกรรมอ้างอิงอยู่');
        }

        if (HospitalContract::where('factory_id', $factory->id)->exists()) {
            throw new \RuntimeException('มีสัญญาอ้างอิงอยู่');
        }
    }

    private function buildFactoryIndexQuery(Request $request): Builder
    {
        $query = Factory::query()->with(['parentZone', 'parentZone.parentZone', 'regions']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('shot_name', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('factory_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active' || $request->status === 'operating') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'stopped') {
                $query->where('inactive', 1);
            }
        }

        if ($request->filled('zone')) {
            $regionId = (int) $request->zone;
            if (ParentZone::query()->active()->regions()->where('id', $regionId)->exists()) {
                $this->applyFactoryRegionFilter($query, $regionId);
            }
        }

        $this->applyFactoryRegionStatusFilter($query, $request);

        return $query;
    }

    private function applyFactoryRegionStatusFilter(Builder $query, Request $request): void
    {
        if (! $request->filled('region_status')) {
            return;
        }

        match ($request->input('region_status')) {
            'missing' => $query->whereDoesntHave('regions')->whereNull('parent_zone_id'),
            'assigned' => $query->where(function (Builder $q): void {
                $q->whereHas('regions')->orWhereNotNull('parent_zone_id');
            }),
            default => null,
        };
    }

    private function applyFactoryRegionFilter(Builder $query, int $regionId): void
    {
        $query->where(function ($q) use ($regionId) {
            $q->where('parent_zone_id', $regionId)
                ->orWhereHas('regions', fn (Builder $regionQuery) => $regionQuery->where('tb_parent_zone.id', $regionId))
                ->orWhereHas('parentZone', function ($zoneQuery) use ($regionId) {
                    $zoneQuery->where('parent_id', $regionId);
                });
        });
    }

    /** @return list<int> */
    private function validatedFactoryRegionIds(Request $request): array
    {
        $request->validate([
            'region_ids' => 'required|array|min:1',
            'region_ids.*' => 'integer|distinct',
        ], [
            'region_ids.required' => 'กรุณาเลือกอย่างน้อย 1 ภูมิภาค',
            'region_ids.min' => 'กรุณาเลือกอย่างน้อย 1 ภูมิภาค',
        ]);

        $ids = collect($request->input('region_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $validIds = ParentZone::query()
            ->active()
            ->regions()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($validIds->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'region_ids' => 'มีภูมิภาคที่เลือกไม่ถูกต้อง',
            ]);
        }

        return $validIds->all();
    }

    private function syncFactoryRegions(Factory $factory, array $regionIds): void
    {
        $factory->regions()->sync($regionIds);

        $factory->load('parentZone');
        if (! $factory->parentZone?->isRoute()) {
            $factory->update(['parent_zone_id' => $regionIds[0] ?? null]);
        }
    }

    /**
     * When the index has no search/zone filters, row counts match global stats buckets.
     *
     * @param  array{total: int, active: int, operating: int, stopped: int}  $stats
     */
    private function factoryIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('zone') || $request->filled('region_status')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active' || $request->status === 'operating') {
                return $stats['active'];
            }
            if ($request->status === 'stopped') {
                return $stats['stopped'];
            }

            return $stats['total'];
        }

        return $stats['total'];
    }

    /**
     * AJAX search for suggestions
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $factories = Factory::with('parentZone')
            ->where(function ($q) use ($query) {
                $q->where('shot_name', 'like', "%{$query}%")
                    ->orWhere('full_name', 'like', "%{$query}%")
                    ->orWhere('factory_code', 'like', "%{$query}%")
                    ->orWhere('address', 'like', "%{$query}%")
                    ->orWhere('phone', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $suggestions = $factories->map(function ($factory) {
            return [
                'name' => $factory->shot_name,
                'code' => $factory->factory_code,
                'phone' => $factory->phone,
                'status' => $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
                'zone' => $factory->parentZone->parent_zone_name ?? 'ไม่ระบุเขต',
                'url' => route('factories.show', $factory->id),
            ];
        });

        return response()->json($suggestions);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Factory::class);

        $parentZones = ParentZone::query()->active()->regions()->orderBy('parent_zone_name', 'asc')->get();

        return view('factories.create', compact('parentZones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Factory::class);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'shot_name' => 'nullable|string|max:255',
            'factory_code' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'fax' => 'nullable|string|max:100',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'can_receive_transfer' => 'nullable|boolean',
            'can_dispose' => 'nullable|boolean',
        ]);

        $regionIds = $this->validatedFactoryRegionIds($request);

        $payload = [
            'inactive' => 0,
            'shot_name' => $request->input('shot_name') ?: $request->full_name,
            'full_name' => $request->full_name,
            'factory_code' => $request->factory_code,
            'address' => $request->address,
            'phone' => $request->phone,
            'fax' => $request->fax,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'note' => $request->note,
            'parent_zone_id' => $regionIds[0] ?? null,
            'update_by' => auth()->id(),
        ];
        if (SchemaCache::hasColumn('tb_factory', 'can_receive_transfer')) {
            $payload['can_receive_transfer'] = $request->boolean('can_receive_transfer');
            $payload['can_dispose'] = $request->has('can_dispose') ? $request->boolean('can_dispose') : true;
        }

        $factory = Factory::create($payload);

        $this->syncFactoryRegions($factory, $regionIds);

        return $this->redirectAfterFactorySave(
            $request,
            $factory,
            'เพิ่มโรงกำจัดมูลฝอยเรียบร้อยแล้ว'
        );
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $factory = Factory::with([
            'parentZone.parentZone',
            'regions',
            'updater:id,full_name,uname',
        ])->findOrFail($id);

        $this->authorize('view', $factory);

        return view('factories.show', compact('factory'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $factory = Factory::with('regions')->findOrFail($id);
        $this->authorize('update', $factory);

        $parentZones = ParentZone::query()->active()->regions()->orderBy('parent_zone_name', 'asc')->get();

        return view('factories.edit', compact('factory', 'parentZones'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $factory = Factory::findOrFail($id);
        $this->authorize('update', $factory);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'shot_name' => 'nullable|string|max:255',
            'factory_code' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'fax' => 'nullable|string|max:100',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'inactive' => 'required|integer|in:0,1',
            'can_receive_transfer' => 'nullable|boolean',
            'can_dispose' => 'nullable|boolean',
        ]);

        $regionIds = $this->validatedFactoryRegionIds($request);

        $payload = [
            'inactive' => $request->inactive,
            'shot_name' => $request->input('shot_name') ?: $request->full_name,
            'full_name' => $request->full_name,
            'factory_code' => $request->factory_code,
            'address' => $request->address,
            'phone' => $request->phone,
            'fax' => $request->fax,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'note' => $request->note,
            'update_by' => auth()->id(),
        ];
        if (SchemaCache::hasColumn('tb_factory', 'can_receive_transfer')) {
            $payload['can_receive_transfer'] = $request->boolean('can_receive_transfer');
            $payload['can_dispose'] = $request->has('can_dispose') ? $request->boolean('can_dispose') : true;
        }

        $factory->update($payload);

        $this->syncFactoryRegions($factory, $regionIds);

        return $this->redirectAfterFactorySave(
            $request,
            $factory,
            'บันทึกโรงกำจัดมูลฝอยเรียบร้อยแล้ว'
        );
    }

    private function redirectAfterFactorySave(Request $request, Factory $factory, string $message): RedirectResponse
    {
        return $this->redirectAfterFormSave(
            $request,
            ['factories.index', 'factories.edit', 'factories.show', 'factories.create'],
            $this->relativeRoute('factories.show', $factory),
            $message
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id): RedirectResponse|JsonResponse
    {
        $factory = Factory::findOrFail($id);
        $this->authorize('delete', $factory);

        try {
            $wasActive = $this->deleteWithInactiveThenPermanent(
                $factory,
                ['update_by' => auth()->id()],
                fn (Factory $f) => $this->assertFactoryCanBePermanentlyDeleted($f)
            );

            return $this->respondInactiveAwareDestroy(
                $request,
                'factories.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $wasActive,
                'ระงับโรงกำจัดมูลฝอยเรียบร้อยแล้ว',
                'ลบโรงกำจัดมูลฝอยออกจากระบบเรียบร้อยแล้ว'
            );
        } catch (\RuntimeException $e) {
            return $this->respondInactiveAwareDestroyError(
                $request,
                'factories.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $e
            );
        }
    }
}
