<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ParentZone;

class ParentZoneController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $parentZones = ParentZone::orderBy('parent_zone_name')->get();
        return view('parent-zones.index', compact('parentZones'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('parent-zones.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'parent_zone_code' => 'nullable|string|max:50|unique:tb_parent_zone,parent_zone_code',
            'parent_zone_name' => 'required|string|max:255',
            'inactive' => 'boolean'
        ]);

        ParentZone::create([
            'parent_zone_code' => $request->parent_zone_code,
            'parent_zone_name' => $request->parent_zone_name,
            'inactive' => $request->inactive ? 1 : 0,
            'update_by' => auth()->id() ?? 0
        ]);

        return redirect()->route('parent-zones.index')
            ->with('success', 'เพิ่มภูมิภาคเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(ParentZone $parentZone)
    {
        return view('parent-zones.show', compact('parentZone'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ParentZone $parentZone)
    {
        return view('parent-zones.edit', compact('parentZone'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ParentZone $parentZone)
    {
        $request->validate([
            'parent_zone_code' => 'nullable|string|max:50|unique:tb_parent_zone,parent_zone_code,' . $parentZone->id,
            'parent_zone_name' => 'required|string|max:255',
            'inactive' => 'boolean'
        ]);

        $parentZone->update([
            'parent_zone_code' => $request->parent_zone_code,
            'parent_zone_name' => $request->parent_zone_name,
            'inactive' => $request->inactive ? 1 : 0,
            'update_by' => auth()->id() ?? 0
        ]);

        return redirect()->route('parent-zones.index')
            ->with('success', 'อัปเดตภูมิภาคเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ParentZone $parentZone)
    {
        $parentZone->delete();
        
        return redirect()->route('parent-zones.index')
            ->with('success', 'ลบภูมิภาคเรียบร้อยแล้ว');
    }
}
