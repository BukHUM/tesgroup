<?php

namespace App\Services\Dashboard;

use App\Models\Dashboard;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardRoleAssignmentService
{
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
        $default = $role->dashboards()->wherePivot('is_default', true)->first();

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

        $sync = [];
        foreach ($validIds as $id) {
            $sync[$id] = ['is_default' => $id === $defaultId];
        }

        $role->dashboards()->sync($sync);
    }
}
