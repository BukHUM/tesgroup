<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Supplier::query();

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('sup_name', 'like', "%{$search}%")
                  ->orWhere('sup_code', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            }
        }

        $suppliers = $query->orderBy('sup_name', 'asc')->paginate(10);

        // Calculate stats
        $stats = [
            'total' => Supplier::count(),
            'active' => Supplier::where('inactive', 0)->count(),
            'inactive' => Supplier::where('inactive', 1)->count(),
        ];

        return view('suppliers.index', compact('suppliers', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'sup_code' => 'nullable|string|max:15',
            'sup_name' => 'required|string|max:50',
        ]);

        Supplier::create([
            'sup_code' => $request->sup_code,
            'sup_name' => $request->sup_name,
            'inactive' => 0,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'เพิ่มตัวแทนจำหน่ายเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier)
    {
        return view('suppliers.show', compact('supplier'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'sup_code' => 'nullable|string|max:15',
            'sup_name' => 'required|string|max:50',
            'inactive' => 'required|boolean',
        ]);

        $supplier->update([
            'sup_code' => $request->sup_code,
            'sup_name' => $request->sup_name,
            'inactive' => $request->inactive,
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'อัปเดตข้อมูลตัวแทนจำหน่ายเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'ลบตัวแทนจำหน่ายเรียบร้อยแล้ว');
    }

    /**
     * Toggle supplier status
     */
    public function toggleStatus(Supplier $supplier)
    {
        $supplier->update([
            'inactive' => $supplier->inactive ? 0 : 1,
            'update_by' => auth()->id(),
        ]);

        $status = $supplier->inactive ? 'หยุดใช้งาน' : 'ใช้งาน';
        
        return redirect()->route('suppliers.index')
            ->with('success', "เปลี่ยนสถานะตัวแทนจำหน่ายเป็น {$status} เรียบร้อยแล้ว");
    }

    /**
     * Search suppliers for AJAX requests
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        
        $suppliers = Supplier::where('inactive', 0)
            ->where(function($q) use ($query) {
                $q->where('sup_name', 'like', "%{$query}%")
                  ->orWhere('sup_code', 'like', "%{$query}%");
            })
            ->select('id', 'sup_code', 'sup_name')
            ->limit(10)
            ->get();

        return response()->json($suppliers);
    }
}
