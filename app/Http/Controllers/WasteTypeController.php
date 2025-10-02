<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WasteType;
use Illuminate\Support\Facades\DB;

class WasteTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = WasteType::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('waste_name', 'like', "%{$search}%")
                  ->orWhere('note', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        } else {
            // Default: show all waste types
            // No filter applied
        }

        $wasteTypes = $query->orderBy('waste_name', 'asc')->paginate(10);

        // Calculate stats
        $stats = [
            'total' => WasteType::count(),
            'active' => WasteType::where('inactive', 0)->count(),
            'inactive' => WasteType::where('inactive', 1)->count(),
        ];

        return view('waste-types.index', compact('wasteTypes', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('waste-types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'waste_name' => 'required|string|max:255',
            'note' => 'nullable|string|max:500',
        ]);

        WasteType::create([
            'inactive' => 0,
            'waste_name' => $request->waste_name,
            'note' => $request->note,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('waste-types.index')
            ->with('success', 'เพิ่มประเภทมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $wasteType = WasteType::findOrFail($id);
        return view('waste-types.show', compact('wasteType'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $wasteType = WasteType::findOrFail($id);
        return view('waste-types.edit', compact('wasteType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'waste_name' => 'required|string|max:255',
            'note' => 'nullable|string|max:500',
            'inactive' => 'required|integer|in:0,1',
        ]);

        $wasteType = WasteType::findOrFail($id);
        $wasteType->update([
            'inactive' => $request->inactive,
            'waste_name' => $request->waste_name,
            'note' => $request->note,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('waste-types.index')
            ->with('success', 'อัปเดตประเภทมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $wasteType = WasteType::findOrFail($id);
        $wasteType->update([
            'inactive' => 1,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('waste-types.index')
            ->with('success', 'ลบประเภทมูลฝอยเรียบร้อยแล้ว');
    }

    /**
     * AJAX search for suggestions
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $wasteTypes = WasteType::where(function($q) use ($query) {
                $q->where('waste_name', 'like', "%{$query}%")
                  ->orWhere('note', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $suggestions = $wasteTypes->map(function($wasteType) {
            return [
                'name' => $wasteType->waste_name,
                'note' => $wasteType->note,
                'status' => $wasteType->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน',
                'url' => route('waste-types.show', $wasteType->id)
            ];
        });

        return response()->json($suggestions);
    }
}
