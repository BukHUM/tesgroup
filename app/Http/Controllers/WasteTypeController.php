<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\WasteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class WasteTypeController extends Controller
{
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'search', 'status'];

    private const LIST_SESSION_KEY = 'waste-types.index.last_query';
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $newThreshold = now()->subMonth();

        $query = WasteType::query()->with('updater');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('waste_name', 'like', "%{$search}%")
                  ->orWhere('note', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        } else {
            // Default: show all waste types
            // No filter applied
        }

        $statsRow = WasteType::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN inactive = 0 AND created_at >= ? THEN 1 ELSE 0 END) as new_count
            ', [$newThreshold])
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
            'new' => (int) ($statsRow->new_count ?? 0),
        ];

        $perPage = 10;
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->wasteTypeIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('waste_name', 'asc')
                ->forPage($currentPage, $perPage)
                ->get();
            $wasteTypes = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $wasteTypes = $query->orderBy('waste_name', 'asc')->paginate($perPage);
        }

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($wasteTypes, $request, 'waste-types.index')) {
            return $redirect;
        }

        return view('waste-types.index', compact('wasteTypes', 'stats'));
    }

    /**
     * When the index has no search filter, row counts match global stats buckets.
     *
     * @param  array{total: int, active: int, inactive: int, new: int}  $stats
     */
    private function wasteTypeIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['active'];
            }
            if ($request->status === 'inactive') {
                return $stats['inactive'];
            }

            return $stats['total'];
        }

        return $stats['total'];
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('waste-types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'waste_name' => 'required|string|max:255',
            'note' => 'nullable|string|max:500',
        ]);

        WasteType::create([
            'inactive' => 0,
            'waste_name' => $request->waste_name,
            'note' => $request->note,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('waste-types.index')
            ->with('success', 'เพิ่มประเภทมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $wasteType = WasteType::findOrFail($id);
        return view('waste-types.show', compact('wasteType'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $wasteType = WasteType::findOrFail($id);
        return view('waste-types.edit', compact('wasteType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'waste_name' => 'required|string|max:255',
            'note' => 'nullable|string|max:500',
            'inactive' => 'required|integer|in:0,1',
        ]);

        $wasteType = WasteType::findOrFail($id);
        $wasteType->update([
            'inactive' => $request->inactive,
            'waste_name' => $request->waste_name,
            'note' => $request->note,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('waste-types.index')
            ->with('success', 'อัปเดตประเภทมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id): RedirectResponse|JsonResponse
    {
        $wasteType = WasteType::findOrFail($id);
        $wasteType->update([
            'inactive' => 1,
            'update_by' => auth()->id(),
        ]);

        return $this->respondAfterListMutation(
            $request,
            'waste-types.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            'ลบประเภทมูลฝอยเรียบร้อยแล้ว'
        );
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

        $wasteTypes = WasteType::where(function($q) use ($query) {
                $q->where('waste_name', 'like', "%{$query}%")
                  ->orWhere('note', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $suggestions = $wasteTypes->map(function($wasteType) {
            return [
                'name' => $wasteType->waste_name,
                'note' => $wasteType->note,
                'status' => $wasteType->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
                'url' => route('waste-types.show', $wasteType->id)
            ];
        });

        return response()->json($suggestions);
    }
}
