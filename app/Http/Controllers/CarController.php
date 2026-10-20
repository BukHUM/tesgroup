<?php

namespace App\Http\Controllers;

use App\Enums\VehicleKind;
use App\Exports\CarsExcelExport;
use App\Http\Controllers\Concerns\RecordsAuditLog;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Imports\CarsExcelImport;
use App\Models\Car;
use App\Models\Factory;
use App\Models\ParentZone;
use App\Services\CarQrPdfExporter;
use App\Services\CarWorkRouteTransferService;
use App\Services\Vehicle\VehicleCurrentUsageService;
use App\Support\ParentZoneRouteLookup;
use App\Support\SchemaCache;
use App\Support\TransactionTables;
use App\Support\VehicleMobileScanDisplay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarController extends Controller
{
    use RecordsAuditLog;
    use RedirectsToListIndex;

    public function __construct(
        protected CarQrPdfExporter $carQrPdfExporter,
        protected CarWorkRouteTransferService $workRouteTransferService,
    ) {}

    /**
     * ส่งออกรายการรถเป็น Excel (.xlsx) ตามตัวกรองปัจจุบัน (รวมคอลัมน์สายงาน)
     */
    public function export(Request $request): StreamedResponse
    {
        $cars = (new CarsExcelExport)->buildFilteredQuery($request)->get();
        $filename = 'รถเก็บขน_'.now()->format('Y-m-d_His').'.xlsx';

        return (new CarsExcelExport)->download($cars, $filename);
    }

    public function importPreview(Request $request): JsonResponse
    {
        $payload = $this->parseCarsExcelUpload($request);
        $plan = $this->workRouteTransferService->buildImportPlan($payload, onlyChanged: true);
        $routeLabels = $this->workRouteLabelsById();

        $preview = collect($plan['planned'])
            ->take(25)
            ->map(function (array $item) use ($routeLabels) {
                $from = collect($item['from_routes'] ?? [])
                    ->map(fn ($id) => $routeLabels[(int) $id] ?? (string) $id)
                    ->values()
                    ->all();
                $to = collect($item['to_routes'] ?? [])
                    ->map(fn ($id) => $routeLabels[(int) $id] ?? (string) $id)
                    ->values()
                    ->all();

                return [
                    'car_no' => $item['car_no'] ?? '',
                    'from_routes' => $from,
                    'to_routes' => $to,
                    'missing_route_codes' => $item['missing_route_codes'] ?? [],
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'update_count' => count($plan['planned']),
            'skipped_same' => $plan['skipped_same'],
            'not_found' => $plan['not_found'],
            'skipped_no_routes' => $plan['skipped_no_routes'],
            'unresolved_routes' => $plan['unresolved_routes'],
            'preview' => $preview,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $payload = $this->parseCarsExcelUpload($request);
        $plan = $this->workRouteTransferService->buildImportPlan($payload, onlyChanged: true);

        if ($plan['planned'] === []) {
            $skipped = (int) $plan['skipped_same'];
            $notFound = (int) $plan['not_found'];

            $message = "ไม่มีรายการที่ต้องอัปเดต (ตรงกับระบบแล้ว {$skipped} รายการ";
            if ($notFound > 0) {
                $message .= ", ไม่พบรถ {$notFound} รายการ";
            }
            $message .= ')';

            return redirect()->route('vehicles.index')->with('success', $message);
        }

        $stats = $this->workRouteTransferService->applyImportPlan($plan['planned']);
        $skipped = (int) $plan['skipped_same'];
        $notFound = (int) $plan['not_found'];
        $unresolved = (int) $plan['unresolved_routes'];

        $message = "นำเข้าสายงานรถแล้ว {$stats['cars']} คัน ({$stats['links']} สาย)";
        if ($skipped > 0) {
            $message .= " · ข้ามที่ตรงแล้ว {$skipped} รายการ";
        }
        if ($notFound > 0) {
            $message .= " · ไม่พบรถ {$notFound} รายการ";
        }
        if ($unresolved > 0) {
            $message .= " · สายไม่ตรงในระบบ {$unresolved} รายการ";
        }

        return redirect()->route('vehicles.index')->with('success', $message);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Car::class);

        // Use cached query builder for better performance
        $query = Car::query()->excludingSentinel();

        // Search functionality with optimized indexes
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('car_no', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhere('qrcode', 'like', "%{$search}%");
            });
        }

        // Vehicle kind filter (ประเภทรถ)
        if ($request->filled('vehicle_kind') && in_array((string) $request->vehicle_kind, VehicleKind::values(), true)) {
            $query->where('vehicle_kind', (string) $request->vehicle_kind);
        }

        // Status filter using scopes
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            } elseif ($request->status === 'maintenance') {
                $query->maintenance();
            }
        }

        // Filter by factory (last checkout location) - Optimized
        if ($request->filled('factory')) {
            $tx = TransactionTables::allTransactions();
            $query->whereExists(function ($subQuery) use ($request, $tx) {
                $subQuery->select(DB::raw(1))
                    ->from($tx.' as tr')
                    ->whereColumn('tr.car_id', 'tb_car.id')
                    ->where('tr.factory_id', $request->factory)
                    ->whereNotNull('tr.time_out')
                    ->orderBy('tr.time_out', 'desc')
                    ->limit(1);
            });
        }

        $query->select(
            'id',
            'car_no',
            'vehicle_kind',
            'brand',
            'model',
            'note',
            'qrcode',
            'mile_number',
            'inactive',
            'gen_lot',
            'last_mobile_checkin_at',
            'last_mobile_checkout_at',
            'last_mobile_scan_status',
            'last_mobile_latitude',
            'last_mobile_longitude',
            'last_mobile_location',
        )
            ->with(['parentZones' => function ($q) {
                $q->select('tb_parent_zone.id', 'tb_parent_zone.parent_zone_name', 'tb_parent_zone.parent_zone_code', 'tb_parent_zone.parent_id')
                    ->orderBy('tb_parent_zone.parent_zone_name');
            }]);

        $perPage = 15;
        $currentPage = max(1, (int) $request->input('page', 1));

        $stats = cache()->remember('vehicles_stats', 300, fn () => $this->vehicleStatsAggregate());

        $listTotal = $this->vehicleIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('car_no')
                ->forPage($currentPage, $perPage)
                ->get();
            $cars = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $cars = $query->orderBy('car_no')->paginate($perPage, ['*'], 'page', $currentPage)->withQueryString();
        }

        // Load checkout data separately for better performance - Only if needed
        $carIds = $cars->pluck('id');
        $checkoutData = collect();
        $checkoutFactories = collect();

        // Only load checkout data if we have cars and need to show factory info
        if ($carIds->isNotEmpty()) {
            $tx = TransactionTables::allTransactions();
            $checkoutData = DB::table($tx)
                ->select('car_id', 'factory_id', 'time_out')
                ->whereIn('car_id', $carIds)
                ->whereNotNull('time_out')
                ->whereNotNull('factory_id')
                ->orderBy('time_out', 'desc')
                ->get()
                ->groupBy('car_id')
                ->map(function ($transactions) {
                    return $transactions->first(); // Get latest transaction
                });

            // Load factory data only if we have checkout data
            $factoryIds = $checkoutData->pluck('factory_id')->filter()->unique();
            if ($factoryIds->isNotEmpty()) {
                $checkoutFactories = DB::table('tb_factory')
                    ->select('id', 'shot_name', 'address')
                    ->whereIn('id', $factoryIds)
                    ->get()
                    ->keyBy('id');
            }
        }

        // Avoid lazy-loading lastCheckoutTransaction() (same name as relation) — set precomputed relation
        foreach ($cars as $car) {
            $latestTransaction = $checkoutData->get($car->id);
            if ($latestTransaction && $checkoutFactories->has($latestTransaction->factory_id)) {
                $car->setRelation('lastCheckoutTransaction', (object) [
                    'factory' => $checkoutFactories->get($latestTransaction->factory_id),
                    'time_out' => $latestTransaction->time_out,
                ]);
            } else {
                $car->setRelation('lastCheckoutTransaction', (object) [
                    'factory' => null,
                    'time_out' => null,
                ]);
            }
        }

        // Cache factory list for dropdown
        $factories = cache()->remember('factories_list', 600, function () { // Cache for 10 minutes
            return Factory::select('id', 'shot_name')
                ->where('inactive', 0)
                ->orderBy('shot_name')
                ->get();
        });

        // Add query performance logging in development
        if (config('app.debug')) {
            \Log::info('Vehicles Index Query Performance', [
                'total_cars' => $cars->total(),
                'current_page' => $cars->currentPage(),
                'checkout_data_count' => $checkoutData->count(),
                'factories_count' => $factories->count(),
                'memory_usage' => memory_get_usage(true) / 1024 / 1024 .' MB',
            ]);
        }

        $parentZoneRoutes = $this->parentZoneRoutesForSelect();

        VehicleMobileScanDisplay::warmFallbackCacheForCars($cars);

        $vehicleUsageByCarId = app(VehicleCurrentUsageService::class)
            ->forCarIds($carIds);

        $vehicleKinds = VehicleKind::cases();

        return view('vehicles.index', compact('cars', 'stats', 'factories', 'parentZoneRoutes', 'vehicleUsageByCarId', 'vehicleKinds'));
    }

    public function printQrPdf(Request $request)
    {
        $validated = $request->validate([
            'route_id' => 'required|integer|exists:tb_parent_zone,id',
        ]);

        $routeId = (int) $validated['route_id'];
        $this->assertRouteIsWorkLine($routeId);

        $route = $this->carQrPdfExporter->routeForPrint($routeId);
        if (! $route) {
            return redirect()
                ->to($this->relativeRoute('vehicles.index'))
                ->with('error', 'ไม่พบสายงานที่เลือก');
        }

        $cars = $this->carQrPdfExporter->carsForPrint($routeId);

        if ($cars->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('vehicles.index'))
                ->with('error', 'ไม่พบรถเก็บขนที่มี QR Code ในสายงานที่เลือก');
        }

        if ($cars->count() > 500) {
            return redirect()
                ->to($this->relativeRoute('vehicles.index'))
                ->with('error', 'จำนวนรถเกิน 500 คัน — กรุณาเลือกสายงานที่แคบลง');
        }

        $meta = [
            'route_label' => $route->display_label,
            'printed_at' => now()->timezone('Asia/Bangkok')->format('d/m/Y H:i'),
        ];

        try {
            return $this->carQrPdfExporter->downloadPdf($cars, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('vehicles.index'))
                ->with('error', 'สร้างไฟล์ PDF ไม่สำเร็จ: '.$e->getMessage());
        }
    }

    /**
     * @return array{total: int, active: int, inactive: int, maintenance: int}
     */
    private function vehicleStatsAggregate(): array
    {
        $row = Car::query()
            ->excludingSentinel()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN inactive = 2 THEN 1 ELSE 0 END) as maintenance
            ')
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'active' => (int) ($row->active ?? 0),
            'inactive' => (int) ($row->inactive ?? 0),
            'maintenance' => (int) ($row->maintenance ?? 0),
        ];
    }

    /**
     * @param  array{total: int, active: int, inactive: int, maintenance: int}  $stats
     */
    private function vehicleIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('factory') || $request->filled('vehicle_kind')) {
            return null;
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                return $stats['active'];
            }
            if ($request->status === 'inactive') {
                return $stats['inactive'];
            }
            if ($request->status === 'maintenance') {
                return $stats['maintenance'];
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
        $this->authorize('create', Car::class);

        $routeZones = $this->assignableRouteZones();

        return view('vehicles.create', compact('routeZones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Car::class);

        $request->validate([
            'car_no' => 'required|string|max:20|unique:tb_car,car_no',
            'vehicle_kind' => 'nullable|string|in:'.implode(',', VehicleKind::values()),
            'brand' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
            'qrcode' => 'nullable|string|max:50',
            'mile_number' => 'nullable|integer|min:0',
            'gen_lot' => 'nullable|string|max:50',
            'route_zone_ids' => 'nullable|array',
            'route_zone_ids.*' => 'integer',
        ], [
            'car_no.required' => 'กรุณากรอกป้ายทะเบียนรถ',
            'car_no.unique' => 'ป้ายทะเบียนรถนี้มีอยู่แล้ว',
            'car_no.max' => 'ป้ายทะเบียนรถต้องไม่เกิน 20 ตัวอักษร',
            'brand.max' => 'ยี่ห้อรถต้องไม่เกิน 100 ตัวอักษร',
            'model.max' => 'รุ่นรถต้องไม่เกิน 100 ตัวอักษร',
            'note.max' => 'หมายเหตุต้องไม่เกิน 255 ตัวอักษร',
            'qrcode.max' => 'QR Code ต้องไม่เกิน 50 ตัวอักษร',
            'mile_number.integer' => 'ไมล์ต้องเป็นตัวเลขเท่านั้น',
            'mile_number.min' => 'ไมล์ต้องไม่น้อยกว่า 0',
            'gen_lot.max' => 'รุ่น/ล็อตต้องไม่เกิน 50 ตัวอักษร',
        ]);

        $routeZoneIds = $this->validatedRouteZoneIds($request);

        $carPayload = [
            'car_no' => $request->car_no,
            'brand' => $request->brand,
            'model' => $request->model,
            'note' => $request->note,
            'qrcode' => $request->qrcode,
            'mile_number' => $request->mile_number,
            'gen_lot' => $request->gen_lot,
            'inactive' => $request->inactive ?? 0,
            'update_by' => auth()->id(),
        ];
        if (SchemaCache::hasColumn('tb_car', 'vehicle_kind')) {
            $carPayload['vehicle_kind'] = $request->input('vehicle_kind', 'truck');
        }

        $car = Car::create($carPayload);

        $car->parentZones()->sync($routeZoneIds);

        $car->load('parentZones');
        $this->auditRecordCreate($car, [
            'route_zone_ids' => $car->parentZones->pluck('id')->sort()->values()->all(),
        ]);

        // Clear cache when data changes
        cache()->forget('vehicles_stats');

        return $this->redirectAfterVehicleSave($request, 'เพิ่มข้อมูลรถเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(Car $car)
    {
        $this->authorize('view', $car);

        $car->load(['lastCheckoutTransaction.factory', 'parentZones.parentZone']);

        return view('vehicles.show', compact('car'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Car $car)
    {
        $this->authorize('update', $car);

        $car->load('parentZones');
        $routeZones = $this->assignableRouteZones();

        return view('vehicles.edit', compact('car', 'routeZones'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Car $car)
    {
        $this->authorize('update', $car);

        // Check if user is authenticated
        if (! auth()->check()) {
            return redirect()->to($this->relativeRoute('login'))->with('error', 'กรุณาเข้าสู่ระบบใหม่');
        }

        $request->validate([
            'car_no' => 'required|string|max:20|unique:tb_car,car_no,'.$car->id,
            'vehicle_kind' => 'nullable|string|in:'.implode(',', VehicleKind::values()),
            'brand' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
            'qrcode' => 'nullable|string|max:50',
            'mile_number' => 'nullable|integer|min:0',
            'gen_lot' => 'nullable|string|max:50',
            'route_zone_ids' => 'nullable|array',
            'route_zone_ids.*' => 'integer',
        ], [
            'car_no.required' => 'กรุณากรอกป้ายทะเบียนรถ',
            'car_no.unique' => 'ป้ายทะเบียนรถนี้มีอยู่แล้ว',
            'car_no.max' => 'ป้ายทะเบียนรถต้องไม่เกิน 20 ตัวอักษร',
            'brand.max' => 'ยี่ห้อรถต้องไม่เกิน 100 ตัวอักษร',
            'model.max' => 'รุ่นรถต้องไม่เกิน 100 ตัวอักษร',
            'note.max' => 'หมายเหตุต้องไม่เกิน 255 ตัวอักษร',
            'qrcode.max' => 'QR Code ต้องไม่เกิน 50 ตัวอักษร',
            'mile_number.integer' => 'ไมล์ต้องเป็นตัวเลขเท่านั้น',
            'mile_number.min' => 'ไมล์ต้องไม่น้อยกว่า 0',
            'gen_lot.max' => 'รุ่น/ล็อตต้องไม่เกิน 50 ตัวอักษร',
        ]);

        try {
            $routeZoneIds = $this->validatedRouteZoneIds($request);

            $car->load('parentZones');
            $before = $this->auditSnapshot($car, [
                'route_zone_ids' => $car->parentZones->pluck('id')->sort()->values()->all(),
            ]);

            $updatePayload = [
                'car_no' => $request->car_no,
                'brand' => $request->brand,
                'model' => $request->model,
                'note' => $request->note,
                'qrcode' => $request->qrcode,
                'mile_number' => $request->mile_number,
                'gen_lot' => $request->gen_lot,
                'inactive' => $request->inactive ?? 0,
                'update_by' => auth()->id(),
            ];
            if (SchemaCache::hasColumn('tb_car', 'vehicle_kind')) {
                $updatePayload['vehicle_kind'] = $request->input('vehicle_kind', $car->vehicle_kind ?? 'truck');
            }
            $car->update($updatePayload);

            $car->parentZones()->sync($routeZoneIds);

            $car->load('parentZones');
            $this->auditRecordUpdate($car, $before, [
                'route_zone_ids' => $car->parentZones->pluck('id')->sort()->values()->all(),
            ]);

            // Clear cache when data changes
            cache()->forget('vehicles_stats');

            return $this->redirectAfterFormSave(
                $request,
                ['vehicles.index', 'vehicles.create', 'vehicles.edit', 'vehicles.show'],
                $this->relativeRoute('vehicles.show', $car),
                'อัปเดตข้อมูลรถเรียบร้อยแล้ว'
            );
        } catch (\Exception $e) {
            return $this->redirectBackOrTo(
                $request,
                ['vehicles.index', 'vehicles.create', 'vehicles.edit', 'vehicles.show'],
                $this->relativeRoute('vehicles.edit', $car),
                'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage(),
                'error'
            )->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $car = Car::findOrFail($id);
            $this->authorize('delete', $car);

            if ($car->isSentinel()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่สามารถลบรถระบบ (N/A-SYSTEM) ได้ — มีรายการเก็บขนอ้างอิงอยู่',
                ], 422);
            }

            $car->load('parentZones');
            $snapshot = $this->auditSnapshot($car, [
                'route_zone_ids' => $car->parentZones->pluck('id')->sort()->values()->all(),
            ]);
            $car->delete();
            $this->auditRecordDelete($car, $snapshot);

            // Clear cache when data changes
            cache()->forget('vehicles_stats');

            return response()->json([
                'success' => true,
                'message' => 'ลบข้อมูลรถเรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการลบข้อมูล: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * กำหนดประเภทรถให้หลายคันพร้อมกัน (ใช้จัดประเภทรถเดิมที่ยังเป็น "รถทั่วไป")
     */
    public function bulkVehicleKind(Request $request): RedirectResponse
    {
        $this->authorize('bulkUpdate', Car::class);

        $data = $request->validate([
            'car_ids' => ['required', 'array', 'min:1'],
            'car_ids.*' => ['integer'],
            'vehicle_kind' => ['required', 'string', 'in:'.implode(',', VehicleKind::values())],
        ], [
            'car_ids.required' => 'กรุณาเลือกรถอย่างน้อย 1 คัน',
            'car_ids.min' => 'กรุณาเลือกรถอย่างน้อย 1 คัน',
            'vehicle_kind.required' => 'กรุณาเลือกประเภทรถ',
        ]);

        if (! SchemaCache::hasColumn('tb_car', 'vehicle_kind')) {
            return back()->with('error', 'ยังไม่มีคอลัมน์ประเภทรถในฐานข้อมูล');
        }

        $kind = VehicleKind::from($data['vehicle_kind']);
        $updated = Car::query()
            ->excludingSentinel()
            ->whereIn('id', array_map('intval', $data['car_ids']))
            ->update([
                'vehicle_kind' => $kind->value,
                'update_by' => auth()->id(),
            ]);

        if ($updated === 0) {
            return back()->with('error', 'ไม่พบรถที่เลือก');
        }

        return back()->with('success', 'กำหนดประเภท "'.$kind->label().'" ให้รถ '.$updated.' คันแล้ว');
    }

    /**
     * Toggle vehicle status
     */
    public function toggleStatus(Car $car)
    {
        if ($car->isSentinel()) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถเปลี่ยนสถานะรถระบบ (N/A-SYSTEM) ได้',
            ], 422);
        }

        $car->update([
            'inactive' => $car->inactive ? 0 : 1,
            'update_by' => auth()->id(),
        ]);

        // Clear cache when data changes
        cache()->forget('vehicles_stats');

        $status = $car->inactive ? 'ระงับ' : 'เปิดใช้งาน';

        return response()->json([
            'success' => true,
            'message' => "{$status}รถเรียบร้อยแล้ว",
            'status' => $car->inactive ? 'inactive' : 'active',
        ]);
    }

    /**
     * Search for vehicles (AJAX)
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $cars = Car::query()
            ->excludingSentinel()
            ->where('inactive', 0)
            ->where(function ($q) use ($query) {
                $q->where('car_no', 'like', "%{$query}%")
                    ->orWhere('brand', 'like', "%{$query}%")
                    ->orWhere('model', 'like', "%{$query}%")
                    ->orWhere('note', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $suggestions = $cars->map(function ($car) {
            return [
                'name' => $car->car_no,
                'brand' => $car->brand,
                'model' => $car->model,
                'note' => $car->note,
                'status' => $car->inactive ? 'ระงับ' : 'ใช้งาน',
                'url' => route('vehicles.show', $car->id),
            ];
        });

        return response()->json($suggestions);
    }

    /** สายงานที่ใช้ผูกกับรถ (ระดับสาย + ใช้งาน) */
    protected function assignableRouteZones()
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->with('parentZone')
            ->orderBy('parent_zone_name')
            ->get();
    }

    /**
     * @return array<int>
     */
    protected function validatedRouteZoneIds(Request $request): array
    {
        $raw = $request->input('route_zone_ids', []);
        if (! is_array($raw)) {
            return [];
        }

        $ids = collect($raw)->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => (int) $v)->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $validIds = ParentZone::query()
            ->whereIn('id', $ids)
            ->where(function ($q) {
                $q->whereNotNull('parent_id')
                    ->orWhere('applies_all_regions', true);
            })
            ->where('inactive', 0)
            ->pluck('id');

        if ($validIds->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'route_zone_ids' => 'มีรายการสายงานที่ไม่ถูกต้องหรือไม่ใช่ระดับสายที่ใช้งาน',
            ]);
        }

        return $validIds->all();
    }

    private function redirectAfterVehicleSave(
        Request $request,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse {
        return $this->redirectAfterFormSave(
            $request,
            ['vehicles.index', 'vehicles.create', 'vehicles.edit', 'vehicles.show'],
            $this->relativeRoute('vehicles.index'),
            $message,
            $flashKey
        );
    }

    /**
     * @return Collection<int, array{id: int, label: string, region_name: string, parent_id: int|null}>
     */
    private function parentZoneRoutesForSelect(): Collection
    {
        return ParentZoneRouteLookup::routesForEquipmentIndexSelect();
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

    /**
     * @return array<string, mixed>
     */
    private function parseCarsExcelUpload(Request $request): array
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        return (new CarsExcelImport)->parsePayloadFromPath(
            $request->file('file')->getRealPath()
        );
    }

    /**
     * @return array<int, string>
     */
    private function workRouteLabelsById(): array
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->get()
            ->mapWithKeys(fn (ParentZone $route) => [
                (int) $route->id => $route->routeCodeLabel(),
            ])
            ->all();
    }
}
