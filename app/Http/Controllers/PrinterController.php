<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\ManagesEquipmentWorkRoutes;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Printer;
use App\Services\Mobile\EquipmentOperationalStatusService;
use App\Services\PrinterQrCodeGenerator;
use App\Services\PrinterQrPdfExporter;
use App\Support\ParentZoneRouteLookup;
use App\Support\SearchHighlight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrinterController extends Controller
{
    use HandlesEquipmentPhoto;
    use ManagesEquipmentWorkRoutes;
    use RedirectsToListIndex;

    public function __construct(
        protected PrinterQrCodeGenerator $printerQrCodeGenerator,
        protected PrinterQrPdfExporter $printerQrPdfExporter,
    ) {}

    public function index(Request $request)
    {
        $query = Printer::query();

        if ($request->filled('search')) {
            $this->applyPrinterSearchFilter($query, (string) $request->search);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('route_id')) {
            $this->applyPrinterRouteFilter($query, (int) $request->route_id);
        }

        $statsRow = Printer::query()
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

        $parentZoneRoutes = $this->parentZoneRoutesForSelect();

        $listTotal = $this->printerIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->with($this->printerListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->forPage($currentPage, $perPage)
                ->get();
            ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones($items);
            $printers = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $printers = $query->with($this->printerListRelations())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
            ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones($printers->getCollection());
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

        return view('printers.index', compact('printers', 'stats', 'parentZoneRoutes', 'hospitalsForPrint'));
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
                ->to($this->relativeRoute('printers.index'))
                ->with('error', 'ไม่พบสายงานที่เลือก');
        }

        $printers = $this->printerQrPdfExporter->printersForPrint($routeId, $hospitalId);

        if ($printers->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('printers.index'))
                ->with('error', 'ไม่พบปริ๊นเตอร์ที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        if ($printers->count() > 500) {
            return redirect()
                ->to($this->relativeRoute('printers.index'))
                ->with('error', 'จำนวนปริ๊นเตอร์เกิน 500 รายการ — กรุณาเลือกโรงพยาบาลเพื่อจำกัดขอบเขต');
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
            return $this->printerQrPdfExporter->downloadPdf($printers, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('printers.index'))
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

        $printers = Printer::query()
            ->tap(fn (Builder $q) => $this->applyPrinterSearchFilter($q, $query))
            ->with($this->printerListRelations())
            ->orderBy('qr_code')
            ->limit($limit)
            ->get();

        $data = $printers->map(fn (Printer $printer) => $this->printerSearchResultItem($printer, $query))->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'query' => $query,
            'total' => $data->count(),
        ]);
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int}  $stats
     */
    private function printerIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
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
    private function printerListRelations(): array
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
        ];
    }

    private function applyPrinterRouteFilter(Builder $query, int $routeId): void
    {
        $this->applyEquipmentRouteFilter($query, $routeId);
    }

    private function applyPrinterSearchFilter(Builder $query, string $search): void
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
    private function printerSearchResultItem(Printer $printer, string $query): array
    {
        $hospital = $printer->hospital;
        $routeLabel = $hospital?->workRouteDisplayLabel();
        $subtitleParts = array_filter([
            $routeLabel,
            $hospital?->hospital_name,
            $printer->brand_text.' '.$printer->model,
            $printer->serial_number,
        ]);

        return [
            'type' => 'printer',
            'id' => (int) $printer->id,
            'title' => SearchHighlight::highlight(($printer->qr_code ?: '—').' — '.$printer->brand_text.' '.$printer->model, $query) ?? '',
            'subtitle' => SearchHighlight::highlight(implode(' · ', $subtitleParts), $query) ?? '',
            'url' => $this->relativeRoute('printers.show', $printer),
            'icon' => 'fas fa-print',
            'icon_color' => 'text-purple-500',
            'status_label' => $printer->status_text,
        ];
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
                'route_id' => 'กรุณาเลือกสายงานก่อนเลือกโรงพยาบาล',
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
                'route_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค)',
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

    public function create()
    {
        $suggestedQrCode = $this->printerQrCodeGenerator->generateNext();
        $routeZones = $this->assignableRouteZones();

        return view('printers.create', compact('suggestedQrCode', 'routeZones'));
    }

    public function generateQrCode(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'qr_code' => $this->printerQrCodeGenerator->generateNext(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number',
            'printer_type' => 'required|string|max:255',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->routeZoneValidationRules() + $this->equipmentPhotoValidationRules());

        $routeZoneIds = $this->validatedRouteZoneIds($request);

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_zone_ids']);
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'printer-photos');
            $data['qr_code'] = $this->printerQrCodeGenerator->generateNext();
            $printer = Printer::create($data);
            $printer->parentZones()->sync($routeZoneIds);

            DB::commit();

            return redirect()->to(route('printers.index', [], false))
                ->with('success', 'เพิ่มปริ๊นเตอร์เรียบร้อยแล้ว (QR '.$printer->qr_code.')');

        } catch (\Exception $e) {
            DB::rollback();

            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: '.$e->getMessage());
        }
    }

    public function show(Printer $printer)
    {
        $printer->load(['parentZones.parentZone', 'hospital.parentZone.parentZone']);

        $operationalStatus = app(EquipmentOperationalStatusService::class)
            ->forEquipmentTable('tb_printers', (int) $printer->id, $printer->qr_code);

        return view('printers.show', compact('printer', 'operationalStatus'));
    }

    public function edit(Printer $printer)
    {
        $printer->loadMissing('parentZones');
        $routeZones = $this->assignableRouteZones();
        $suggestedQrCode = filled($printer->qr_code)
            ? null
            : $this->printerQrCodeGenerator->generateNext();

        return view('printers.edit', compact('printer', 'suggestedQrCode', 'routeZones'));
    }

    public function update(Request $request, Printer $printer)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number,'.$printer->id,
            'printer_type' => 'required|string|max:255',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->routeZoneValidationRules() + $this->equipmentPhotoValidationRules());

        $routeZoneIds = $this->validatedRouteZoneIds($request);

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo', 'qr_code', 'generate_qr', 'route_zone_ids']);
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $printer->photo_path, 'printer-photos');
            if (empty($printer->qr_code)) {
                $data['qr_code'] = $this->printerQrCodeGenerator->generateNext();
            }
            $printer->update($data);
            $printer->parentZones()->sync($routeZoneIds);

            DB::commit();

            return redirect()->to(route('printers.index', [], false))
                ->with('success', 'อัปเดตข้อมูลปริ๊นเตอร์เรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollback();

            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage());
        }
    }

    public function destroy(Printer $printer)
    {
        DB::beginTransaction();
        try {
            $this->deleteEquipmentPhotoFile($printer->photo_path);
            $printer->delete();
            DB::commit();

            return redirect()->to(route('printers.index', [], false))
                ->with('success', 'ลบปริ๊นเตอร์เรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollback();

            return back()->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: '.$e->getMessage());
        }
    }

    public function generateQR(Printer $printer)
    {
        if (! $printer->qr_code) {
            $printer->update([
                'qr_code' => $this->printerQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $printer->qr_code,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว',
        ]);
    }

    public function printQR(Printer $printer)
    {
        if (! $printer->qr_code) {
            $printer->update([
                'qr_code' => $this->printerQrCodeGenerator->generateNext(),
            ]);
        }

        return response()->json([
            'success' => true,
            'qr_code' => $printer->qr_code,
            'model' => $printer->model,
            'brand' => $printer->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code',
        ]);
    }
}
