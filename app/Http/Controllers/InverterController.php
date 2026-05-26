<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\Inverter;
use App\Models\ParentZone;
use App\Services\InverterQrCodeGenerator;
use App\Services\InverterQrPdfExporter;
use App\Support\SearchHighlight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InverterController extends Controller
{
    use HandlesEquipmentPhoto;
    use RedirectsToListIndex;

    public function __construct(
        protected InverterQrCodeGenerator $inverterQrCodeGenerator,
        protected InverterQrPdfExporter $inverterQrPdfExporter,
    ) {}

    public function index(Request $request)
    {
        $query = Inverter::query();

        if ($request->filled('search')) {
            $this->applyInverterSearchFilter($query, (string) $request->search);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('route_id')) {
            $this->applyInverterRouteFilter($query, (int) $request->route_id);
        }

        $statsRow = Inverter::query()
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
            ")
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'maintenance' => (int) ($statsRow->maintenance ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
        ];

        $perPage = 20;
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->inverterIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->with($this->inverterListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->forPage($currentPage, $perPage)
                ->get();
            $inverters = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $inverters = $query->with($this->inverterListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
        }

        $parentZoneRoutes = $this->parentZoneRoutesForSelect();
        $hospitalsForPrint = Hospital::active()
            ->select('id', 'hospital_name', 'parent_zone_id')
            ->orderBy('hospital_name')
            ->get()
            ->map(fn (Hospital $h) => [
                'id' => $h->id,
                'hospital_name' => $h->hospital_name,
                'parent_zone_id' => $h->parent_zone_id,
            ]);

        return view('inverters.index', compact('inverters', 'stats', 'parentZoneRoutes', 'hospitalsForPrint'));
    }

    public function printQrPdf(Request $request)
    {
        $validated = $request->validate([
            'route_id' => 'required|integer|exists:tb_parent_zone,id',
            'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
        ]);

        $routeId = (int) $validated['route_id'];
        $hospitalId = isset($validated['hospital_id']) && $validated['hospital_id'] !== ''
            ? (int) $validated['hospital_id']
            : null;

        $this->validateRouteAndHospital($routeId, $hospitalId);

        $route = ParentZone::query()->active()->routes()->with('parentZone:id,parent_zone_name')->find($routeId);
        if (! $route) {
            return redirect()
                ->to($this->relativeRoute('inverters.index'))
                ->with('error', 'ไม่พบสายงานที่เลือก');
        }

        $inverters = $this->inverterQrPdfExporter->invertersForPrint($routeId, $hospitalId);

        if ($inverters->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('inverters.index'))
                ->with('error', 'ไม่พบเครื่องแปลงไฟที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($inverters->count() > 500) {
            return redirect()
                ->to($this->relativeRoute('inverters.index'))
                ->with('error', 'จำนวนเครื่องแปลงไฟเกิน 500 รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
        }

        $hospitalLabel = 'ทุกโรงพยาบาลในสายงาน';
        if ($hospitalId) {
            $hospitalLabel = Hospital::query()->find($hospitalId)?->hospital_name ?? '—';
        }

        $meta = [
            'route_label' => $route->display_label,
            'hospital_label' => $hospitalLabel,
            'printed_at' => now()->timezone('Asia/Bangkok')->format('d/m/Y H:i'),
        ];

        try {
            return $this->inverterQrPdfExporter->downloadPdf($inverters, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('inverters.index'))
                ->with('error', 'สร้างไฟล์ PDF ไม่สำเร็จ: '.$e->getMessage());
        }
    }

    public function searchSuggestions(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('q', ''));
        $limit = min(max((int) $request->get('limit', 10), 1), 20);

        if (mb_strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'data' => [],
                'query' => $query,
                'total' => 0,
            ]);
        }

        $inverters = Inverter::query()
            ->tap(fn (Builder $q) => $this->applyInverterSearchFilter($q, $query))
            ->with($this->inverterListRelations())
            ->orderBy('qr_code')
            ->limit($limit)
            ->get();

        $data = $inverters->map(fn (Inverter $inverter) => $this->inverterSearchResultItem($inverter, $query))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'query' => $query,
            'total' => $data->count(),
        ]);
    }

    public function create()
    {
        $lookups = $this->inverterFormLookups(null);
        $suggestedQrCode = $this->inverterQrCodeGenerator->generateNext();

        return view('inverters.create', array_merge($lookups, [
            'suggestedQrCode' => $suggestedQrCode,
        ]));
    }

    public function generateQrCode(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'qr_code' => $this->inverterQrCodeGenerator->generateNext(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_inverters,serial_number',
            'inverter_type' => 'required|string|max:255',
            'power_rating' => 'required|numeric|min:0.1',
            'input_voltage' => 'required|numeric|min:0',
            'output_voltage' => 'required|numeric|min:0',
            'route_parent_zone_id' => 'required|integer|exists:tb_parent_zone,id',
            'hospital_id' => 'required|integer|exists:tb_hospital,id',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->equipmentPhotoValidationRules());

        $this->validateRouteAndHospital(
            (int) $validated['route_parent_zone_id'],
            (int) $validated['hospital_id']
        );

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_parent_zone_id', 'parent_zone_id']);
            $data['parent_zone_id'] = null;
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'inverter-photos');
            $data['qr_code'] = $this->inverterQrCodeGenerator->generateNext();
            $inverter = Inverter::create($data);

            DB::commit();

            return $this->redirectAfterInverterSave($request, 'เพิ่มเครื่องแปลงไฟเรียบร้อยแล้ว (QR '.$inverter->qr_code.')');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('inverters.create', [], false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: '.$e->getMessage());
        }
    }

    public function show(Inverter $inverter)
    {
        $inverter->load([
            'hospital:id,hospital_name,hospital_code,parent_zone_id',
            'hospital.parentZone:id,parent_id,parent_zone_name,parent_zone_code',
            'hospital.parentZone.parentZone:id,parent_zone_name',
        ]);

        return view('inverters.show', compact('inverter'));
    }

    public function edit(Inverter $inverter)
    {
        $inverter->loadMissing('hospital.parentZone');
        $lookups = $this->inverterFormLookups($inverter);
        $formRouteId = $this->resolveFormRouteId($inverter);
        $suggestedQrCode = filled($inverter->qr_code)
            ? null
            : $this->inverterQrCodeGenerator->generateNext();

        return view('inverters.edit', array_merge($lookups, compact('inverter', 'formRouteId', 'suggestedQrCode')));
    }

    public function update(Request $request, Inverter $inverter)
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_inverters,serial_number,'.$inverter->id,
            'inverter_type' => 'required|string|max:255',
            'power_rating' => 'required|numeric|min:0.1',
            'input_voltage' => 'required|numeric|min:0',
            'output_voltage' => 'required|numeric|min:0',
            'route_parent_zone_id' => 'required|integer|exists:tb_parent_zone,id',
            'hospital_id' => 'required|integer|exists:tb_hospital,id',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->equipmentPhotoValidationRules());

        $this->validateRouteAndHospital(
            (int) $validated['route_parent_zone_id'],
            (int) $validated['hospital_id']
        );

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_parent_zone_id', 'parent_zone_id']);
            $data['parent_zone_id'] = null;
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $inverter->photo_path, 'inverter-photos');
            if (empty($inverter->qr_code)) {
                $data['qr_code'] = $this->inverterQrCodeGenerator->generateNext();
            }
            $inverter->update($data);

            DB::commit();

            return $this->redirectAfterInverterSave($request, 'อัปเดตข้อมูลเครื่องแปลงไฟเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('inverters.edit', $inverter, false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage());
        }
    }

    public function destroy(Request $request, Inverter $inverter)
    {
        DB::beginTransaction();
        try {
            $this->deleteEquipmentPhotoFile($inverter->photo_path);
            $inverter->delete();
            DB::commit();

            return $this->redirectAfterInverterSave($request, 'ลบเครื่องแปลงไฟเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('inverters.show', $inverter, false))
                ->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: '.$e->getMessage());
        }
    }

    public function generateQR(Inverter $inverter)
    {
        if (! $inverter->qr_code) {
            $inverter->update([
                'qr_code' => $this->inverterQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $inverter->qr_code,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว',
        ]);
    }

    public function printQR(Inverter $inverter)
    {
        if (! $inverter->qr_code) {
            $inverter->update([
                'qr_code' => $this->inverterQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $inverter->qr_code,
            'model' => $inverter->model,
            'brand' => $inverter->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code',
        ]);
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int}  $stats
     */
    private function inverterIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('route_id')) {
            return null;
        }

        if ($request->filled('status')) {
            return match ($request->status) {
                'active' => $stats['active'],
                'maintenance' => $stats['maintenance'],
                'inactive' => $stats['inactive'],
                default => $stats['total'],
            };
        }

        return $stats['total'];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function inverterListRelations(): array
    {
        return [
            'hospital:id,hospital_name,parent_zone_id',
            'hospital.parentZone:id,parent_id,parent_zone_name,parent_zone_code',
            'hospital.parentZone.parentZone:id,parent_zone_name',
        ];
    }

    private function applyInverterRouteFilter(Builder $query, int $routeId): void
    {
        $route = ParentZone::query()->active()->routes()->find($routeId);
        if (! $route) {
            $query->whereRaw('0 = 1');

            return;
        }

        $regionId = (int) $route->parent_id;
        $query->whereHas('hospital', function (Builder $hq) use ($routeId, $regionId) {
            $hq->where(function (Builder $h) use ($routeId, $regionId) {
                $h->where('parent_zone_id', $routeId);
                if ($regionId > 0) {
                    $h->orWhere('parent_zone_id', $regionId);
                }
            });
        });
    }

    private function applyInverterSearchFilter(Builder $query, string $search): void
    {
        $term = '%'.$search.'%';

        $query->where(function (Builder $q) use ($term) {
            $q->where('model', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('serial_number', 'like', $term)
                ->orWhere('qr_code', 'like', $term)
                ->orWhere('inverter_type', 'like', $term)
                ->orWhere('department', 'like', $term)
                ->orWhere('location_detail', 'like', $term)
                ->orWhere('notes', 'like', $term)
                ->orWhereHas('hospital', function (Builder $hq) use ($term) {
                    $hq->where('hospital_name', 'like', $term)
                        ->orWhereHas('parentZone', function (Builder $zq) use ($term) {
                            $zq->where('parent_zone_name', 'like', $term)
                                ->orWhereHas('parentZone', function (Builder $rq) use ($term) {
                                    $rq->where('parent_zone_name', 'like', $term);
                                });
                        });
                });
        });
    }

    /**
     * @return array{type: string, id: int, title: string, subtitle: string, url: string, icon: string, icon_color: string, status_label: string}
     */
    private function inverterSearchResultItem(Inverter $inverter, string $query): array
    {
        $hospital = $inverter->hospital;
        $routeLabel = $hospital?->workRouteDisplayLabel();
        $subtitleParts = array_filter([
            $routeLabel,
            $hospital?->hospital_name,
            $inverter->brand_text.' '.$inverter->model,
            $inverter->serial_number,
        ]);

        return [
            'type' => 'inverter',
            'id' => (int) $inverter->id,
            'title' => SearchHighlight::highlight(($inverter->qr_code ?: '—').' — '.$inverter->brand_text.' '.$inverter->model, $query) ?? '',
            'subtitle' => SearchHighlight::highlight(implode(' · ', $subtitleParts), $query) ?? '',
            'url' => $this->relativeRoute('inverters.show', $inverter),
            'icon' => 'fas fa-bolt',
            'icon_color' => 'text-yellow-600',
            'status_label' => $inverter->status_text,
        ];
    }

    /**
     * @return array{parentZoneRoutes: Collection, hospitals: Collection}
     */
    private function inverterFormLookups(?Inverter $inverter = null): array
    {
        $hospitals = Hospital::active()
            ->select('id', 'hospital_name', 'parent_zone_id')
            ->orderBy('hospital_name')
            ->get()
            ->map(fn (Hospital $h) => [
                'id' => $h->id,
                'hospital_name' => $h->hospital_name,
                'parent_zone_id' => $h->parent_zone_id,
            ]);

        $parentZoneRoutes = $this->parentZoneRoutesForSelect();

        return compact('parentZoneRoutes', 'hospitals');
    }

    private function resolveFormRouteId(Inverter $inverter): ?int
    {
        $fromOld = old('route_parent_zone_id');
        if ($fromOld !== null && $fromOld !== '') {
            return (int) $fromOld;
        }

        $hpz = $inverter->hospital?->parentZone;
        if ($hpz) {
            return $hpz->parent_id !== null ? (int) $hpz->id : null;
        }

        if ($inverter->parent_zone_id) {
            $legacyRoute = ParentZone::query()->active()->find($inverter->parent_zone_id);
            if ($legacyRoute && $legacyRoute->parent_id !== null) {
                return (int) $legacyRoute->id;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, array{id: int, label: string, region_name: string, parent_id: int|null}>
     */
    private function parentZoneRoutesForSelect(): Collection
    {
        return ParentZone::query()
            ->active()
            ->routes()
            ->with(['parentZone:id,parent_zone_name'])
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name')
            ->get()
            ->map(fn (ParentZone $z) => [
                'id' => $z->id,
                'label' => $z->display_label,
                'region_name' => $z->parentZone->parent_zone_name ?? '—',
                'parent_id' => $z->parent_id,
            ]);
    }

    private function validateRouteAndHospital(?int $routeId, ?int $hospitalId): void
    {
        if ($hospitalId && ! $routeId) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงานก่อนเลือกโรงพยาบาล',
            ]);
        }

        if ($routeId) {
            $this->assertRouteIsWorkLine($routeId);
        }

        if ($routeId && $hospitalId) {
            $this->assertHospitalMatchesRoute($routeId, $hospitalId);
        }
    }

    private function assertRouteIsWorkLine(int $routeParentZoneId): void
    {
        $zone = ParentZone::query()->active()->find($routeParentZoneId);
        if (! $zone || $zone->parent_id === null) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค)',
            ]);
        }
    }

    private function assertHospitalMatchesRoute(int $routeParentZoneId, int $hospitalId): void
    {
        $route = ParentZone::query()->active()->find($routeParentZoneId);
        if (! $route) {
            return;
        }

        $regionId = (int) $route->parent_id;
        $hospital = Hospital::query()->active()->find($hospitalId);
        if (! $hospital) {
            throw ValidationException::withMessages([
                'hospital_id' => 'โรงพยาบาลที่เลือกไม่พร้อมใช้งาน',
            ]);
        }

        $hid = (int) $hospital->parent_zone_id;
        $ok = $hid === (int) $route->id || ($regionId > 0 && $hid === $regionId);
        if (! $ok) {
            throw ValidationException::withMessages([
                'hospital_id' => 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานนี้',
            ]);
        }
    }

    private function redirectAfterInverterSave(
        Request $request,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse {
        return $this->redirectAfterFormSave(
            $request,
            ['inverters.index', 'inverters.create', 'inverters.edit', 'inverters.show'],
            route('inverters.index', [], false),
            $message,
            $flashKey
        );
    }
}
