<?php

namespace App\Http\Controllers;

use App\Support\SchemaCache;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\ManagesEquipmentWorkRoutes;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Services\Mobile\EquipmentOperationalStatusService;
use App\Services\TankCodeGenerator;
use App\Services\TankOptionSyncService;
use App\Services\TankQrPdfExporter;
use App\Support\ParentZoneRouteLookup;
use App\Support\SearchHighlight;
use App\Support\TankQr;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TankController extends Controller
{
    use HandlesEquipmentPhoto;
    use ManagesEquipmentWorkRoutes;
    use RedirectsToListIndex;

    public function __construct(
        protected TankCodeGenerator $tankCodeGenerator,
        protected TankQrPdfExporter $tankQrPdfExporter,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TankQrcode::query();

        if ($request->filled('search')) {
            $this->applyTankSearchFilter($query, (string) $request->search);
        }

        if ($request->filled('status')) {
            switch ($request->status) {
                case 'active':
                    $query->where('inactive', 0);
                    break;
                case 'inactive':
                    $query->where('inactive', 1);
                    break;
                case 'maintenance':
                    $query->where('inactive', 2);
                    break;
                case 'damaged':
                    $query->where('inactive', 3);
                    break;
            }
        }

        if ($request->filled('route_id')) {
            $this->applyTankRouteFilter($query, (int) $request->route_id);
        }

        $statsRow = TankQrcode::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN inactive = 2 THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN inactive = 3 THEN 1 ELSE 0 END) as damaged
            ')
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
            'maintenance' => (int) ($statsRow->maintenance ?? 0),
            'damaged' => (int) ($statsRow->damaged ?? 0),
        ];

        $perPage = 20;
        $currentPage = max(1, (int) $request->input('page', 1));

        $parentZoneRoutes = $this->parentZoneRoutesForSelect();

        $listTotal = $this->tankIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->with($this->tankListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->forPage($currentPage, $perPage)
                ->get();
            ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones($items);
            $tanks = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $tanks = $query->with($this->tankListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
            ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones($tanks->getCollection());
        }
        $hospitalsForPrint = Hospital::active()
            ->select('id', 'hospital_name', 'parent_zone_id')
            ->orderBy('hospital_name')
            ->get()
            ->map(fn (Hospital $h) => [
                'id' => $h->id,
                'hospital_name' => $h->hospital_name,
                'parent_zone_id' => $h->parent_zone_id,
            ]);

        return view('tanks.index', compact('tanks', 'stats', 'parentZoneRoutes', 'hospitalsForPrint'));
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
                ->to($this->relativeRoute('tanks.index'))
                ->with('error', 'ไม่พบสายงานที่เลือก');
        }

        $tanks = $this->tankQrPdfExporter->tanksForPrint($routeId, $hospitalId);

        if ($tanks->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('tanks.index'))
                ->with('error', 'ไม่พบถังขยะที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($tanks->count() > 500) {
            return redirect()
                ->to($this->relativeRoute('tanks.index'))
                ->with('error', 'จำนวนถังเกิน 500 รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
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
            return $this->tankQrPdfExporter->downloadPdf($tanks, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('tanks.index'))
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

        $tanks = TankQrcode::query()
            ->tap(fn (Builder $q) => $this->applyTankSearchFilter($q, $query))
            ->with($this->tankListRelations())
            ->orderBy('tank_code')
            ->limit($limit)
            ->get();

        $data = $tanks->map(fn (TankQrcode $tank) => $this->tankSearchResultItem($tank, $query))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'query' => $query,
            'total' => $data->count(),
        ]);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function tankListRelations(): array
    {
        return [
            'parentZones' => function ($q) {
                $q->select('tb_parent_zone.id', 'tb_parent_zone.parent_zone_name', 'tb_parent_zone.parent_zone_code', 'tb_parent_zone.parent_id')
                    ->orderBy('tb_parent_zone.parent_zone_name');
            },
            'parentZones.parentZone:id,parent_zone_name',
            'hospital:id,hospital_name,parent_zone_id',
            'hospital.parentZone:id,parent_id,parent_zone_name,parent_zone_code',
            'hospital.parentZone.parentZone:id,parent_zone_name',
            'materialOption:id,name',
            'colorOption:id,name',
        ];
    }

    private function applyTankRouteFilter(Builder $query, int $routeId): void
    {
        $this->applyEquipmentRouteFilter($query, $routeId);
    }

    private function applyTankSearchFilter(Builder $query, string $search): void
    {
        $term = '%'.$search.'%';

        $query->where(function (Builder $q) use ($term) {
            $q->where('tank_code', 'like', $term)
                ->orWhere('tank_name', 'like', $term)
                ->orWhere('qrcode', 'like', $term)
                ->orWhereHas('materialOption', function (Builder $mq) use ($term) {
                    $mq->where('name', 'like', $term);
                })
                ->orWhereHas('colorOption', function (Builder $cq) use ($term) {
                    $cq->where('name', 'like', $term);
                })
                ->orWhere('note', 'like', $term)
                ->orWhere('location_note', 'like', $term)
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
    private function tankSearchResultItem(TankQrcode $tank, string $query): array
    {
        $hospital = $tank->hospital;
        $routeLabel = $hospital?->workRouteDisplayLabel();
        $material = $tank->resolvedMaterial();
        $color = $tank->resolvedColor();
        $materialColor = ($material && $color)
            ? $material.' · '.$color
            : ($material ?: $color);
        $subtitleParts = array_filter([
            $routeLabel,
            $hospital?->hospital_name,
            $materialColor,
            $tank->location_note,
        ]);

        return [
            'type' => 'tank',
            'id' => (int) $tank->id,
            'title' => SearchHighlight::highlight($tank->tank_code.' — '.$tank->tank_name, $query) ?? '',
            'subtitle' => SearchHighlight::highlight(implode(' · ', $subtitleParts), $query) ?? '',
            'url' => $this->relativeRoute('tanks.show', $tank),
            'icon' => 'fas fa-trash-alt',
            'icon_color' => 'text-blue-500',
            'status_label' => $this->tankStatusLabel((int) $tank->inactive),
        ];
    }

    private function tankStatusLabel(int $inactive): string
    {
        return match ($inactive) {
            1 => 'หยุดใช้งาน',
            2 => 'ซ่อมบำรุง',
            3 => 'เสียหาย',
            default => 'ใช้งาน',
        };
    }

    /**
     * @param  array{total: int, active: int, inactive: int, maintenance: int, damaged: int}  $stats
     */
    private function tankIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('route_id')) {
            return null;
        }

        if ($request->filled('status')) {
            return match ($request->status) {
                'active' => $stats['active'],
                'inactive' => $stats['inactive'],
                'maintenance' => $stats['maintenance'],
                'damaged' => $stats['damaged'],
                default => $stats['total'],
            };
        }

        return $stats['total'];
    }

    public function create()
    {
        $lookups = $this->tankFormLookups(null);

        return view('tanks.create', $lookups);
    }

    public function generateTankCode(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'tank_code' => $this->tankCodeGenerator->generateNext(),
        ]);
    }

    public function ajaxStoreMaterial(Request $request): JsonResponse
    {
        return $this->ajaxStoreTankOption($request, TankOption::TYPE_MATERIAL, 'วัสดุ');
    }

    public function ajaxStoreColor(Request $request): JsonResponse
    {
        return $this->ajaxStoreTankOption($request, TankOption::TYPE_COLOR, 'สีถัง');
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'tank_code' => [
                'required',
                'string',
                'min:5',
                'max:50',
                Rule::unique('tb_tank_qrcde', 'tank_code'),
            ],
            'tank_name' => 'nullable|string|max:255',
            'capacity' => 'required|numeric|min:0',
            'tank_weight' => 'required|numeric|min:0|max:999999',
            'material' => 'nullable|string|max:100',
            'color' => $this->colorValidationRules(),
            'note' => 'nullable|string|max:255',
            'location_note' => 'nullable|string|max:500',
            'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
        ], $this->routeZoneValidationRules(), $this->equipmentPhotoValidationRules()), $this->tankFieldMessages());

        $photoPath = $this->storeNewEquipmentPhoto($request, 'tank-photos');

        $optionIds = app(TankOptionSyncService::class)->optionIdsFromNames(
            $validated['material'] ?? null,
            $validated['color'] ?? null,
        );

        $routeZoneIds = $this->validatedRouteZoneIds($request);

        $tankCode = trim($validated['tank_code']);

        $tank = TankQrcode::create(array_merge([
            'tank_code' => $tankCode,
            'tank_name' => filled($validated['tank_name'] ?? null) ? $validated['tank_name'] : '',
            'qrcode' => TankQr::fromTankCode($tankCode),
            'capacity' => $validated['capacity'],
            'tank_weight' => $validated['tank_weight'],
            'note' => $validated['note'] ?? null,
            'location_note' => $validated['location_note'] ?? null,
            'latitude' => null,
            'longitude' => null,
            'photo_path' => $photoPath,
            'hospital_id' => $validated['hospital_id'] ?? null,
            'inactive' => $request->input('inactive', 0),
            'update_by' => auth()->id() ?? 1,
        ], $optionIds));

        $tank->parentZones()->sync($routeZoneIds);

        return redirect()
            ->to($this->relativeRoute('tanks.index'))
            ->with('success', 'เพิ่มถังขยะเรียบร้อยแล้ว (รหัส '.$tankCode.')');
    }

    public function show(TankQrcode $tank)
    {
        $tank->load([
            'parentZones.parentZone',
            'hospital:id,hospital_name,hospital_code,inactive,parent_zone_id',
            'hospital.parentZone.parentZone',
            'updater:id,full_name,uname',
        ]);

        $operationalStatus = app(EquipmentOperationalStatusService::class)
            ->forTank((int) $tank->id, $tank->qrcode, $tank);

        return view('tanks.show', compact('tank', 'operationalStatus'));
    }

    public function edit(TankQrcode $tank)
    {
        $tank->loadMissing(['hospital.parentZone', 'parentZones']);
        $lookups = $this->tankFormLookups($tank);

        return view('tanks.edit', array_merge($lookups, compact('tank')));
    }

    public function update(Request $request, TankQrcode $tank)
    {
        $validated = $request->validate(array_merge([
            'tank_name' => 'nullable|string|max:255',
            'capacity' => 'required|numeric|min:0',
            'tank_weight' => 'required|numeric|min:0|max:999999',
            'material' => 'nullable|string|max:100',
            'color' => $this->colorValidationRules($tank->color),
            'note' => 'nullable|string|max:255',
            'location_note' => 'nullable|string|max:500',
            'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
        ], $this->routeZoneValidationRules(), $this->equipmentPhotoValidationRules()), $this->tankFieldMessages());

        $photoPath = $this->resolveEquipmentPhotoPath($request, $tank->photo_path, 'tank-photos');

        $optionIds = app(TankOptionSyncService::class)->optionIdsFromNames(
            $validated['material'] ?? null,
            $validated['color'] ?? null,
        );

        $routeZoneIds = $this->validatedRouteZoneIds($request);

        $tank->update(array_merge([
            'tank_name' => filled($validated['tank_name'] ?? null) ? $validated['tank_name'] : '',
            'qrcode' => TankQr::fromTankCode($tank->tank_code),
            'capacity' => $validated['capacity'],
            'tank_weight' => $validated['tank_weight'],
            'note' => $validated['note'] ?? null,
            'location_note' => $validated['location_note'] ?? null,
            'photo_path' => $photoPath,
            'hospital_id' => $validated['hospital_id'] ?? null,
            'inactive' => $request->input('inactive', 0),
            'update_by' => auth()->id() ?? 1,
        ], $optionIds));

        $tank->parentZones()->sync($routeZoneIds);

        return redirect()
            ->to($this->relativeRoute('tanks.edit', $tank))
            ->with('success', 'อัปเดตถังขยะเรียบร้อยแล้ว');
    }

    public function destroy(Request $request, TankQrcode $tank)
    {
        $this->deleteEquipmentPhotoFile($tank->photo_path);
        $tank->delete();

        return $this->redirectAfterTankSave($request, 'ลบถังขยะเรียบร้อยแล้ว');
    }

    private function redirectAfterTankSave(
        Request $request,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse {
        return $this->redirectAfterFormSave(
            $request,
            ['tanks.index', 'tanks.create', 'tanks.edit', 'tanks.show'],
            $this->relativeRoute('tanks.index'),
            $message,
            $flashKey
        );
    }

    private function ajaxStoreTankOption(Request $request, string $type, string $label): JsonResponse
    {
        if (! SchemaCache::hasTable('tb_tank_option')) {
            return response()->json([
                'message' => 'ยังไม่ได้ติดตั้งตารางตัวเลือกถัง — รัน php artisan migrate',
            ], 503);
        }

        try {
            $validated = $request->validate([
                'name' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('tb_tank_option', 'name')->where('option_type', $type),
                ],
            ], [
                'name.required' => 'กรุณาระบุชื่อ'.$label,
                'name.unique' => 'ชื่อ'.$label.'นี้มีในระบบแล้ว',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?: 'กรุณาตรวจสอบข้อมูล',
                'errors' => $e->errors(),
            ], 422);
        }

        $option = TankOption::create([
            'option_type' => $type,
            'name' => trim($validated['name']),
            'inactive' => 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'เพิ่ม'.$label.'เรียบร้อยแล้ว',
            'option' => [
                'id' => $option->id,
                'name' => $option->name,
            ],
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function colorValidationRules(?string $currentColor = null): array
    {
        $rules = ['required', 'string', 'max:50'];
        $names = $this->allowedTankOptionNames(TankOption::TYPE_COLOR, $currentColor);
        if ($names->isNotEmpty()) {
            $rules[] = Rule::in($names->all());
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function tankFieldMessages(): array
    {
        return [
            'tank_code.required' => 'กรุณากรอกรหัสถัง',
            'tank_code.min' => 'รหัสถังต้องมีอย่างน้อย 5 ตัวอักษร',
            'tank_code.max' => 'รหัสถังยาวเกินไป (สูงสุด 50 ตัวอักษร)',
            'tank_code.unique' => 'รหัสถังนี้มีในระบบแล้ว',
            'tank_weight.required' => 'กรุณากรอกน้ำหนักถังเปล่า',
            'color.required' => 'กรุณาเลือกสีถัง',
            'color.in' => 'กรุณาเลือกสีถังจากรายการ',
        ];
    }

    /**
     * @return Collection<int, string>
     */
    private function allowedTankOptionNames(string $type, ?string $includeCurrent = null): Collection
    {
        $names = $this->tankOptionsForForm($type, $includeCurrent);

        return $names->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function tankOptionsForForm(string $type, ?string $currentValue = null): Collection
    {
        if (SchemaCache::hasTable('tb_tank_option')) {
            $names = TankOption::query()
                ->active()
                ->ofType($type)
                ->orderBy('name')
                ->pluck('name');
        } else {
            $names = collect();
        }

        if ($names->isEmpty()) {
            $names = $type === TankOption::TYPE_MATERIAL
                ? collect(['พลาสติก', 'โลหะ', 'สแตนเลส'])
                : collect(['แดง', 'เหลือง', 'เขียว', 'น้ำเงิน', 'ส้ม', 'ดำ', 'ขาว']);
        }

        $currentValue = trim((string) $currentValue);
        if ($currentValue !== '' && ! $names->contains($currentValue)) {
            $names->push($currentValue);
        }

        return $names->sort()->values();
    }

    /**
     * @return array{parentZoneRoutes: \Illuminate\Support\Collection, hospitals: \Illuminate\Support\Collection, tankMaterials: Collection, tankColors: Collection}
     */
    private function tankFormLookups(?TankQrcode $tank = null): array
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

        $tankMaterials = $this->tankOptionsForForm(
            TankOption::TYPE_MATERIAL,
            old('material', $tank?->material)
        );
        $tankColors = $this->tankOptionsForForm(
            TankOption::TYPE_COLOR,
            old('color', $tank?->color)
        );

        $routeZones = $this->assignableRouteZones();

        return compact('parentZoneRoutes', 'hospitals', 'tankMaterials', 'tankColors', 'routeZones');
    }

    /**
     * @return Collection<int, array{id: int, label: string, region_name: string, parent_id: int|null}>
     */
    private function parentZoneRoutesForSelect(): Collection
    {
        return ParentZoneRouteLookup::routesForEquipmentIndexSelect();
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
        if (! $zone || ! $zone->isRoute()) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค)',
            ]);
        }
    }

    private function assertHospitalMatchesRoute(int $routeParentZoneId, int $hospitalId): void
    {
        $route = ParentZone::query()->active()->with('hospitalTypes')->find($routeParentZoneId);
        if (! $route) {
            return;
        }
        $hospital = Hospital::query()->active()->find($hospitalId);
        if (! $hospital) {
            throw ValidationException::withMessages([
                'hospital_id' => 'โรงพยาบาลที่เลือกไม่พร้อมใช้งาน',
            ]);
        }

        if (! $route->matchesHospital($hospital)) {
            throw ValidationException::withMessages([
                'hospital_id' => $route->isAllRegionsRoute()
                    ? 'โรงพยาบาลที่เลือกไม่อยู่ในประเภทที่สายงานนี้รองรับ'
                    : 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานนี้',
            ]);
        }
    }

    public function generateQR(TankQrcode $tank)
    {
        return response()->json(['success' => true, 'message' => 'QR Code generated successfully']);
    }

    public function printQR(TankQrcode $tank)
    {
        return response()->json(['success' => true, 'message' => 'QR Code printed successfully']);
    }
}
