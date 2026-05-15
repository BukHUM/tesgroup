<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->withCount('users')
            ->orderByDesc('hierarchy_level')
            ->orderBy('name')
            ->paginate(20);

        return view('roles.index', compact('roles'));
    }

    /**
     * รายชื่อผู้ใช้ที่ผูกกับบทบาทนี้
     */
    public function members(Role $role): View
    {
        $users = $role->users()
            ->with(['department', 'departments', 'roles'])
            ->orderBy('uname')
            ->get();

        return view('roles.members', compact('role', 'users'));
    }

    public function create(): View
    {
        $definitions = config('web_permissions.definitions', []);

        return view('roles.create', compact('definitions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->validateRole($request);

        $role = Role::create([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'hierarchy_level' => (int) $request->input('hierarchy_level', config('role_hierarchy.default_new_role_level', 1000)),
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'permissions' => $request->input('permissions', []),
            'web_permissions' => $this->normalizeWebPermissions($request, null),
            'allow_web_login' => $request->boolean('allow_web_login'),
            'allow_mobile_login' => $request->boolean('allow_mobile_login'),
        ]);

        return redirect()->route('roles.index')
            ->with('success', 'สร้างบทบาท "'.$role->name.'" เรียบร้อยแล้ว');
    }

    public function edit(Role $role): View
    {
        $definitions = config('web_permissions.definitions', []);

        return view('roles.edit', compact('role', 'definitions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->validateRole($request, $role->id);

        $role->update([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'hierarchy_level' => (int) $request->input('hierarchy_level', $role->hierarchy_level ?? 0),
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'permissions' => $request->input('permissions', []),
            'web_permissions' => $this->normalizeWebPermissions($request, $role),
            'allow_web_login' => $request->boolean('allow_web_login'),
            'allow_mobile_login' => $request->boolean('allow_mobile_login'),
        ]);

        return redirect()->route('roles.index')
            ->with('success', 'อัปเดตบทบาท "'.$role->name.'" เรียบร้อยแล้ว');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            return redirect()->route('roles.index')
                ->with('error', 'ไม่สามารถลบบทบาทที่ยังมีผู้ใช้ผูกอยู่ได้');
        }

        if ($role->name === 'Admin') {
            return redirect()->route('roles.index')
                ->with('error', 'ไม่สามารถลบบทบาท Admin ได้');
        }

        $name = $role->name;
        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', 'ลบบทบาท "'.$name.'" เรียบร้อยแล้ว');
    }

    private function validateRole(Request $request, ?int $ignoreId = null): void
    {
        $unique = Rule::unique('tb_roles', 'name');
        if ($ignoreId !== null) {
            $unique = $unique->ignore($ignoreId);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:100', $unique],
            'description' => ['nullable', 'string', 'max:255'],
            'hierarchy_level' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'inactive' => ['nullable', 'boolean'],
            'allow_web_login' => ['nullable', 'boolean'],
            'allow_mobile_login' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'กรุณากรอกชื่อบทบาท',
            'name.unique' => 'ชื่อบทบาทนี้มีในระบบแล้ว',
            'hierarchy_level.required' => 'กรุณาระบุระดับสิทธิ์ (ลำดับชั้น)',
        ]);
    }

    /**
     * @return array<string, true|mixed>
     */
    private function normalizeWebPermissions(Request $request, ?Role $preserveExtraFrom): array
    {
        $allowedKeys = array_keys(config('web_permissions.definitions', []));
        $input = $request->input('web_permissions', []);
        $out = [];
        foreach ($allowedKeys as $key) {
            if (! empty($input[$key])) {
                $out[$key] = true;
            }
        }
        if ($preserveExtraFrom !== null) {
            $old = $preserveExtraFrom->web_permissions ?? [];
            foreach ($old as $k => $v) {
                if (! in_array($k, $allowedKeys, true)) {
                    $out[$k] = $v;
                }
            }
        }

        return $out;
    }
}
