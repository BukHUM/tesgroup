<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use App\Models\TankQrcode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TankQrcode::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('tank_code', 'like', "%{$search}%")
                    ->orWhere('tank_name', 'like', "%{$search}%")
                    ->orWhere('qrcode', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhere('location_note', 'like', "%{$search}%");
            });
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

        $tanks = $query->with('hospital:id,hospital_name')
            ->orderBy('tank_code')
            ->paginate(20);

        $stats = [
            'total' => TankQrcode::count(),
            'active' => TankQrcode::where('inactive', 0)->count(),
            'maintenance' => TankQrcode::where('inactive', 2)->count(),
            'damaged' => TankQrcode::where('inactive', 3)->count(),
        ];

        return view('tanks.index', compact('tanks', 'stats'));
    }

    public function create()
    {
        $hospitals = Hospital::where('inactive', 0)->orderBy('hospital_name')->get(['id', 'hospital_name']);

        return view('tanks.create', compact('hospitals'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tank_code' => 'required|string|max:50|unique:tb_tank_qrcde,tank_code',
            'tank_name' => 'required|string|max:255',
            'qrcode' => 'required|string|max:50|unique:tb_tank_qrcde,qrcode',
            'capacity' => 'required|numeric|min:0',
            'tank_weight' => 'nullable|numeric|min:0|max:999999',
            'material' => 'required|string|max:100',
            'color' => 'required|string|max:50',
            'note' => 'nullable|string|max:255',
            'location_note' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
            'photo' => 'nullable|image|max:4096|mimes:jpeg,jpg,png,webp',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('tank-photos', 'public');
        }

        TankQrcode::create([
            'tank_code' => $validated['tank_code'],
            'tank_name' => $validated['tank_name'],
            'qrcode' => $validated['qrcode'],
            'capacity' => $validated['capacity'],
            'tank_weight' => $validated['tank_weight'] ?? null,
            'material' => $validated['material'],
            'color' => $validated['color'],
            'note' => $validated['note'] ?? null,
            'location_note' => $validated['location_note'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'photo_path' => $photoPath,
            'hospital_id' => $validated['hospital_id'] ?? null,
            'inactive' => $request->input('inactive', 0),
            'update_by' => auth()->id() ?? 1,
        ]);

        return redirect()->route('tanks.index')->with('success', 'เพิ่มถังขยะเรียบร้อยแล้ว');
    }

    public function show(TankQrcode $tank)
    {
        $tank->load('hospital:id,hospital_name');

        return view('tanks.show', compact('tank'));
    }

    public function edit(TankQrcode $tank)
    {
        $hospitals = Hospital::where('inactive', 0)->orderBy('hospital_name')->get(['id', 'hospital_name']);

        return view('tanks.edit', compact('tank', 'hospitals'));
    }

    public function update(Request $request, TankQrcode $tank)
    {
        $validated = $request->validate([
            'tank_code' => 'required|string|max:50|unique:tb_tank_qrcde,tank_code,'.$tank->id,
            'tank_name' => 'required|string|max:255',
            'qrcode' => 'required|string|max:50|unique:tb_tank_qrcde,qrcode,'.$tank->id,
            'capacity' => 'required|numeric|min:0',
            'tank_weight' => 'nullable|numeric|min:0|max:999999',
            'material' => 'required|string|max:100',
            'color' => 'required|string|max:50',
            'note' => 'nullable|string|max:255',
            'location_note' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
            'photo' => 'nullable|image|max:4096|mimes:jpeg,jpg,png,webp',
            'remove_tank_photo' => 'sometimes|boolean',
        ]);

        $photoPath = $tank->photo_path;
        if ($request->boolean('remove_tank_photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($tank->photo_path) {
                Storage::disk('public')->delete($tank->photo_path);
            }
            $photoPath = $request->file('photo')->store('tank-photos', 'public');
        }

        $tank->update([
            'tank_code' => $validated['tank_code'],
            'tank_name' => $validated['tank_name'],
            'qrcode' => $validated['qrcode'],
            'capacity' => $validated['capacity'],
            'tank_weight' => $validated['tank_weight'] ?? null,
            'material' => $validated['material'],
            'color' => $validated['color'],
            'note' => $validated['note'] ?? null,
            'location_note' => $validated['location_note'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'photo_path' => $photoPath,
            'hospital_id' => $validated['hospital_id'] ?? null,
            'inactive' => $request->input('inactive', 0),
            'update_by' => auth()->id() ?? 1,
        ]);

        return redirect()->route('tanks.index')->with('success', 'อัปเดตถังขยะเรียบร้อยแล้ว');
    }

    public function destroy(TankQrcode $tank)
    {
        if ($tank->photo_path) {
            Storage::disk('public')->delete($tank->photo_path);
        }
        $tank->delete();

        return redirect()->route('tanks.index')->with('success', 'ลบถังขยะเรียบร้อยแล้ว');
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
