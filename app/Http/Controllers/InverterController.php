<?php

namespace App\Http\Controllers;

use App\Models\Inverter;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InverterController extends Controller
{
    public function index(Request $request)
    {
        $query = Inverter::with('hospital');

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

        $inverters = $query->orderBy('created_at', 'desc')->paginate(15);

        // Calculate stats
        $stats = [
            'total' => Inverter::count(),
            'active' => Inverter::active()->count(),
            'maintenance' => Inverter::maintenance()->count(),
            'with_qr' => Inverter::withQR()->count(),
        ];

        return view('inverters.index', compact('inverters', 'stats'));
    }

    public function create()
    {
        $hospitals = Hospital::orderBy('name')->get();
        return view('inverters.create', compact('hospitals'));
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
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $inverter = Inverter::create($request->all());

            // Generate QR Code if requested
            if ($request->has('generate_qr')) {
                $inverter->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('inverters.index')
                ->with('success', 'เพิ่มเครื่องแปลงไฟเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    public function show(Inverter $inverter)
    {
        $inverter->load('hospital');
        return view('inverters.show', compact('inverter'));
    }

    public function edit(Inverter $inverter)
    {
        $hospitals = Hospital::orderBy('name')->get();
        return view('inverters.edit', compact('inverter', 'hospitals'));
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
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $inverter->update($request->all());

            // Generate QR Code if requested and doesn't exist
            if ($request->has('generate_qr') && !$inverter->qr_code) {
                $inverter->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('inverters.index')
                ->with('success', 'อัปเดตข้อมูลเครื่องแปลงไฟเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage());
        }
    }

    public function destroy(Inverter $inverter)
    {
        DB::beginTransaction();
        try {
            $inverter->delete();
            DB::commit();
            
            return redirect()->route('inverters.index')
                ->with('success', 'ลบเครื่องแปลงไฟเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage());
        }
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
}
