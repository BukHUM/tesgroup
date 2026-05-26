<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Scale;
use App\Services\ScaleQrCodeGenerator;
use App\Services\ScaleQrPdfExporter;
use App\Support\SearchHighlight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScaleController extends Controller
{
    use HandlesEquipmentPhoto;
    use RedirectsToListIndex;

    public function __construct(
        protected ScaleQrCodeGenerator $scaleQrCodeGenerator,
        protected ScaleQrPdfExporter $scaleQrPdfExporter,
    ) {}

    public function index(Request $request)
    {
        $query = Scale::query();

        if ($request->filled('search')) {
            $this->applyScaleSearchFilter($query, (string) $request->search);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('route_id')) {
            $this->applyScaleRouteFilter($query, (int) $request->route_id);
        }

        $statsRow = Scale::query()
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

        $listTotal = $this->scaleIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->with($this->scaleListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->forPage($currentPage, $perPage)
                ->get();
            $scales = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $scales = $query->with($this->scaleListRelations())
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

        return view('scales.index', compact('scales', 'stats', 'parentZoneRoutes', 'hospitalsForPrint'));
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
                ->to($this->relativeRoute('scales.index'))
                ->with('error', 'ไม่พบสายงานที่เลือก');
        }

        $scales = $this->scaleQrPdfExporter->scalesForPrint($routeId, $hospitalId);

        if ($scales->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('scales.index'))
                ->with('error', 'ไม่พบเครื่องชั่งที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($scales->count() > 500) {
            return redirect()
                ->to($this->relativeRoute('scales.index'))
                ->with('error', 'จำนวนเครื่องชั่งเกิน 500 รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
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
            return $this->scaleQrPdfExporter->downloadPdf($scales, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('scales.index'))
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

        $scales = Scale::query()
            ->tap(fn (Builder $q) => $this->applyScaleSearchFilter($q, $query))
            ->with($this->scaleListRelations())
            ->orderBy('qr_code')
            ->limit($limit)
            ->get();

        $data = $scales->map(fn (Scale $scale) => $this->scaleSearchResultItem($scale, $query))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'query' => $query,
            'total' => $data->count(),
        ]);
    }

    public function create()
    {
        $lookups = $this->scaleFormLookups(null);
        $suggestedQrCode = $this->scaleQrCodeGenerator->generateNext();

        return view('scales.create', array_merge($lookups, [
            'suggestedQrCode' => $suggestedQrCode,
        ]));
    }

    public function generateQrCode(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'qr_code' => $this->scaleQrCodeGenerator->generateNext(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_scales,serial_number',
            'scale_type' => 'required|string|max:255',
            'max_capacity' => 'required|numeric|min:0.1',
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
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_parent_zone_id']);
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'scale-photos');
            $data['qr_code'] = $this->scaleQrCodeGenerator->generateNext();
            $scale = Scale::create($data);

            DB::commit();

            return $this->redirectAfterScaleSave($request, 'เพิ่มเครื่องชั่งน้ำหนักเรียบร้อยแล้ว (QR '.$scale->qr_code.')');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('scales.create', [], false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: '.$e->getMessage());
        }
    }

    public function show(Scale $scale)
    {
        $scale->load('hospital');

        return view('scales.show', compact('scale'));
    }

    public function edit(Scale $scale)
    {
        $scale->loadMissing('hospital.parentZone');
        $lookups = $this->scaleFormLookups($scale);
        $formRouteId = $this->resolveFormRouteId($scale);
        $suggestedQrCode = filled($scale->qr_code)
            ? null
            : $this->scaleQrCodeGenerator->generateNext();

        return view('scales.edit', array_merge($lookups, compact('scale', 'formRouteId', 'suggestedQrCode')));
    }

    public function update(Request $request, Scale $scale)
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_scales,serial_number,'.$scale->id,
            'scale_type' => 'required|string|max:255',
            'max_capacity' => 'required|numeric|min:0.1',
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
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_parent_zone_id']);
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $scale->photo_path, 'scale-photos');
            if (empty($scale->qr_code)) {
                $data['qr_code'] = $this->scaleQrCodeGenerator->generateNext();
            }
            $scale->update($data);

            DB::commit();

            return $this->redirectAfterScaleSave($request, 'อัปเดตข้อมูลเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('scales.edit', $scale, false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage());
        }
    }

    public function destroy(Request $request, Scale $scale)
    {
        DB::beginTransaction();
        try {
            $this->deleteEquipmentPhotoFile($scale->photo_path);
            $scale->delete();
            DB::commit();

            return $this->redirectAfterScaleSave($request, 'ลบเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('scales.show', $scale, false))
                ->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: '.$e->getMessage());
        }
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int}  $stats
     */
    private function scaleIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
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
    private function scaleListRelations(): array
    {
        return [
            'hospital:id,hospital_name,parent_zone_id',
            'hospital.parentZone:id,parent_id,parent_zone_name,parent_zone_code',
            'hospital.parentZone.parentZone:id,parent_zone_name',
        ];
    }

    private function applyScaleRouteFilter(Builder $query, int $routeId): void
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

    private function applyScaleSearchFilter(Builder $query, string $search): void
    {
        $term = '%'.$search.'%';

        $query->where(function (Builder $q) use ($term) {
            $q->where('model', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('serial_number', 'like', $term)
                ->orWhere('qr_code', 'like', $term)
                ->orWhere('department', 'like', $term)
                ->orWhere('location_detail', 'like', $term)
                ->orWhere('notes', 'like', $term)
                ->orWhere('accuracy', 'like', $term)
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
    private function scaleSearchResultItem(Scale $scale, string $query): array
    {
        $hospital = $scale->hospital;
        $routeLabel = $hospital?->workRouteDisplayLabel();
        $subtitleParts = array_filter([
            $routeLabel,
            $hospital?->hospital_name,
            $scale->brand_text.' '.$scale->model,
            $scale->serial_number,
        ]);

        return [
            'type' => 'scale',
            'id' => (int) $scale->id,
            'title' => SearchHighlight::highlight(($scale->qr_code ?: '—').' — '.$scale->brand_text.' '.$scale->model, $query) ?? '',
            'subtitle' => SearchHighlight::highlight(implode(' · ', $subtitleParts), $query) ?? '',
            'url' => $this->relativeRoute('scales.show', $scale),
            'icon' => 'fas fa-weight',
            'icon_color' => 'text-red-500',
            'status_label' => $scale->status_text,
        ];
    }

    /**
     * @return array{parentZoneRoutes: Collection, hospitals: Collection}
     */
    private function scaleFormLookups(?Scale $scale = null): array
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

    private function resolveFormRouteId(Scale $scale): ?int
    {
        $fromOld = old('route_parent_zone_id');
        if ($fromOld !== null && $fromOld !== '') {
            return (int) $fromOld;
        }

        $hpz = $scale->hospital?->parentZone;
        if (! $hpz) {
            return null;
        }

        return $hpz->parent_id !== null ? (int) $hpz->id : null;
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

    private function redirectAfterScaleSave(
        Request $request,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse {
        return $this->redirectAfterFormSave(
            $request,
            ['scales.index', 'scales.create', 'scales.edit', 'scales.show'],
            route('scales.index', [], false),
            $message,
            $flashKey
        );
    }

    public function generateQR(Scale $scale)
    {
        if (! $scale->qr_code) {
            $scale->update([
                'qr_code' => $this->scaleQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $scale->qr_code,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว',
        ]);
    }

    public function printQR(Scale $scale)
    {
        if (! $scale->qr_code) {
            $scale->update([
                'qr_code' => $this->scaleQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $scale->qr_code,
            'model' => $scale->model,
            'brand' => $scale->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code',
        ]);
    }
}
