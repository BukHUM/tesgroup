<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Http\Requests\StoreWasteTypeRequest;
use App\Http\Requests\UpdateWasteTypeRequest;
use App\Models\HospitalContract;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WasteTypeController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status'];

    private const LIST_SESSION_KEY = 'waste-types.index.last_query';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', WasteType::class);

        $newThreshold = now()->subMonth();
        $query = $this->buildWasteTypeIndexQuery($request);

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

        $perPage = $this->resolvePerPage($request, 20);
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

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildWasteTypeIndexQuery($request)->orderBy('waste_name')->get();
        $rows = $items->values()->map(fn (WasteType $w, int $i) => [
            $i + 1,
            $w->id,
            $w->waste_name,
            $w->note ?? '',
            (int) $w->inactive === 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'ชื่อประเภท', 'หมายเหตุ', 'สถานะ'],
            $rows,
            'ประเภทมูลฝอย_'.now()->format('Y-m-d_His').'.xlsx',
            'ประเภทมูลฝอย'
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            WasteType::class,
            'waste-types.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (WasteType $wasteType) => $this->deleteWasteTypeRecord($wasteType)
        );
    }

    private function deleteWasteTypeRecord(WasteType $wasteType): void
    {
        $this->deleteWithInactiveThenPermanent(
            $wasteType,
            ['update_by' => auth()->id()],
            fn (WasteType $w) => $this->assertWasteTypeCanBePermanentlyDeleted($w)
        );
    }

    private function assertWasteTypeCanBePermanentlyDeleted(WasteType $wasteType): void
    {
        if (Transaction::where('waste_type_id', $wasteType->id)->exists()) {
            throw new \RuntimeException('มีธุรกรรมอ้างอิงอยู่');
        }

        if (TransactionDtl::where('waste_type_id', $wasteType->id)->exists()) {
            throw new \RuntimeException('มีรายละเอียดธุรกรรมอ้างอิงอยู่');
        }

        if (HospitalContract::where('waste_type_id', $wasteType->id)->exists()) {
            throw new \RuntimeException('มีสัญญาอ้างอิงอยู่');
        }
    }

    private function buildWasteTypeIndexQuery(Request $request): Builder
    {
        $query = WasteType::query()->with('updater');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('waste_name', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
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
        $this->authorize('create', WasteType::class);

        return view('waste-types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWasteTypeRequest $request)
    {
        WasteType::create([
            'inactive' => 0,
            'waste_name' => $request->validated('waste_name'),
            'note' => $request->validated('note'),
            'update_by' => auth()->id(),
        ]);

        return $this->redirectAfterFormSave(
            $request,
            ['waste-types.index', 'waste-types.create', 'waste-types.edit', 'waste-types.show'],
            $this->relativeRoute('waste-types.index'),
            'เพิ่มประเภทมูลฝอยเรียบร้อยแล้ว'
        );
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $wasteType = WasteType::findOrFail($id);
        $this->authorize('view', $wasteType);

        return view('waste-types.show', compact('wasteType'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $wasteType = WasteType::findOrFail($id);
        $this->authorize('update', $wasteType);

        return view('waste-types.edit', compact('wasteType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWasteTypeRequest $request, $id)
    {
        $wasteType = WasteType::findOrFail($id);

        $wasteType->update([
            'inactive' => $request->validated('inactive'),
            'waste_name' => $request->validated('waste_name'),
            'note' => $request->validated('note'),
            'update_by' => auth()->id(),
        ]);

        return $this->redirectAfterFormSave(
            $request,
            ['waste-types.index', 'waste-types.create', 'waste-types.edit', 'waste-types.show'],
            $this->relativeRoute('waste-types.index'),
            'อัปเดตประเภทมูลฝอยเรียบร้อยแล้ว'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id): RedirectResponse|JsonResponse
    {
        $wasteType = WasteType::findOrFail($id);
        $this->authorize('delete', $wasteType);

        try {
            $wasActive = $this->deleteWithInactiveThenPermanent(
                $wasteType,
                ['update_by' => auth()->id()],
                fn (WasteType $w) => $this->assertWasteTypeCanBePermanentlyDeleted($w)
            );

            return $this->respondInactiveAwareDestroy(
                $request,
                'waste-types.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $wasActive,
                'ระงับประเภทมูลฝอยเรียบร้อยแล้ว',
                'ลบประเภทมูลฝอยออกจากระบบเรียบร้อยแล้ว'
            );
        } catch (\RuntimeException $e) {
            return $this->respondInactiveAwareDestroyError(
                $request,
                'waste-types.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $e
            );
        }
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

        $wasteTypes = WasteType::where(function ($q) use ($query) {
            $q->where('waste_name', 'like', "%{$query}%")
                ->orWhere('note', 'like', "%{$query}%");
        })
            ->limit(10)
            ->get();

        $suggestions = $wasteTypes->map(function ($wasteType) {
            return [
                'name' => $wasteType->waste_name,
                'note' => $wasteType->note,
                'status' => $wasteType->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
                'url' => route('waste-types.show', $wasteType->id),
            ];
        });

        return response()->json($suggestions);
    }
}
