<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Http\Controllers\Concerns\ValidatesHospitalTypeName;
use App\Models\Hospital;
use App\Models\HospitalType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HospitalTypeController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;
    use ValidatesHospitalTypeName;

    private const LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status'];

    private const LIST_SESSION_KEY = 'hospital-types.index.last_query';

    public function index(Request $request)
    {
        $newThreshold = now()->subMonth();
        $query = $this->buildHospitalTypeIndexQuery($request);

        $statsRow = HospitalType::query()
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

        $listTotal = $this->hospitalTypeIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('type_name', 'asc')
                ->forPage($currentPage, $perPage)
                ->get();
            $hospitalTypes = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $hospitalTypes = $query->orderBy('type_name', 'asc')->paginate($perPage);
        }

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($hospitalTypes, $request, 'hospital-types.index')) {
            return $redirect;
        }

        return view('hospital-types.index', compact('hospitalTypes', 'stats'));
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            HospitalType::class,
            'hospital-types.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (HospitalType $type) => $this->deleteHospitalTypeRecord($type)
        );
    }

    public function show(HospitalType $hospitalType)
    {
        $hospitalType->load(['updater'])->loadCount('hospitals');

        return view('hospital-types.show', compact('hospitalType'));
    }

    public function create()
    {
        return view('hospital-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            $this->hospitalTypeNameRules(),
            $this->hospitalTypeNameMessages()
        );

        HospitalType::create([
            'type_name' => trim($validated['type_name']),
            'inactive' => 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return $this->redirectAfterFormSave(
            $request,
            ['hospital-types.index', 'hospital-types.create', 'hospital-types.edit'],
            $this->relativeRoute('hospital-types.index'),
            'เพิ่มประเภทโรงพยาบาลเรียบร้อยแล้ว'
        );
    }

    public function edit(HospitalType $hospitalType)
    {
        $hospitalType->loadCount('hospitals');

        return view('hospital-types.edit', compact('hospitalType'));
    }

    public function update(Request $request, HospitalType $hospitalType): RedirectResponse
    {
        $validated = $request->validate(
            array_merge($this->hospitalTypeNameRules($hospitalType->id), [
                'inactive' => 'required|integer|in:0,1',
            ]),
            array_merge($this->hospitalTypeNameMessages(), [
                'inactive.required' => 'กรุณาเลือกสถานะ',
                'inactive.in' => 'สถานะไม่ถูกต้อง',
            ])
        );

        $oldName = $hospitalType->type_name;
        $newName = trim($validated['type_name']);

        DB::transaction(function () use ($hospitalType, $validated, $oldName, $newName) {
            $hospitalType->update([
                'type_name' => $newName,
                'inactive' => (int) $validated['inactive'],
                'update_by' => auth()->id() ?? 0,
            ]);

            if ($oldName !== $newName) {
                Hospital::where('hospital_type', $oldName)->update(['hospital_type' => $newName]);
            }
        });

        return $this->redirectAfterFormSave(
            $request,
            ['hospital-types.index', 'hospital-types.create', 'hospital-types.edit'],
            $this->relativeRoute('hospital-types.index'),
            'อัปเดตประเภทโรงพยาบาลเรียบร้อยแล้ว'
        );
    }

    public function destroy(Request $request, HospitalType $hospitalType): RedirectResponse|JsonResponse
    {
        try {
            $wasActive = $this->deleteWithInactiveThenPermanent(
                $hospitalType,
                ['update_by' => auth()->id() ?? 0],
                fn (HospitalType $type) => $this->assertHospitalTypeCanBePermanentlyDeleted($type)
            );

            return $this->respondInactiveAwareDestroy(
                $request,
                'hospital-types.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $wasActive,
                'ระงับประเภทโรงพยาบาลเรียบร้อยแล้ว',
                'ลบประเภทโรงพยาบาลออกจากระบบเรียบร้อยแล้ว'
            );
        } catch (\RuntimeException $e) {
            return $this->respondInactiveAwareDestroyError(
                $request,
                'hospital-types.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                $e
            );
        }
    }

    private function deleteHospitalTypeRecord(HospitalType $hospitalType): void
    {
        $this->deleteWithInactiveThenPermanent(
            $hospitalType,
            ['update_by' => auth()->id() ?? 0],
            fn (HospitalType $type) => $this->assertHospitalTypeCanBePermanentlyDeleted($type)
        );
    }

    private function assertHospitalTypeCanBePermanentlyDeleted(HospitalType $hospitalType): void
    {
        if ($hospitalType->hospitals()->exists()) {
            throw new \RuntimeException('มีโรงพยาบาลใช้ประเภทนี้อยู่ — ลบไม่ได้ (ปิดใช้งานแทน)');
        }
    }

    private function buildHospitalTypeIndexQuery(Request $request): Builder
    {
        $query = HospitalType::query()
            ->with('updater')
            ->withCount('hospitals');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('type_name', 'like', "%{$search}%");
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
     * @param  array{total: int, active: int, inactive: int, new: int}  $stats
     */
    private function hospitalTypeIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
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
}
