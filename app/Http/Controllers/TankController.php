<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TankQrcode;
use Illuminate\Support\Facades\DB;

class TankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TankQrcode::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('tank_code', 'like', "%{$search}%")
                  ->orWhere('tank_name', 'like', "%{$search}%")
                  ->orWhere('qrcode', 'like', "%{$search}%")
                  ->orWhere('note', 'like', "%{$search}%");
            });
        }

        // Status filter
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

        // Size filter
        if ($request->filled('size')) {
            switch ($request->size) {
                case 'small':
                    $query->where('capacity', '<=', 60);
                    break;
                case 'medium':
                    $query->whereBetween('capacity', [61, 150]);
                    break;
                case 'large':
                    $query->where('capacity', '>=', 151);
                    break;
            }
        }

        // Get tanks with pagination
        $tanks = $query->orderBy('tank_code')->paginate(20);

        // Calculate stats
        $stats = [
            'total' => TankQrcode::count(),
            'active' => TankQrcode::where('inactive', 0)->count(),
            'maintenance' => TankQrcode::where('inactive', 2)->count(),
            'damaged' => TankQrcode::where('inactive', 3)->count(),
        ];

        return view('tanks.index', compact('tanks', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tanks.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'tank_code' => 'required|string|max:50|unique:tb_tank_qrcde,tank_code',
            'tank_name' => 'required|string|max:100',
            'qrcode' => 'required|string|max:50|unique:tb_tank_qrcde,qrcode',
            'capacity' => 'required|numeric|min:0',
            'material' => 'required|string|max:50',
            'color' => 'required|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);

        TankQrcode::create([
            'tank_code' => $request->tank_code,
            'tank_name' => $request->tank_name,
            'qrcode' => $request->qrcode,
            'capacity' => $request->capacity,
            'material' => $request->material,
            'color' => $request->color,
            'note' => $request->note,
            'inactive' => $request->inactive ?? 0,
            'update_by' => auth()->id() ?? 1,
        ]);

        return redirect()->route('tanks.index')->with('success', 'เพิ่มถังขยะเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(TankQrcode $tank)
    {
        return view('tanks.show', compact('tank'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TankQrcode $tank)
    {
        return view('tanks.edit', compact('tank'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TankQrcode $tank)
    {
        $request->validate([
            'tank_code' => 'required|string|max:50|unique:tb_tank_qrcde,tank_code,' . $tank->id,
            'tank_name' => 'required|string|max:100',
            'qrcode' => 'required|string|max:50|unique:tb_tank_qrcde,qrcode,' . $tank->id,
            'capacity' => 'required|numeric|min:0',
            'material' => 'required|string|max:50',
            'color' => 'required|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);

        $tank->update([
            'tank_code' => $request->tank_code,
            'tank_name' => $request->tank_name,
            'qrcode' => $request->qrcode,
            'capacity' => $request->capacity,
            'material' => $request->material,
            'color' => $request->color,
            'note' => $request->note,
            'inactive' => $request->inactive ?? 0,
            'update_by' => auth()->id() ?? 1,
        ]);

        return redirect()->route('tanks.index')->with('success', 'อัปเดตถังขยะเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TankQrcode $tank)
    {
        $tank->delete();
        return redirect()->route('tanks.index')->with('success', 'ลบถังขยะเรียบร้อยแล้ว');
    }

    /**
     * Generate QR Code for tank
     */
    public function generateQR(TankQrcode $tank)
    {
        // Generate QR code logic here
        return response()->json(['success' => true, 'message' => 'QR Code generated successfully']);
    }

    /**
     * Print QR Code for tank
     */
    public function printQR(TankQrcode $tank)
    {
        // Print QR code logic here
        return response()->json(['success' => true, 'message' => 'QR Code printed successfully']);
    }
}