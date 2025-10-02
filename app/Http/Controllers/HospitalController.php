<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Hospital;
use App\Models\ParentZone;
use Illuminate\Support\Facades\DB;

class HospitalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Hospital::with('parentZone');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('hospital_name', 'like', "%{$search}%")
                  ->orWhere('hospital_code', 'like', "%{$search}%")
                  ->orWhere('tel', 'like', "%{$search}%")
                  ->orWhere('email011', 'like', "%{$search}%")
                  ->orWhere('hospital_type', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'suspended') {
                $query->where('inactive', 1);
            } elseif ($request->status === 'new') {
                $query->where('inactive', 0)
                      ->where('created_at', '>=', now()->subMonth());
            }
        } else {
            // Default: show only active hospitals
            $query->where('inactive', 0);
        }

        // Filter by parent zone
        if ($request->filled('zone')) {
            $query->where('parent_zone_id', $request->zone);
        }

        // Filter by hospital type
        if ($request->filled('type')) {
            $query->where('hospital_type', $request->type);
        }

        $hospitals = $query->orderBy('hospital_name', 'asc')->paginate(10);

        // Calculate stats
        $stats = [
            'total' => Hospital::count(),
            'active' => Hospital::where('inactive', 0)->count(),
            'new' => Hospital::where('inactive', 0)->where('created_at', '>=', now()->subMonth())->count(),
            'suspended' => Hospital::where('inactive', 1)->count(),
        ];

        // Get filter options
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();
        $hospitalTypes = Hospital::select('hospital_type')
            ->whereNotNull('hospital_type')
            ->where('hospital_type', '!=', '')
            ->distinct()
            ->orderBy('hospital_type', 'asc')
            ->pluck('hospital_type');

        return view('hospitals.index', compact('hospitals', 'stats', 'parentZones', 'hospitalTypes'));
    }

    /**
     * AJAX search for hospital suggestions
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        try {
            $hospitals = Hospital::with('parentZone')
                ->where('inactive', 0)
                ->where(function($q) use ($query) {
                    $q->where('hospital_name', 'like', "%{$query}%")
                      ->orWhere('hospital_code', 'like', "%{$query}%")
                      ->orWhere('tel', 'like', "%{$query}%")
                      ->orWhere('email011', 'like', "%{$query}%")
                      ->orWhere('hospital_type', 'like', "%{$query}%");
                })
                ->limit(10)
                ->get()
                ->map(function($hospital) {
                    return [
                        'id' => $hospital->id,
                        'name' => $hospital->hospital_name,
                        'code' => $hospital->hospital_code,
                        'tel' => $hospital->tel,
                        'email' => $hospital->email011,
                        'type' => $hospital->hospital_type,
                        'zone' => $hospital->parentZone->parent_zone_name ?? 'ไม่ระบุเขต',
                        'url' => route('hospitals.show', $hospital->id)
                    ];
                });

            return response()->json($hospitals);
        } catch (\Exception $e) {
            \Log::error('Hospital search error: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();
        return view('hospitals.create', compact('parentZones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => 'required|email|max:255',
            'parent_zone_id' => 'required|exists:tb_parent_zone,id',
            'hospital_type' => 'required|string|max:50',
        ]);

        try {
            DB::beginTransaction();

            $hospital = Hospital::create([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'email011' => $request->email011,
                'email012' => $request->email012,
                'email02' => $request->email02,
                'email03' => $request->email03,
                'email04' => $request->email04,
                'email05' => $request->email05,
                'hospital_code' => $request->hospital_code,
                'hospital_type' => $request->hospital_type,
                'payment_type1' => $request->payment_type1,
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'time_in' => $request->time_in,
                'time_out' => $request->time_out,
                'note' => $request->note,
                'parent_zone_id' => $request->parent_zone_id,
                'inactive' => 0,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('hospitals.index')
                ->with('success', 'เพิ่มโรงพยาบาลเรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Hospital $hospital)
    {
        $hospital->load('parentZone');
        return view('hospitals.show', compact('hospital'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Hospital $hospital)
    {
        $parentZones = ParentZone::where('inactive', 0)->orderBy('parent_zone_name', 'asc')->get();
        return view('hospitals.edit', compact('hospital', 'parentZones'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Hospital $hospital)
    {
        $request->validate([
            'hospital_name' => 'required|string|max:255',
            'tel' => 'required|string|max:100',
            'email011' => 'required|email|max:255',
            'parent_zone_id' => 'required|exists:tb_parent_zone,id',
            'hospital_type' => 'required|string|max:50',
        ]);

        try {
            DB::beginTransaction();

            $hospital->update([
                'hospital_name' => $request->hospital_name,
                'tel' => $request->tel,
                'email011' => $request->email011,
                'email012' => $request->email012,
                'email02' => $request->email02,
                'email03' => $request->email03,
                'email04' => $request->email04,
                'email05' => $request->email05,
                'hospital_code' => $request->hospital_code,
                'hospital_type' => $request->hospital_type,
                'payment_type1' => $request->payment_type1,
                'payment_type2' => $request->payment_type2,
                'payment_type3' => $request->payment_type3,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'time_in' => $request->time_in,
                'time_out' => $request->time_out,
                'note' => $request->note,
                'parent_zone_id' => $request->parent_zone_id,
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('hospitals.index')
                ->with('success', 'อัปเดตข้อมูลโรงพยาบาลเรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Hospital $hospital)
    {
        try {
            DB::beginTransaction();

            $hospital->update([
                'inactive' => 1,
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('hospitals.index')
                ->with('success', 'ลบโรงพยาบาลเรียบร้อยแล้ว');

        } catch (\Exception $e) {
            DB::rollback();
            return back()
                ->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
}
