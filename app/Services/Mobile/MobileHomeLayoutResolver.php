<?php

namespace App\Services\Mobile;

use App\Models\Dashboard;
use App\Models\User;
use App\Services\Dashboard\DashboardAccessResolver;
use App\Support\MobileHomeLayoutDefinition;

class MobileHomeLayoutResolver
{
    public function __construct(
        private readonly DashboardAccessResolver $dashboardAccess,
    ) {}

    /**
     * @return array{code: string, name: string, widgets: list<string>, menus: array<string, bool>}
     */
    public function resolveForUser(User $user): array
    {
        $dashboard = $this->dashboardAccess->resolveActive($user);

        if ($dashboard === null) {
            return $this->payloadFromPreset(Dashboard::CODE_DEFAULT, 'แดชบอร์ดทั่วไป');
        }

        $preset = $this->layoutFromDashboard($dashboard);
        $merged = [
            'widgets' => [],
            'menus' => array_fill_keys(MobileHomeLayoutDefinition::MENU_KEYS, false),
        ];

        $user->loadMissing('roles');
        $activeRoles = $user->roles->filter(fn ($role) => (int) $role->inactive === 0);

        if ($activeRoles->isEmpty()) {
            $merged = $preset;
        } else {
            foreach ($activeRoles as $role) {
                $pivot = $role->dashboards()
                    ->where('tb_dashboards.id', $dashboard->id)
                    ->first()
                    ?->pivot;

                $roleLayout = $preset;
                if ($pivot !== null && ! empty($pivot->mobile_layout_json)) {
                    $roleLayout = MobileHomeLayoutDefinition::normalize(
                        json_decode((string) $pivot->mobile_layout_json, true),
                        $dashboard->code,
                    );
                }

                $merged = MobileHomeLayoutDefinition::mergeUnion($merged, $roleLayout);
            }
        }

        return [
            'code' => $dashboard->code,
            'name' => $dashboard->name,
            'widgets' => $merged['widgets'],
            'menus' => $merged['menus'],
        ];
    }

    /**
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public function layoutFromDashboard(Dashboard $dashboard): array
    {
        $raw = $dashboard->mobile_layout_json;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = is_array($raw) ? $raw : null;
        }

        return MobileHomeLayoutDefinition::normalize($decoded, $dashboard->code);
    }

    /**
     * @return array{code: string, name: string, widgets: list<string>, menus: array<string, bool>}
     */
    private function payloadFromPreset(string $code, string $name): array
    {
        $layout = MobileHomeLayoutDefinition::presetForCode($code);

        return [
            'code' => $code,
            'name' => $name,
            'widgets' => $layout['widgets'],
            'menus' => $layout['menus'],
        ];
    }
}
