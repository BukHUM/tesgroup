<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Inverter;
use App\Models\ParentZone;
use App\Support\ParentZoneRouteLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InverterController extends Controller
{
    use HandlesEquipmentPhoto;
    use RedirectsToListIndex;

    public function index(Request $request)
    {
        $query = Inverter::with('workRoute.parentZone');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by brand
        if ($request->filled('brand')) {
            $query->where('brand', $request->brand);
        }

        $statsRow = Inverter::query()
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN qr_code IS NOT NULL THEN 1 ELSE 0 END) as with_qr
            ")
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'maintenance' => (int) ($statsRow->maintenance ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
            'with_qr' => (int) ($statsRow->with_qr ?? 0),
        ];

        $perPage = 15;
        $currentPage = max(1, (int) $request->input('page', 1));

        $listTotal = $this->inverterIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('created_at', 'desc')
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
            $inverters = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        }

        return view('inverters.index', compact('inverters', 'stats'));
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int, with_qr: int}  $stats
     */
    private function inverterIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
    {
        if ($request->filled('search') || $request->filled('brand')) {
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

    public function create()
    {
        $parentZoneRoutes = ParentZoneRouteLookup::assignableRoutesForDropdown();

        return view('inverters.create', compact('parentZoneRoutes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_inverters,serial_number',
            'inverter_type' => 'required|string|max:255',
            'power_rating' => 'required|numeric|min:0.1',
            'input_voltage' => 'required|numeric|min:0',
            'output_voltage' => 'required|numeric|min:0',
            'parent_zone_id' => 'required|integer',
            'status' => 'required|in:active,maintenance,inactive',
            'qr_code' => 'nullable|string|max:50|unique:tb_inverters,qr_code',
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['parent_zone_id'] = $this->validatedParentZoneId($request);
            $data['hospital_id'] = null;
            $data['department'] = null;
            $data['location_detail'] = null;
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'inverter-photos');
            $inverter = Inverter::create($data);

            if (empty($inverter->qr_code)) {
                $inverter->generateQRCode();
            }

            DB::commit();

            return $this->redirectAfterInverterSave(
                $request,
                'เพิ่มเครื่องแปลงไฟเรียบร้อยแล้ว'
            );
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('inverters.create', [], false))
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: '.$e->getMessage());
        }
    }

    public function show(Inverter $inverter)
    {
        $inverter->load('workRoute.parentZone');
        return view('inverters.show', compact('inverter'));
    }

    public function edit(Inverter $inverter)
    {
        $parentZoneRoutes = ParentZoneRouteLookup::assignableRoutesForDropdown();

        return view('inverters.edit', compact('inverter', 'parentZoneRoutes'));
    }

    public function update(Request $request, Inverter $inverter)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_inverters,serial_number,' . $inverter->id,
            'inverter_type' => 'required|string|max:255',
            'power_rating' => 'required|numeric|min:0.1',
            'input_voltage' => 'required|numeric|min:0',
            'output_voltage' => 'required|numeric|min:0',
            'parent_zone_id' => 'required|integer',
            'status' => 'required|in:active,maintenance,inactive',
            'qr_code' => 'nullable|string|max:50|unique:tb_inverters,qr_code,'.$inverter->id,
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['parent_zone_id'] = $this->validatedParentZoneId($request);
            $data['hospital_id'] = null;
            $data['department'] = null;
            $data['location_detail'] = null;
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $inverter->photo_path, 'inverter-photos');
            $inverter->update($data);

            if (empty($inverter->fresh()->qr_code)) {
                $inverter->generateQRCode();
            }

            DB::commit();

            return $this->redirectAfterInverterSave(
                $request,
                'อัปเดตข้อมูลเครื่องแปลงไฟเรียบร้อยแล้ว'
            );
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
            
            return $this->redirectAfterInverterSave(
                $request,
                'ลบเครื่องแปลงไฟเรียบร้อยแล้ว'
            );
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->to(route('inverters.show', $inverter, false))
                ->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: '.$e->getMessage());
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

    public function generateQR(Inverter $inverter)
    {
        $qrCode = $inverter->generateQRCode();
        
        return response()->json([
            'success' => true,
            'qr_code' => $qrCode,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว'
        ]);
    }

    public function printQR(Inverter $inverter)
    {
        if (!$inverter->qr_code) {
            $inverter->generateQRCode();
        }

        return response()->json([
            'success' => true,
            'qr_code' => $inverter->qr_code,
            'model' => $inverter->model,
            'brand' => $inverter->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code'
        ]);
    }

    protected function validatedParentZoneId(Request $request): int
    {
        $id = (int) $request->input('parent_zone_id');

        $valid = ParentZone::query()
            ->where('id', $id)
            ->whereNotNull('parent_id')
            ->where('inactive', 0)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'parent_zone_id' => 'กรุณาเลือกสายงานที่ถูกต้อง (ระดับสายภายใต้ภูมิภาค)',
            ]);
        }

        return $id;
    }
}
