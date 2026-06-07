<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Role;
use App\Services\Dashboard\DashboardRoleAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoleController extends Controller
{
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    public function __construct(
        private readonly DashboardRoleAssignmentService $dashboardRoles,
    ) {}

    private const LIST_QUERY_KEYS = ['page', 'per_page'];

    private const LIST_SESSION_KEY = 'roles.index.last_query';

    public function index(Request $request): View
    {
        $query = $this->buildRoleIndexQuery($request);
        $perPage = $this->resolvePerPage($request, 20);

        $roles = $query->paginate($perPage)->withQueryString();

        $this->rememberListQuery($request, self::LIST_SESSION_KEY);
        if ($redirect = $this->redirectIfListPageEmpty($roles, $request, 'roles.index')) {
            return $redirect;
        }

        return view('roles.index', compact('roles'));
    }

    public function export(Request $request): StreamedResponse
    {
        $items = $this->buildRoleIndexQuery($request)->get();
        $rows = $items->values()->map(fn (Role $role, int $i) => [
            $i + 1,
            $role->id,
            $role->name,
            $role->description ?? '',
            (int) $role->hierarchy_level,
            (int) $role->users_count,
            ($role->allow_web_login ?? true) ? 'ได้' : 'ไม่ได้',
            ($role->allow_mobile_login ?? true) ? 'ได้' : 'ไม่ได้',
            (int) $role->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'ID', 'ชื่อบทบาท', 'คำอธิบาย', 'ระดับสิทธิ์', 'จำนวนผู้ใช้', 'เข้าเว็บ', 'เข้าแอป', 'สถานะ'],
            $rows,
            'บทบาท_'.now()->format('Y-m-d_His').'.xlsx',
            'บทบาท'
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        return $this->respondListBulkAction(
            $request,
            Role::class,
            'roles.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            fn (Role $role) => $this->deleteRoleRecord($role)
        );
    }

    private function buildRoleIndexQuery(Request $request): Builder
    {
        return Role::query()
            ->withCount('users')
            ->orderByDesc('hierarchy_level')
            ->orderBy('name');
    }

    private function deleteRoleRecord(Role $role): void
    {
        if ($role->name === 'Admin') {
            throw new \RuntimeException('ไม่สามารถลบบทบาท Admin ได้');
        }

        if ($role->users()->exists()) {
            throw new \RuntimeException('ยังมีผู้ใช้ผูกกับบทบาทนี้');
        }

        $role->delete();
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
        return view('roles.create', $this->webPermissionFormData());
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

        $this->dashboardRoles->syncFromRequest($role, $request);

        return redirect()->to(route('roles.index', [], false))
            ->with('success', 'สร้างบทบาท "'.$role->name.'" เรียบร้อยแล้ว');
    }

    public function edit(Role $role): View
    {
        return view('roles.edit', array_merge(['role' => $role], $this->webPermissionFormData($role)));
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

        $this->dashboardRoles->syncFromRequest($role, $request);

        return redirect()->to(route('roles.index', [], false))
            ->with('success', 'อัปเดตบทบาท "'.$role->name.'" เรียบร้อยแล้ว');
    }

    public function destroy(Request $request, Role $role): RedirectResponse|JsonResponse
    {
        $name = $role->name;

        try {
            $this->deleteRoleRecord($role);
        } catch (\RuntimeException $e) {
            return $this->respondAfterListMutation(
                $request,
                'roles.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                $e->getMessage()
            );
        }

        return $this->respondAfterListMutation(
            $request,
            'roles.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            'ลบบทบาท "'.$name.'" เรียบร้อยแล้ว'
        );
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
     * @return array{definitions: array<string, array<string, string>>, permissionGroups: array<string, array<string, mixed>>}
     */
    private function webPermissionFormData(?Role $role = null): array
    {
        return [
            'definitions' => config('web_permissions.definitions', []),
            'permissionGroups' => config('web_permissions.groups', []),
            'dashboardOptions' => $this->dashboardRoles->dashboardsForForm(),
            'selectedDashboardIds' => $role ? $this->dashboardRoles->selectedIds($role) : [],
            'defaultDashboardId' => $role ? $this->dashboardRoles->defaultId($role) : null,
        ];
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
