<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\DeletesInactiveThenPermanent;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\ParentZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HospitalController extends Controller
{
    use DeletesInactiveThenPermanent;
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'per_page', 'search', 'status', 'zone', 'type'];

    private const LIST_SESSION_KEY = 'hospitals.index.last_query';
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $newHospitalThreshold = now()->subMonth();
        $query = $this->buildHospitalIndexQuery($request);

        $statsRow = Hospital::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as suspended,
                SUM(CASE WHEN inactive = 0 AND created_at >= ? THEN 1 ELSE 0 END) as new_count
            ', [$newHospitalThreshold])
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'new' => (int) ($statsRow->new_count ?? 0),
            'suspended' => (int) ($statsRow->suspended ?? 0),
        ];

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

        $hospitalTypes = Hospital::select('hospital_type')
            ->whereNotNull('hospital_type')
            ->where('hospital_type', '!=', '')
            ->distinct()
            ->orderBy('hospital_type', 'asc')
            ->pluck('hospital_type');

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($hospitals, $request, 'hospitals.index')) {
            return $redirect;
        }

        return view('hospitals.index', compact('hospitals', 'stats', 'parentZones', 'hospitalTypes'));
    }

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildHospitalIndexQuery($request)->orderBy('hospital_name')->get();
        $rows = $items->values()->map(fn (Hospital $h, int $i) => [
            $i + 1,
            $h->id,
            $h->hospital_code ?? '',
            $h->hospital_name,
            $h->hospital_type ?? '',
            $h->parentZone?->parentZone?->parent_zone_name ?? $h->parentZone?->parent_zone_name ?? '',
            $h->tel ?? '',
            $h->email011 ?? '',
            (int) $h->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'รหัส', 'ชื่อโรงพยาบาล', 'ประเภท', 'ภูมิภาค/สาย', 'โทรศัพท์', 'อีเมล', 'สถานะ'],
            $rows,
            'โรงพยาบาล_'.now()->format('Y-m-d_His').'.xlsx',
            'โรงพยาบาล'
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

        if (\App\Models\Printer::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีปริ๊นเตอร์ผูกกับโรงพยาบาลนี้');
        }

        if (\App\Models\Scale::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีเครื่องชั่งผูกกับโรงพยาบาลนี้');
        }

        if (\App\Models\Inverter::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีเครื่องแปลงไฟผูกกับโรงพยาบาลนี้');
        }

        if (\App\Models\TankQrcode::where('hospital_id', $hospital->id)->exists()) {
            throw new \RuntimeException('มีถังขยะผูกกับโรงพยาบาลนี้');
        }
    }

    private function buildHospitalIndexQuery(Request $request): Builder
    {
        $newHospitalThreshold = now()->subMonth();
        $query = Hospital::with(['parentZone.parentZone']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('hospital_name', 'like', "%{$search}%")
                    ->orWhere('hospital_code', 'like', "%{$search}%")
                    ->orWhere('tel', 'like', "%{$search}%")
                    ->orWhere('email011', 'like', "%{$search}%")
                    ->orWhere('hospital_type', 'like', "%{$search}%");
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
            $query->where('hospital_type', $request->type);
        }

        return $query;
    }

    /**
     * When the index has no search/zone/type filters, row counts match dashboard stats buckets.
     *
     * @param  array{total: int, active: int, new: int, suspended: int}  $stats
     */
    private function hospitalIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('zone') || $request->filled('type')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['active'];
            }
            if ($request->status === 'suspended') {
                return $stats['suspended'];
            }
            if ($request->status === 'new') {
                return $stats['new'];
            }

            return $stats['total'];
        }

        return $stats['active'];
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
            $hospitals = Hospital::with(['parentZone.parentZone'])
                ->where('inactive', 0)
                ->where(function ($q) use ($query) {
                    $q->where('hospital_name', 'like', "%{$query}%")
                        ->orWhere('hospital_code', 'like', "%{$query}%")
                        ->orWhere('tel', 'like', "%{$query}%")
                        ->orWhere('email011', 'like', "%{$query}%")
                        ->orWhere('hospital_type', 'like', "%{$query}%");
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
                        'email' => $hospital->email011,
                        'type' => $hospital->hospital_type,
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
        $regions = $this->orderedActiveRegions();
        $routesByRegionId = $this->routesByRegionIdPayload();

        return view('hospitals.create', compact('regions', 'routesByRegionId'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => 'required|email|max:255',
            'region_id' => ['required', 'integer', Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->whereNull('parent_id')->where('inactive', 0))],
            'route_id' => ['nullable', 'integer', 'exists:tb_parent_zone,id'],
            'hospital_type' => 'required|string|max:50',
            'collection_schedule_note' => ['nullable', 'string', 'max:2000'],
            'contract_document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
        ]);

        try {
            $parentZoneId = $this->validateAndResolveParentZoneId($request);

            DB::beginTransaction();

            $hospital = Hospital::create([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'email011' => $request->email011,
                'email012' => $request->email012,
                'email02' => $request->email02,
                'email03' => $request->email03,
                'email04' => $request->email04,
                'email05' => $request->email05,
                'hospital_code' => $request->hospital_code,
                'hospital_type' => $request->hospital_type,
                'payment_type1' => $request->payment_type1,
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'time_in' => $request->time_in,
                'time_out' => $request->time_out,
                'note' => $request->note,
                'collection_schedule_note' => $request->collection_schedule_note,
                'parent_zone_id' => $parentZoneId,
                'inactive' => 0,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $this->storeContractDocumentIfUploaded($request, $hospital);

            DB::commit();

            return redirect()->route('hospitals.index')
                ->with('success', 'เพิ่มโรงพยาบาลเรียบร้อยแล้ว');

        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาด: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Hospital $hospital)
    {
        $hospital->load(['parentZone.parentZone']);

        return view('hospitals.show', compact('hospital'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Hospital $hospital)
    {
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

        return view('hospitals.edit', compact('hospital', 'regions', 'routesByRegionId', 'initialRegionId', 'initialRouteId'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Hospital $hospital)
    {
        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => 'required|email|max:255',
            'region_id' => ['required', 'integer', Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->whereNull('parent_id')->where('inactive', 0))],
            'route_id' => ['nullable', 'integer', 'exists:tb_parent_zone,id'],
            'hospital_type' => 'required|string|max:50',
            'collection_schedule_note' => ['nullable', 'string', 'max:2000'],
            'contract_document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
            'remove_contract_document' => ['nullable', 'boolean'],
        ]);

        try {
            $parentZoneId = $this->validateAndResolveParentZoneId($request);

            DB::beginTransaction();

            $hospital->update([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'email011' => $request->email011,
                'email012' => $request->email012,
                'email02' => $request->email02,
                'email03' => $request->email03,
                'email04' => $request->email04,
                'email05' => $request->email05,
                'hospital_code' => $request->hospital_code,
                'hospital_type' => $request->hospital_type,
                'payment_type1' => $request->payment_type1,
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'time_in' => $request->time_in,
                'time_out' => $request->time_out,
                'note' => $request->note,
                'collection_schedule_note' => $request->collection_schedule_note,
                'parent_zone_id' => $parentZoneId,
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

            DB::commit();

            return redirect()->route('hospitals.index')
                ->with('success', 'อัปเดตข้อมูลโรงพยาบาลเรียบร้อยแล้ว');

        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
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
    protected function validateAndResolveParentZoneId(Request $request): int
    {
        $regionId = (int) $request->region_id;

        $routeCount = ParentZone::routes()->active()->where('parent_id', $regionId)->count();

        if ($routeCount > 0) {
            if (! $request->filled('route_id')) {
                throw ValidationException::withMessages(['route_id' => 'กรุณาเลือกสายงานในภูมิภาคนี้']);
            }
            $routeId = (int) $request->route_id;
            $ok = ParentZone::routes()->active()->where('parent_id', $regionId)->whereKey($routeId)->exists();
            if (! $ok) {
                throw ValidationException::withMessages(['route_id' => 'สายงานไม่ตรงกับภูมิภาคที่เลือก']);
            }

            return $routeId;
        }

        return $regionId;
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
}
