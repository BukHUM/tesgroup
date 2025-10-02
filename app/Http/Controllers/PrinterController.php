<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrinterController extends Controller
{
    public function index(Request $request)
    {
        $query = Printer::with('hospital');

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

        $printers = $query->orderBy('created_at', 'desc')->paginate(15);

        // Calculate stats
        $stats = [
            'total' => Printer::count(),
            'active' => Printer::active()->count(),
            'maintenance' => Printer::maintenance()->count(),
            'with_qr' => Printer::withQR()->count(),
        ];

        return view('printers.index', compact('printers', 'stats'));
    }

    public function create()
    {
        $hospitals = Hospital::orderBy('hospital_name')->get();
        return view('printers.create', compact('hospitals'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number',
            'printer_type' => 'required|string|max:255',
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $printer = Printer::create($request->all());

            // Generate QR Code if requested
            if ($request->has('generate_qr')) {
                $printer->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('printers.index')
                ->with('success', 'เพิ่มปริ๊นเตอร์เรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    public function show(Printer $printer)
    {
        $printer->load('hospital');
        return view('printers.show', compact('printer'));
    }

    public function edit(Printer $printer)
    {
        $hospitals = Hospital::orderBy('hospital_name')->get();
        return view('printers.edit', compact('printer', 'hospitals'));
    }

    public function update(Request $request, Printer $printer)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255|unique:tb_printers,serial_number,' . $printer->id,
            'printer_type' => 'required|string|max:255',
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $printer->update($request->all());

            // Generate QR Code if requested and doesn't exist
            if ($request->has('generate_qr') && !$printer->qr_code) {
                $printer->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('printers.index')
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
            $printer->delete();
            DB::commit();
            
            return redirect()->route('printers.index')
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
