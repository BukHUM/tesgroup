<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class SupplierController extends Controller
{
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'search', 'status'];

    private const LIST_SESSION_KEY = 'suppliers.index.last_query';
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Supplier::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('sup_name', 'like', "%{$search}%")
                  ->orWhere('sup_code', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        }

        $statsRow = Supplier::query()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active, SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive')
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
        ];

        $perPage = 10;
        $currentPage = max(1, (int) $request->input('page', 1));

        if ($this->listTotalMatchesGlobalStats($request)) {
            $listTotal = $this->globalListTotalForFilters($request, $stats);
            $items = $query->clone()
                ->orderBy('sup_name', 'asc')
                ->forPage($currentPage, $perPage)
                ->get();
            $suppliers = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $suppliers = $query->orderBy('sup_name', 'asc')->paginate($perPage);
        }

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($suppliers, $request, 'suppliers.index')) {
            return $redirect;
        }

        return view('suppliers.index', compact('suppliers', 'stats'));
    }

    /**
     * When the index listing is not scoped by search, its row count matches global stats (or one stats bucket).
     */
    private function listTotalMatchesGlobalStats(Request $request): bool
    {
        return ! $request->filled('search');
    }

    /**
     * @param  array{total: int, active: int, inactive: int}  $stats
     */
    private function globalListTotalForFilters(Request $request, array $stats): int
    {
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['active'];
            }
            if ($request->status === 'inactive') {
                return $stats['inactive'];
            }
        }

        return $stats['total'];
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'sup_code' => 'nullable|string|max:15',
            'sup_name' => 'required|string|max:50',
        ]);

        Supplier::create([
            'sup_code' => $request->sup_code,
            'sup_name' => $request->sup_name,
            'inactive' => 0,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'เพิ่มตัวแทนจำหน่ายเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier)
    {
        return view('suppliers.show', compact('supplier'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'sup_code' => 'nullable|string|max:15',
            'sup_name' => 'required|string|max:50',
            'inactive' => 'required|boolean',
        ]);

        $supplier->update([
            'sup_code' => $request->sup_code,
            'sup_name' => $request->sup_name,
            'inactive' => $request->inactive,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'อัปเดตข้อมูลตัวแทนจำหน่ายเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier): RedirectResponse|JsonResponse
    {
        $supplier->delete();

        return $this->respondAfterListMutation(
            $request,
            'suppliers.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            'ลบตัวแทนจำหน่ายเรียบร้อยแล้ว'
        );
    }

    /**
     * Toggle supplier status
     */
    public function toggleStatus(Supplier $supplier)
    {
        $supplier->update([
            'inactive' => $supplier->inactive ? 0 : 1,
            'update_by' => auth()->id(),
        ]);

        $status = $supplier->inactive ? 'หยุดใช้งาน' : 'ใช้งาน';
        
        return redirect()->route('suppliers.index')
            ->with('success', "เปลี่ยนสถานะตัวแทนจำหน่ายเป็น {$status} เรียบร้อยแล้ว");
    }

    /**
     * Search suppliers for AJAX requests
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        
        $suppliers = Supplier::where('inactive', 0)
            ->where(function($q) use ($query) {
                $q->where('sup_name', 'like', "%{$query}%")
                  ->orWhere('sup_code', 'like', "%{$query}%");
            })
            ->select('id', 'sup_code', 'sup_name')
            ->limit(10)
            ->get();

        return response()->json($suppliers);
    }
}
