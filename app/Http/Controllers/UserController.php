<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Department;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::with(['department', 'roles']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('uname', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('user_code', 'like', "%{$search}%")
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
        }


        // Filter by department
        if ($request->filled('department')) {
            $query->where('user_level', $request->department);
        }

        $users = $query->orderBy('uname', 'asc')->paginate(15);

        // Calculate stats
        $stats = [
            'total' => User::count(),
            'active' => User::where('inactive', 0)->count(),
            'inactive' => User::where('inactive', 1)->count(),
            'new' => User::where('created_at', '>=', now()->subMonth())->count(),
        ];

        // Get departments for filter dropdown
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();

        return view('users.index', compact('users', 'stats', 'departments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        return view('users.create', compact('departments'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'uname' => 'required|string|max:50',
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:50',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:tb_roles,id',
            'department_id' => 'required|string|max:5',
            'user_code' => 'nullable|string|max:20',
            'inactive' => 'boolean',
        ], [
            'uname.required' => 'กรุณากรอกชื่อผู้ใช้',
            'department_id.required' => 'กรุณาเลือกตำแหน่ง/แผนก',
            'roles.required' => 'กรุณาเลือกบทบาทอย่างน้อย 1 บทบาท',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
        ]);

        // Custom validation for unique uname and user_code within the same department
        $existingUser = User::where('uname', $request->uname)
                           ->where('user_level', $request->department_id)
                           ->first();
        
        if ($existingUser) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['uname' => 'ชื่อผู้ใช้นี้มีอยู่ในตำแหน่งนี้แล้ว']);
        }

        if ($request->user_code) {
            $existingUserCode = User::where('user_code', $request->user_code)
                                  ->where('user_level', $request->department_id)
                                  ->first();
            
            if ($existingUserCode) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['user_code' => 'รหัสผู้ใช้นี้มีอยู่ในตำแหน่งนี้แล้ว']);
            }
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'uname' => $request->uname,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'password' => Hash::make($request->password),
                'user_level' => $request->department_id,
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'update_by' => auth()->id(),
            ]);

            $user->roles()->sync($request->roles);

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'เพิ่มผู้ใช้เรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการเพิ่มผู้ใช้: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $user->load(['department', 'roles']);
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        return view('users.show', compact('user', 'departments'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $user->load(['department', 'roles']);
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        return view('users.edit', compact('user', 'departments'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'uname' => 'required|string|max:50',
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:50',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:tb_roles,id',
            'department_id' => 'required|string|max:5',
            'user_code' => 'nullable|string|max:20',
            'inactive' => 'boolean',
        ], [
            'uname.required' => 'กรุณากรอกชื่อผู้ใช้',
            'department_id.required' => 'กรุณาเลือกตำแหน่ง/แผนก',
            'roles.required' => 'กรุณาเลือกบทบาทอย่างน้อย 1 บทบาท',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
        ]);

        // Custom validation for unique uname and user_code within the same department
        $existingUser = User::where('uname', $request->uname)
                           ->where('user_level', $request->department_id)
                           ->where('id', '!=', $user->id)
                           ->first();
        
        if ($existingUser) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['uname' => 'ชื่อผู้ใช้นี้มีอยู่ในตำแหน่งนี้แล้ว']);
        }

        if ($request->user_code) {
            $existingUserCode = User::where('user_code', $request->user_code)
                                  ->where('user_level', $request->department_id)
                                  ->where('id', '!=', $user->id)
                                  ->first();
            
            if ($existingUserCode) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['user_code' => 'รหัสผู้ใช้นี้มีอยู่ในตำแหน่งนี้แล้ว']);
            }
        }

        DB::beginTransaction();
        try {
            $userData = [
                'uname' => $request->uname,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'user_level' => $request->department_id, // ใช้ department_id สำหรับแผนก
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'update_by' => auth()->id(),
            ];

            // Update password if provided
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            // Update user roles
            $user->roles()->sync($request->roles);

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'อัปเดตข้อมูลผู้ใช้เรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        try {
            // Prevent deleting the last admin (check by user_level >= 3)
            if ($user->user_level >= 3 && User::where('user_level', '>=', 3)->count() <= 1) {
                return redirect()->route('users.index')
                    ->with('error', 'ไม่สามารถลบผู้ดูแลระบบคนสุดท้ายได้');
            }

            $user->delete();

            return redirect()->route('users.index')
                ->with('success', 'ลบผู้ใช้เรียบร้อยแล้ว');
        } catch (\Exception $e) {
            return redirect()->route('users.index')
                ->with('error', 'เกิดข้อผิดพลาดในการลบผู้ใช้: ' . $e->getMessage());
        }
    }

    /**
     * Toggle user status
     */
    public function toggleStatus(User $user)
    {
        try {
            $user->update([
                'inactive' => $user->inactive == 0 ? 1 : 0,
                'update_by' => auth()->id()
            ]);
            
            $status = $user->inactive == 0 ? 'เปิดใช้งาน' : 'ระงับ';
            
            return response()->json([
                'success' => true,
                'message' => "{$status}ผู้ใช้เรียบร้อยแล้ว",
                'inactive' => $user->inactive
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ], 500);
        }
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

        $users = User::with(['department'])
            ->where(function($q) use ($query) {
                $q->where('uname', 'like', "%{$query}%")
                  ->orWhere('full_name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%")
                  ->orWhere('user_code', 'like', "%{$query}%")
                  ->orWhere('note', 'like', "%{$query}%");
            })
            ->where('inactive', 0) // Only show active users in suggestions
            ->limit(10)
            ->get();

        $suggestions = $users->map(function($user) {
            // Count other positions for the same person
            $otherPositionsCount = User::where('uname', $user->uname)
                ->where('id', '!=', $user->id)
                ->count();
            
            return [
                'name' => $user->display_name,
                'uname' => $user->uname,
                'email' => $user->email,
                'user_code' => $user->user_code,
                'phone' => $user->phone,
                'user_level' => $user->user_level,
                'status' => $user->status_text,
                'department' => $user->department ? $user->department->dep_name : 'ไม่ระบุแผนก',
                'other_positions_count' => $otherPositionsCount,
                'url' => route('users.show', $user->id)
            ];
        });

        return response()->json($suggestions);
    }
}