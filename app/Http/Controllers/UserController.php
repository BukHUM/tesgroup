<?php

namespace App\Http\Controllers;

use App\Exports\UsersExcelExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use App\Services\UserAvatarProcessor;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\User;
use App\Models\Department;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = (new UsersExcelExport)->buildFilteredQuery($request);

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $users = $query->orderBy('uname', 'asc')->paginate($perPage)->withQueryString();

        if ($users->isEmpty() && $users->currentPage() > 1) {
            return redirect()->route('users.index', array_merge(
                $request->except('page'),
                ['page' => max(1, $users->lastPage())]
            ));
        }

        $sameUnameCounts = $this->sameUnameCountsForUsers(collect($users->items()));

        $cutoff = now()->subMonth();
        $statsRow = User::query()->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_users', [$cutoff])
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
            'new' => (int) ($statsRow->new_users ?? 0),
        ];

        // Get departments for filter dropdown
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();

        session(['users.index.last_query' => $request->query()]);

        return view('users.index', compact('users', 'stats', 'departments', 'sameUnameCounts'));
    }

    /**
     * ส่งออกรายการพนักงานเป็น Excel (.xlsx) ตามตัวกรองปัจจุบัน
     */
    public function export(Request $request): StreamedResponse
    {
        $users = (new UsersExcelExport)->buildFilteredQuery($request)->get();
        $filename = 'พนักงาน_'.now()->format('Y-m-d_His').'.xlsx';

        return (new UsersExcelExport)->download($users, $filename);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        $roles = $this->rolesAssignableByActingUser();

        return view('users.create', compact('departments', 'roles'));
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
            'role_id' => [
                'required',
                'integer',
                Rule::exists(Role::class, 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => [
                'string',
                'max:10',
                Rule::exists(Department::class, 'dep_id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'user_code' => 'nullable|string|max:20',
            'inactive' => 'boolean',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:15360',
        ], [
            'uname.required' => 'กรุณากรอกชื่อผู้ใช้',
            'department_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'department_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'role_id.required' => 'กรุณาเลือกบทบาท',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
            'avatar.image' => 'ไฟล์รูปต้องเป็นรูปภาพ',
            'avatar.mimes' => 'รองรับเฉพาะ JPEG, PNG, GIF หรือ WebP',
            'avatar.max' => 'ขนาดไฟล์ก่อนประมวลผลต้องไม่เกิน 15MB',
        ]);

        $request->merge([
            'uname' => trim((string) $request->input('uname', '')),
            'user_code' => $request->filled('user_code') ? trim((string) $request->input('user_code')) : $request->input('user_code'),
        ]);

        $role = Role::query()->whereKey((int) $request->role_id)->where('inactive', 0)->first();
        if (! $role || ! auth()->user()->canAssignWebRole($role)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['role_id' => 'คุณไม่มีสิทธิ์กำหนดบทบาทนี้']);
        }

        $depIds = $this->normalizedDepartmentIds($request);

        if ($this->userConflictsInDepartments($request, $depIds, [])) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['uname' => 'ชื่อผู้ใช้นี้มีอยู่ในแผนกที่เลือกแล้ว']);
        }

        if ($request->user_code && $this->userCodeConflictsInDepartments($request, $depIds, [])) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['user_code' => 'รหัสผู้ใช้นี้มีอยู่ในแผนกที่เลือกแล้ว']);
        }

        $primaryDep = $depIds[0] ?? '';

        DB::beginTransaction();
        try {
            $user = User::create([
                'uname' => $request->uname,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'password' => Hash::make($request->password),
                'user_level' => $primaryDep,
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'update_by' => auth()->id(),
            ]);

            $user->roles()->sync([(int) $request->role_id]);
            $user->departments()->sync($depIds);

            if ($request->hasFile('avatar')) {
                $path = app(UserAvatarProcessor::class)->storeAndOptimize($request->file('avatar'), (int) $user->id);
                $user->forceFill(['user_img' => $path])->save();
            }

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'เพิ่มผู้ใช้เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            DB::rollback();
            if (isset($user) && $user->exists) {
                app(UserAvatarProcessor::class)->deleteForUserId((int) $user->id);
            }

            report($e);

            return redirect()->back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการเพิ่มผู้ใช้: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $user->load(['department', 'departments', 'roles']);
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();

        return view('users.show', compact('user', 'departments'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $user->load(['department', 'departments', 'roles']);

        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์แก้ไขบัญชีที่มีระดับสิทธิ์สูงกว่าบัญชีของคุณ');
        }

        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        $roles = $this->rolesAssignableByActingUser();

        return view('users.edit', compact('user', 'departments', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์แก้ไขบัญชีที่มีระดับสิทธิ์สูงกว่าบัญชีของคุณ');
        }

        $request->validate([
            'uname' => 'required|string|max:50',
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:50',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
            'role_id' => [
                'required',
                'integer',
                Rule::exists(Role::class, 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => [
                'string',
                'max:10',
                Rule::exists(Department::class, 'dep_id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'user_code' => 'nullable|string|max:20',
            'inactive' => 'boolean',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:15360',
            'remove_avatar' => 'nullable|boolean',
        ], [
            'uname.required' => 'กรุณากรอกชื่อผู้ใช้',
            'department_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'department_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'role_id.required' => 'กรุณาเลือกบทบาท',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
            'avatar.image' => 'ไฟล์รูปต้องเป็นรูปภาพ',
            'avatar.mimes' => 'รองรับเฉพาะ JPEG, PNG, GIF หรือ WebP',
            'avatar.max' => 'ขนาดไฟล์ก่อนประมวลผลต้องไม่เกิน 15MB',
        ]);

        $request->merge([
            'uname' => trim((string) $request->input('uname', '')),
            'user_code' => $request->filled('user_code') ? trim((string) $request->input('user_code')) : $request->input('user_code'),
        ]);

        $role = Role::query()->whereKey((int) $request->role_id)->where('inactive', 0)->first();
        if (! $role || ! auth()->user()->canAssignWebRole($role)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['role_id' => 'คุณไม่มีสิทธิ์กำหนดบทบาทนี้']);
        }

        $depIds = $this->normalizedDepartmentIds($request);

        $user->loadMissing('departments');
        $oldDeptSorted = $this->sortedDepartmentIdSetForUser($user);
        $newDeptSorted = collect($depIds)->map(fn ($id) => (string) $id)->unique()->sort()->values()->all();
        $unameUnchanged = trim((string) $request->input('uname', '')) === trim((string) $user->uname);
        $deptsUnchanged = $oldDeptSorted === $newDeptSorted;

        $clusterNames = array_values(array_unique(array_filter([
            trim((string) $user->uname),
            trim((string) $request->input('uname', '')),
        ])));
        $excludeSamePersonIds = User::query()
            ->whereIn('uname', $clusterNames)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ((! $unameUnchanged || ! $deptsUnchanged) && $this->userConflictsInDepartments($request, $depIds, $excludeSamePersonIds)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['uname' => 'ชื่อผู้ใช้นี้มีอยู่ในแผนกที่เลือกแล้ว']);
        }

        $userCodeNew = trim((string) $request->input('user_code', ''));
        $userCodeOld = trim((string) ($user->user_code ?? ''));
        $userCodeUnchanged = $userCodeNew === $userCodeOld;

        if ((! $unameUnchanged || ! $deptsUnchanged || ! $userCodeUnchanged)
            && $userCodeNew !== ''
            && $this->userCodeConflictsInDepartments($request, $depIds, $excludeSamePersonIds)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['user_code' => 'รหัสผู้ใช้นี้มีอยู่ในแผนกที่เลือกแล้ว']);
        }

        $primaryDep = $depIds[0] ?? '';

        DB::beginTransaction();
        try {
            $userData = [
                'uname' => $request->uname,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'user_level' => $primaryDep,
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'update_by' => auth()->id(),
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            $user->roles()->sync([(int) $request->role_id]);
            $user->departments()->sync($depIds);

            $processor = app(UserAvatarProcessor::class);
            if ($request->hasFile('avatar')) {
                $processor->deleteStoredAvatar($user);
                $path = $processor->storeAndOptimize($request->file('avatar'), (int) $user->id);
                $user->forceFill(['user_img' => $path])->save();
            } elseif ($request->boolean('remove_avatar')) {
                $processor->deleteStoredAvatar($user);
                $user->forceFill(['user_img' => null])->save();
            }

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'อัปเดตข้อมูลผู้ใช้เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            DB::rollback();

            report($e);

            return redirect()->back()
                ->withInput()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            return $this->respondAfterUserMutation($request, 'error', 'คุณไม่มีสิทธิ์ลบบัญชีนี้');
        }

        try {
            $this->deleteUserRecord($user);

            return $this->respondAfterUserMutation($request, 'success', 'ลบผู้ใช้เรียบร้อยแล้ว');
        } catch (\RuntimeException $e) {
            return $this->respondAfterUserMutation($request, 'error', $e->getMessage());
        } catch (\Exception $e) {
            return $this->respondAfterUserMutation($request, 'error', 'เกิดข้อผิดพลาดในการลบผู้ใช้: '.$e->getMessage());
        }
    }

    /**
     * ระงับ / เปิดใช้งาน / ลบ พนักงานหลายรายการจากหน้ารายการ
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:suspend,activate,delete',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|exists:tb_user,id',
        ]);

        $action = $request->input('action');
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));
        $actor = auth()->user();

        $users = User::with('roles')->whereIn('id', $ids)->get()->keyBy('id');

        $processed = 0;
        $skipped = [];

        foreach ($ids as $id) {
            $user = $users->get($id);
            if (! $user) {
                $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                continue;
            }

            $label = $user->display_name;

            if (! $actor->canWebManageWebUser($user)) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่มีสิทธิ์'];

                continue;
            }

            if ($action === 'delete' && (int) $user->id === (int) $actor->id) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่สามารถลบบัญชีของตนเอง'];

                continue;
            }

            try {
                if ($action === 'suspend') {
                    if ((int) $user->inactive === 1) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ระงับอยู่แล้ว'];

                        continue;
                    }
                    $user->update(['inactive' => 1, 'update_by' => $actor->id]);
                } elseif ($action === 'activate') {
                    if ((int) $user->inactive === 0) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ใช้งานอยู่แล้ว'];

                        continue;
                    }
                    $user->update(['inactive' => 0, 'update_by' => $actor->id]);
                } else {
                    $this->deleteUserRecord($user);
                }

                $processed++;
            } catch (\RuntimeException $e) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $e->getMessage()];
            } catch (\Throwable $e) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'เกิดข้อผิดพลาด'];
            }
        }

        $actionLabels = [
            'suspend' => 'ระงับ',
            'activate' => 'เปิดใช้งาน',
            'delete' => 'ลบ',
        ];
        $verb = $actionLabels[$action] ?? $action;

        if ($processed === 0) {
            return $this->respondAfterUserMutation(
                $request,
                'error',
                "ไม่สามารถ{$verb}รายการที่เลือกได้".($skipped !== [] ? ' (ข้าม '.count($skipped).' รายการ)' : '')
            );
        }

        $message = "{$verb}สำเร็จ {$processed} รายการ";
        if ($skipped !== []) {
            $message .= ' · ข้าม '.count($skipped).' รายการ';
        }

        $response = $this->respondAfterUserMutation(
            $request,
            'success',
            $message,
            adjustPageAfterDelete: $action === 'delete'
        );
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data['processed'] = $processed;
            $data['skipped'] = $skipped;

            return response()->json($data, 200);
        }

        return $response;
    }

    /**
     * @throws \RuntimeException
     */
    protected function deleteUserRecord(User $user): void
    {
        if ($user->isAdmin() && User::countWebAdmins() <= 1) {
            throw new \RuntimeException('ไม่สามารถลบผู้ดูแลระบบคนสุดท้ายได้');
        }

        app(UserAvatarProcessor::class)->deleteForUserId((int) $user->id);
        $user->roles()->detach();
        $user->delete();
    }

    /**
     * Toggle user status
     */
    public function toggleStatus(User $user)
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เปลี่ยนสถานะบัญชีนี้',
            ], 403);
        }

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

        $users = User::with(['department', 'departments'])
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

        $sameUnameCounts = $this->sameUnameCountsForUsers($users);

        $suggestions = $users->map(function ($user) use ($sameUnameCounts) {
            $totalWithUname = (int) ($sameUnameCounts[$user->uname] ?? 1);
            $otherPositionsCount = max(0, $totalWithUname - 1);

            return [
                'name' => $user->display_name,
                'uname' => $user->uname,
                'email' => $user->email,
                'user_code' => $user->user_code,
                'phone' => $user->phone,
                'user_level' => $user->user_level,
                'status' => $user->status_text,
                'department' => $user->departments->isNotEmpty()
                    ? $user->departments->pluck('dep_name')->implode('、')
                    : ($user->department ? $user->department->dep_name : 'ไม่ระบุแผนก'),
                'other_positions_count' => $otherPositionsCount,
                'url' => route('users.show', $user->id)
            ];
        });

        return response()->json($suggestions);
    }

    /**
     * @return list<string>
     */
    protected function sortedDepartmentIdSetForUser(User $user): array
    {
        $user->loadMissing('departments');
        $ids = $user->departments->pluck('dep_id')->map(fn ($d) => (string) $d)->unique()->sort()->values()->all();

        if ($ids === [] && $user->user_level !== null && trim((string) $user->user_level) !== '') {
            return [(string) trim((string) $user->user_level)];
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    protected function normalizedDepartmentIds(Request $request): array
    {
        $raw = (array) $request->input('department_ids', []);

        return array_values(array_unique(array_filter(array_map(static function ($id) {
            if ($id === null || $id === '') {
                return null;
            }

            return (string) $id;
        }, $raw))));
    }

    /**
     * ชื่อผู้ใช้ซ้ำกับแผนกทับซ้อน — ยกเว้น id ใน $excludeUserIds (ใช้ตอนแก้ไข: ทุก record ที่ uname เดียวกัน = พนักงานคนเดียวกัน)
     *
     * @param  list<string>  $depIds
     * @param  list<int>  $excludeUserIds
     */
    protected function userConflictsInDepartments(Request $request, array $depIds, array $excludeUserIds = []): ?User
    {
        if ($depIds === []) {
            return null;
        }

        $uname = trim((string) $request->input('uname', ''));
        $tbl = (new User)->getTable();

        $query = User::query()->where($tbl.'.uname', $uname);

        if ($excludeUserIds !== []) {
            $query->whereNotIn($tbl.'.id', array_map('intval', $excludeUserIds));
        }

        $query->where(function ($w) use ($depIds, $tbl) {
            $w->whereIn($tbl.'.user_level', $depIds)
                ->orWhereExists(function ($sub) use ($depIds, $tbl) {
                    $sub->selectRaw('1')
                        ->from('tb_user_department')
                        ->whereColumn('tb_user_department.user_id', $tbl.'.id')
                        ->whereIn('tb_user_department.dep_id', $depIds);
                });
        });

        return $query->first();
    }

    /**
     * @param  list<string>  $depIds
     * @param  list<int>  $excludeUserIds
     */
    protected function userCodeConflictsInDepartments(Request $request, array $depIds, array $excludeUserIds = []): ?User
    {
        if ($depIds === []) {
            return null;
        }

        $userCode = trim((string) $request->input('user_code', ''));
        if ($userCode === '') {
            return null;
        }

        $tbl = (new User)->getTable();

        $query = User::query()->where($tbl.'.user_code', $userCode);

        if ($excludeUserIds !== []) {
            $query->whereNotIn($tbl.'.id', array_map('intval', $excludeUserIds));
        }

        $query->where(function ($w) use ($depIds, $tbl) {
            $w->whereIn($tbl.'.user_level', $depIds)
                ->orWhereExists(function ($sub) use ($depIds, $tbl) {
                    $sub->selectRaw('1')
                        ->from('tb_user_department')
                        ->whereColumn('tb_user_department.user_id', $tbl.'.id')
                        ->whereIn('tb_user_department.dep_id', $depIds);
                });
        });

        return $query->first();
    }

    /**
     * บทบาทที่ผู้ใช้ปัจจุบันสามารถมอบให้ผู้อื่นได้
     *
     * @return \Illuminate\Support\Collection<int, Role>
     */
    protected function rolesAssignableByActingUser()
    {
        $actor = auth()->user();
        $roles = Role::where('inactive', 0)->orderBy('name')->get();

        if (! $actor) {
            return collect();
        }

        if ($actor->isAdmin()) {
            return $roles;
        }

        return $roles->filter(fn (Role $role) => $actor->canAssignWebRole($role))->values();
    }

    /**
     * นับจำนวนแถวต่อ uname ทั้งระบบ — ใช้แทน query ใน loop หน้า users (ลด N+1)
     *
     * @param  Collection<int, User>  $users
     * @return array<string, int>
     */
    protected function sameUnameCountsForUsers(Collection $users): array
    {
        $unames = $users->pluck('uname')->map(fn ($u) => trim((string) $u))->filter()->unique()->values();
        if ($unames->isEmpty()) {
            return [];
        }

        return User::query()
            ->whereIn('uname', $unames->all())
            ->selectRaw('uname, COUNT(*) as cnt')
            ->groupBy('uname')
            ->pluck('cnt', 'uname')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    protected function respondAfterUserMutation(
        Request $request,
        string $flashKey,
        string $message,
        ?bool $adjustPageAfterDelete = null
    ): RedirectResponse|JsonResponse {
        $adjustPage = $adjustPageAfterDelete ?? ($flashKey === 'success');
        $redirectUrl = $this->buildUsersIndexRedirectUrl($request, adjustPageAfterDelete: $adjustPage);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $flashKey === 'success',
                'message' => $message,
                'redirect' => $redirectUrl,
            ], $flashKey === 'success' ? 200 : 422);
        }

        return redirect()->to($redirectUrl)->with($flashKey, $message);
    }

    /**
     * กลับหน้ารายการพนักงาน พร้อมคง page / filter
     */
    protected function redirectToUsersIndex(string $flashKey, string $message): RedirectResponse
    {
        return redirect()->to(
            $this->buildUsersIndexRedirectUrl(request(), adjustPageAfterDelete: $flashKey === 'success')
        )->with($flashKey, $message);
    }

    /**
     * @return array<string, mixed>
     */
    protected function usersIndexListParams(Request $request): array
    {
        $params = array_filter(
            $request->only(['page', 'per_page', 'search', 'status', 'department']),
            static fn ($value) => $value !== null && $value !== ''
        );

        if ($params === []) {
            $saved = session('users.index.last_query', []);
            if (is_array($saved)) {
                $params = array_filter(
                    array_intersect_key($saved, array_flip(['page', 'per_page', 'search', 'status', 'department'])),
                    static fn ($value) => $value !== null && $value !== ''
                );
            }
        }

        return $params;
    }

    protected function buildUsersIndexRedirectUrl(Request $request, bool $adjustPageAfterDelete = false): string
    {
        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeUsersIndexReturnUrl($returnTo)) {
            if (! $adjustPageAfterDelete) {
                return $returnTo;
            }

            $parsed = parse_url($returnTo);
            $query = [];
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $query);
            }
            $params = $this->adjustUsersIndexPageParams($query);

            return route('users.index', $params);
        }

        $params = $this->usersIndexListParams($request);
        if ($adjustPageAfterDelete) {
            $params = $this->adjustUsersIndexPageParams($params);
        }

        return route('users.index', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function adjustUsersIndexPageParams(array $params): array
    {
        $page = (int) ($params['page'] ?? 1);
        if ($page <= 1) {
            return $params;
        }

        $perPage = (int) ($params['per_page'] ?? 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $query = User::query();
        if (! empty($params['search'])) {
            $search = $params['search'];
            $query->where(function ($q) use ($search) {
                $q->where('uname', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('user_code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }
        if (! empty($params['status'])) {
            if ($params['status'] === 'active') {
                $query->where('inactive', 0);
            } elseif ($params['status'] === 'inactive') {
                $query->where('inactive', 1);
            }
        }
        if (! empty($params['department'])) {
            $dep = $params['department'];
            $query->where(function ($q) use ($dep) {
                $q->where('user_level', $dep)
                    ->orWhereHas('departments', function ($q2) use ($dep) {
                        $q2->where('tb_department.dep_id', $dep);
                    });
            });
        }

        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            $params['page'] = $lastPage;
        }

        return $params;
    }

    protected function isSafeUsersIndexReturnUrl(string $url): bool
    {
        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        if (isset($parsed['host'])) {
            $allowedHosts = array_filter([
                parse_url((string) config('app.url'), PHP_URL_HOST),
                request()->getHost(),
            ]);
            if (! in_array($parsed['host'], $allowedHosts, true)) {
                return false;
            }
        }

        $path = rtrim($parsed['path'] ?? '', '/') ?: '/';
        $indexPath = rtrim(parse_url(route('users.index', [], false), PHP_URL_PATH) ?: '/users', '/');

        return $path === $indexPath;
    }
}