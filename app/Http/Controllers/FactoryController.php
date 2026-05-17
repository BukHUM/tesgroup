<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Factory;
use App\Models\ParentZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class FactoryController extends Controller
{
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'search', 'status', 'zone'];

    private const LIST_SESSION_KEY = 'factories.index.last_query';
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Factory::with('parentZone');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('shot_name', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('factory_code', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'stopped') {
                $query->where('inactive', 1);
            } elseif ($request->status === 'operating') {
                $query->where('inactive', 0);
            }
        } else {
            // Default: show all factories
            // No filter applied
        }

        // Filter by parent zone
        if ($request->filled('zone')) {
            $query->where('parent_zone_id', $request->zone);
        }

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

        $perPage = 10;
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

        // Get parent zones for filter dropdown
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($factories, $request, 'factories.index')) {
            return $redirect;
        }

        return view('factories.index', compact('factories', 'stats', 'parentZones'));
    }

    /**
     * When the index has no search/zone filters, row counts match global stats buckets.
     *
     * @param  array{total: int, active: int, operating: int, stopped: int}  $stats
     */
    private function factoryIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('zone')) {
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
            ->where(function($q) use ($query) {
                $q->where('shot_name', 'like', "%{$query}%")
                  ->orWhere('full_name', 'like', "%{$query}%")
                  ->orWhere('factory_code', 'like', "%{$query}%")
                  ->orWhere('address', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $suggestions = $factories->map(function($factory) {
            return [
                'name' => $factory->shot_name,
                'code' => $factory->factory_code,
                'phone' => $factory->phone,
                'status' => $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
                'zone' => $factory->parentZone->parent_zone_name ?? 'ไม่ระบุเขต',
                'url' => route('factories.show', $factory->id)
            ];
        });

        return response()->json($suggestions);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();
        return view('factories.create', compact('parentZones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'shot_name' => 'required|string|max:255',
            'full_name' => 'required|string|max:255',
            'factory_code' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'fax' => 'nullable|string|max:100',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'parent_zone_id' => 'nullable|integer|exists:tb_parent_zone,id',
        ]);

        Factory::create([
            'inactive' => 0,
            'shot_name' => $request->shot_name,
            'full_name' => $request->full_name,
            'factory_code' => $request->factory_code,
            'address' => $request->address,
            'phone' => $request->phone,
            'fax' => $request->fax,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'note' => $request->note,
            'parent_zone_id' => $request->parent_zone_id,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('factories.index')
            ->with('success', 'เพิ่มโรงกำจัดมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $factory = Factory::with('parentZone')->findOrFail($id);
        return view('factories.show', compact('factory'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $factory = Factory::findOrFail($id);
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();
        return view('factories.edit', compact('factory', 'parentZones'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'shot_name' => 'required|string|max:255',
            'full_name' => 'required|string|max:255',
            'factory_code' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'fax' => 'nullable|string|max:100',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'parent_zone_id' => 'nullable|integer|exists:tb_parent_zone,id',
            'inactive' => 'required|integer|in:0,1',
        ]);

        $factory = Factory::findOrFail($id);
        $factory->update([
            'inactive' => $request->inactive,
            'shot_name' => $request->shot_name,
            'full_name' => $request->full_name,
            'factory_code' => $request->factory_code,
            'address' => $request->address,
            'phone' => $request->phone,
            'fax' => $request->fax,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'note' => $request->note,
            'parent_zone_id' => $request->parent_zone_id,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('factories.index')
            ->with('success', 'อัปเดตโรงกำจัดมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id): RedirectResponse|JsonResponse
    {
        $factory = Factory::findOrFail($id);
        $factory->update([
            'inactive' => 1,
            'update_by' => auth()->id(),
        ]);

        return $this->respondAfterListMutation(
            $request,
            'factories.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            'ลบโรงกำจัดมูลฝอยเรียบร้อยแล้ว'
        );
    }
}
