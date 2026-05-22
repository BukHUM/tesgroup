<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEquipmentPhoto;
use App\Models\Printer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PrinterController extends Controller
{
    use HandlesEquipmentPhoto;
    public function index(Request $request)
    {
        $query = Printer::query();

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

        $statsRow = Printer::query()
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

        $listTotal = $this->printerIndexPaginatorTotalFromStats($request, $stats);
        if ($listTotal !== null) {
            $items = $query->clone()
                ->orderBy('created_at', 'desc')
                ->forPage($currentPage, $perPage)
                ->get();
            $printers = new LengthAwarePaginator(
                $items,
                $listTotal,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $printers = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        }

        return view('printers.index', compact('printers', 'stats'));
    }

    /**
     * @param  array{total: int, active: int, maintenance: int, inactive: int, with_qr: int}  $stats
     */
    private function printerIndexPaginatorTotalFromStats(Request $request, array $stats): ?int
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
        return view('printers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number',
            'printer_type' => 'required|string|max:255',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['photo_path'] = $this->storeNewEquipmentPhoto($request, 'printer-photos');
            $printer = Printer::create($data);

            // Generate QR Code if requested
            if ($request->has('generate_qr')) {
                $printer->generateQRCode();
            }

            DB::commit();
            
            return redirect()->to(route('printers.index', [], false))
                ->with('success', 'เพิ่มปริ๊นเตอร์เรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    public function show(Printer $printer)
    {
        return view('printers.show', compact('printer'));
    }

    public function edit(Printer $printer)
    {
        return view('printers.edit', compact('printer'));
    }

    public function update(Request $request, Printer $printer)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number,' . $printer->id,
            'printer_type' => 'required|string|max:255',
            'status' => 'required|in:active,maintenance,inactive',
        ] + $this->equipmentPhotoValidationRules());

        DB::beginTransaction();
        try {
            $data = $request->except(['photo', 'remove_equipment_photo']);
            $data['photo_path'] = $this->resolveEquipmentPhotoPath($request, $printer->photo_path, 'printer-photos');
            $printer->update($data);

            // Generate QR Code if requested and doesn't exist
            if ($request->has('generate_qr') && !$printer->qr_code) {
                $printer->generateQRCode();
            }

            DB::commit();
            
            return redirect()->to(route('printers.index', [], false))
                ->with('success', 'อัปเดตข้อมูลปริ๊นเตอร์เรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage());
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
            return back()->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage());
        }
    }

    public function generateQR(Printer $printer)
    {
        $qrCode = $printer->generateQRCode();
        
        return response()->json([
            'success' => true,
            'qr_code' => $qrCode,
            'message' => 'สร้าง QR Code เรียบร้อยแล้ว'
        ]);
    }

    public function printQR(Printer $printer)
    {
        if (!$printer->qr_code) {
            $printer->generateQRCode();
        }

        return response()->json([
            'success' => true,
            'qr_code' => $printer->qr_code,
            'model' => $printer->model,
            'brand' => $printer->brand_text,
            'message' => 'พร้อมพิมพ์ QR Code'
        ]);
    }
}
