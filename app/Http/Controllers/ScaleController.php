<?php

namespace App\Http\Controllers;

use App\Models\Scale;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScaleController extends Controller
{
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

        $scales = $query->orderBy('created_at', 'desc')->paginate(15);

        // Calculate stats
        $stats = [
            'total' => Scale::count(),
            'active' => Scale::active()->count(),
            'maintenance' => Scale::maintenance()->count(),
            'with_qr' => Scale::withQR()->count(),
        ];

        return view('scales.index', compact('scales', 'stats'));
    }

    public function create()
    {
        $hospitals = Hospital::orderBy('name')->get();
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
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $scale = Scale::create($request->all());

            // Generate QR Code if requested
            if ($request->has('generate_qr')) {
                $scale->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('scales.index')
                ->with('success', 'เพิ่มเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    public function show(Scale $scale)
    {
        $scale->load('hospital');
        return view('scales.show', compact('scale'));
    }

    public function edit(Scale $scale)
    {
        $hospitals = Hospital::orderBy('name')->get();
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
            'hospital_id' => 'required|exists:hospitals,id',
            'status' => 'required|in:active,maintenance,inactive',
        ]);

        DB::beginTransaction();
        try {
            $scale->update($request->all());

            // Generate QR Code if requested and doesn't exist
            if ($request->has('generate_qr') && !$scale->qr_code) {
                $scale->generateQRCode();
            }

            DB::commit();
            
            return redirect()->route('scales.index')
                ->with('success', 'อัปเดตข้อมูลเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage());
        }
    }

    public function destroy(Scale $scale)
    {
        DB::beginTransaction();
        try {
            $scale->delete();
            DB::commit();
            
            return redirect()->route('scales.index')
                ->with('success', 'ลบเครื่องชั่งน้ำหนักเรียบร้อยแล้ว');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage());
        }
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
