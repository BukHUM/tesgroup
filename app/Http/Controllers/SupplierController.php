<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\BuyItem;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status'];

    private const LIST_SESSION_KEY = 'suppliers.index.last_query';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Supplier::class);

        $query = $this->buildIndexQuery($request);

        $statsRow = Supplier::query()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active, SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive')
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
        ];

        $perPage = $this->resolvePerPage($request, 20);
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

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildIndexQuery($request)->orderBy('sup_name')->get();
        $rows = $items->values()->map(fn (Supplier $s, int $i) => [
            $i + 1,
            $s->id,
            $s->sup_code ?? '',
            $s->sup_name,
            (int) $s->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อตัวแทนจำหน่าย', 'สถานะ'],
            $rows,
            'ตัวแทนจำหน่าย_'.now()->format('Y-m-d_His').'.xlsx',
            'ตัวแทนจำหน่าย'
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            Supplier::class,
            'suppliers.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (Supplier $supplier) => $this->deleteSupplierRecord($supplier)
        );
    }

    private function deleteSupplierRecord(Supplier $supplier): void
    {
        $this->deleteWithInactiveThenPermanent(
            $supplier,
            ['update_by' => auth()->id()],
            fn (Supplier $s) => $this->assertSupplierCanBePermanentlyDeleted($s)
        );
    }

    private function assertSupplierCanBePermanentlyDeleted(Supplier $supplier): void
    {
        if (BuyItem::where('sup_id', $supplier->id)->exists()) {
            throw new \RuntimeException('มีรายการซื้ออ้างอิงอยู่');
        }
    }

    private function buildIndexQuery(Request $request): Builder
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sup_name', 'like', "%{$search}%")
                    ->orWhere('sup_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        }

        return $query;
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
        $this->authorize('create', Supplier::class);

        return view('suppliers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Supplier::class);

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

        return $this->redirectAfterFormSave(
            $request,
            ['suppliers.index', 'suppliers.create', 'suppliers.edit', 'suppliers.show'],
            $this->relativeRoute('suppliers.index'),
            'เพิ่มตัวแทนจำหน่ายเรียบร้อยแล้ว'
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier)
    {
        $this->authorize('view', $supplier);

        return view('suppliers.show', compact('supplier'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier)
    {
        $this->authorize('update', $supplier);

        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $this->authorize('update', $supplier);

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

        return $this->redirectAfterFormSave(
            $request,
            ['suppliers.index', 'suppliers.create', 'suppliers.edit', 'suppliers.show'],
            $this->relativeRoute('suppliers.index'),
            'อัปเดตข้อมูลตัวแทนจำหน่ายเรียบร้อยแล้ว'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $supplier);

        try {
            $wasActive = $this->deleteWithInactiveThenPermanent(
                $supplier,
                ['update_by' => auth()->id()],
                fn (Supplier $s) => $this->assertSupplierCanBePermanentlyDeleted($s)
            );

            return $this->respondInactiveAwareDestroy(
                $request,
                'suppliers.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $wasActive,
                'ระงับตัวแทนจำหน่ายเรียบร้อยแล้ว',
                'ลบตัวแทนจำหน่ายออกจากระบบเรียบร้อยแล้ว'
            );
        } catch (\RuntimeException $e) {
            return $this->respondInactiveAwareDestroyError(
                $request,
                'suppliers.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $e
            );
        }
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

        return $this->redirectToRoute('suppliers.index', [], 'success', "เปลี่ยนสถานะตัวแทนจำหน่ายเป็น {$status} เรียบร้อยแล้ว");
    }

    /**
     * Search suppliers for AJAX requests
     */
    public function search(Request $request)
    {
        $query = $request->get('q');

        $suppliers = Supplier::where('inactive', 0)
            ->where(function ($q) use ($query) {
                $q->where('sup_name', 'like', "%{$query}%")
                    ->orWhere('sup_code', 'like', "%{$query}%");
            })
            ->select('id', 'sup_code', 'sup_name')
            ->limit(10)
            ->get();

        return response()->json($suppliers);
    }
}
