<?php

namespace App\Services\Dashboard;

use App\Models\Dashboard;
use App\Models\Role;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardRoleAssignmentService
{
    /** @var array<int, Dashboard|null> */
    private array $defaultDashboardCache = [];

    /**
     * @return array<int, Dashboard>
     */
    public function dashboardsForForm(): array
    {
        return Dashboard::query()->active()->orderBy('sort_order')->orderBy('name')->get()->all();
    }

    /**
     * @return list<int>
     */
    public function selectedIds(Role $role): array
    {
        return $role->dashboards()->pluck('tb_dashboards.id')->map(fn ($id) => (int) $id)->all();
    }

    public function defaultId(Role $role): ?int
    {
        $default = $this->defaultDashboardForRole($role);

        return $default ? (int) $default->id : null;
    }

    public function syncFromRequest(Role $role, Request $request): void
    {
        $ids = array_values(array_unique(array_map(
            'intval',
            $request->input('dashboard_ids', [])
        )));
        $ids = array_filter($ids, fn (int $id) => $id > 0);

        $defaultId = (int) $request->input('dashboard_default_id', 0);

        if ($ids === []) {
            $fallback = Dashboard::query()->active()->where('code', Dashboard::CODE_DEFAULT)->first();
            if ($fallback) {
                $role->dashboards()->sync([$fallback->id => ['is_default' => true]]);
            } else {
                $role->dashboards()->detach();
            }

            return;
        }

        $validIds = Dashboard::query()->active()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($validIds) !== count($ids)) {
            throw ValidationException::withMessages([
                'dashboard_ids' => 'มีแดชบอร์ดที่เลือกไม่ถูกต้อง',
            ]);
        }

        if ($defaultId > 0 && ! in_array($defaultId, $validIds, true)) {
            throw ValidationException::withMessages([
                'dashboard_default_id' => 'แดชบอร์ดหลักต้องอยู่ในรายการที่เลือก',
            ]);
        }

        if ($defaultId < 1) {
            $defaultId = $validIds[0];
        }

        $existing = $role->dashboards()->get()->keyBy('id');

        $sync = [];
        foreach ($validIds as $id) {
            $entry = ['is_default' => $id === $defaultId];
            if ($existing->has($id) && ! empty($existing[$id]->pivot->mobile_layout_json)) {
                $entry['mobile_layout_json'] = $existing[$id]->pivot->mobile_layout_json;
            }
            $sync[$id] = $entry;
        }

        $role->dashboards()->sync($sync);
    }

    /**
     * @return array{widgets: list<string>, menus: array<string, bool>, dashboard: ?Dashboard}
     */
    public function mobileLayoutContextForRole(Role $role): array
    {
        $layout = $this->mobileLayoutForForm($role);

        return [
            'widgets' => $layout['widgets'],
            'menus' => $layout['menus'],
            'dashboard' => $layout['dashboard'],
        ];
    }

    public function saveMobileLayoutForRole(Role $role, array $input): void
    {
        $defaultId = $this->defaultId($role);
        if ($defaultId === null) {
            $first = $role->dashboards()->orderBy('tb_dashboards.sort_order')->first();
            $defaultId = $first ? (int) $first->id : null;
        }

        if ($defaultId === null) {
            throw ValidationException::withMessages([
                'role_id' => 'บทบาทนี้ยังไม่ได้มอบแดชบอร์ด — กำหนดที่เมนู ผู้ใช้และสิทธิ์ → บทบาท',
            ]);
        }

        $layout = MobileHomeLayoutDefinition::fromFormInput($input);
        $encoded = json_encode($layout, JSON_UNESCAPED_UNICODE);

        if (! $role->dashboards()->where('tb_dashboards.id', $defaultId)->exists()) {
            throw ValidationException::withMessages([
                'role_id' => 'แดชบอร์ดหลักของบทบาทไม่ถูกต้อง',
            ]);
        }

        $role->dashboards()->updateExistingPivot($defaultId, [
            'mobile_layout_json' => $encoded,
        ]);
    }

    /**
     * @return array{widgets: list<string>, menus: array<string, bool>, dashboard: ?Dashboard}
     */
    public function mobileLayoutForForm(Role $role): array
    {
        $defaultDashboard = $this->defaultDashboardForRole($role);

        if ($defaultDashboard === null) {
            return array_merge(MobileHomeLayoutDefinition::fallback(), ['dashboard' => null]);
        }

        $pivotJson = $defaultDashboard->pivot->mobile_layout_json ?? null;
        if (! empty($pivotJson)) {
            $decoded = is_string($pivotJson) ? json_decode($pivotJson, true) : $pivotJson;

            return array_merge(
                MobileHomeLayoutDefinition::normalize($decoded, $defaultDashboard->code),
                ['dashboard' => $defaultDashboard],
            );
        }

        $resolver = app(\App\Services\Mobile\MobileHomeLayoutResolver::class);

        return array_merge(
            $resolver->layoutFromDashboard($defaultDashboard),
            ['dashboard' => $defaultDashboard],
        );
    }

    private function defaultDashboardForRole(Role $role): ?Dashboard
    {
        $roleId = (int) $role->id;
        if (! array_key_exists($roleId, $this->defaultDashboardCache)) {
            $this->defaultDashboardCache[$roleId] = $role->dashboards()
                ->wherePivot('is_default', true)
                ->first()
                ?? $role->dashboards()->orderBy('tb_dashboards.sort_order')->first();
        }

        return $this->defaultDashboardCache[$roleId];
    }
}
