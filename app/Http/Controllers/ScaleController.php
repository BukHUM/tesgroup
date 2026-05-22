<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Hospital;
use App\Models\Scale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ScaleController extends Controller
{
    use HandlesEquipmentPhoto;
    use RedirectsToListIndex;

    public function index(Request $request)
    {
        $query = Scale::with('hospital');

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

        $statsRow = Scale::query()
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

        $listTotal = $this->scaleIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('created_at', 'desc')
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
            $scales = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        }

        return view('scales.index', compact('scales', 'stats'));
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int, with_qr: int}  $stats
     */
    private function scaleIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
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
        $hospitals = Hospital::orderBy('hospital_name')->get();
        return view('scales.create', compact('hospitals'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_scales,serial_number',
            'scale_type' => 'required|string|max:255',
            'max_capacity' => 'required|numeric|min:0.1',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'status' => 'required|in:active,maintenance,inactive',
            'qr_code' => 'nullable|string|max:50|unique:tb_scales,qr_code',
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'scale-photos');
            $scale = Scale::create($data);

            if (empty($scale->qr_code)) {
                $scale->generateQRCode();
            }

            DB::commit();

            return $this->redirectAfterScaleSave($request, 'เพิ่มเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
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
        $hospitals = Hospital::orderBy('hospital_name')->get();
        return view('scales.edit', compact('scale', 'hospitals'));
    }

    public function update(Request $request, Scale $scale)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_scales,serial_number,' . $scale->id,
            'scale_type' => 'required|string|max:255',
            'max_capacity' => 'required|numeric|min:0.1',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'status' => 'required|in:active,maintenance,inactive',
            'qr_code' => 'nullable|string|max:50|unique:tb_scales,qr_code,'.$scale->id,
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $scale->photo_path, 'scale-photos');
            $scale->update($data);

            if (empty($scale->fresh()->qr_code)) {
                $scale->generateQRCode();
            }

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
        $qrCode = $scale->generateQRCode();
        
        return response()->json([
            'success' => true,
            'qr_code' => $qrCode,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว'
        ]);
    }

    public function printQR(Scale $scale)
    {
        if (!$scale->qr_code) {
            $scale->generateQRCode();
        }

        return response()->json([
            'success' => true,
            'qr_code' => $scale->qr_code,
            'model' => $scale->model,
            'brand' => $scale->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code'
        ]);
    }
}
