<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMobileSettingsRequest;
use App\Models\Role;
use App\Services\ApplicationLogRetentionService;
use App\Services\Dashboard\DashboardRoleAssignmentService;
use App\Services\Mobile\MobileCheckinGateService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsMobileController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
        private readonly DashboardRoleAssignmentService $roleLayouts,
        private readonly ApplicationLogRetentionService $appLogRetention,
    ) {}

    public function index(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_keys($tabs);
        $requestedTab = (string) $request->query('tab', 'overview');
        $tab = $this->resolveTab($requestedTab, $tabKeys);

        if ($tab !== $requestedTab && $requestedTab !== '') {
            return redirect()->route('settings.mobile.index', array_filter([
                'tab' => $tab,
                'role_id' => $request->query('role_id'),
            ]));
        }

        $values = $this->config->formValues();

        $viewData = [
            'values' => $values,
            'tabs' => $tabs,
            'tab' => $tab,
            'settingsDeviations' => $this->settingsDeviations($values),
        ];

        if ($tab === 'home') {
            $viewData = array_merge($viewData, $this->homeRolesViewData($request));
        }

        if ($tab === 'rules') {
            $viewData['appLogRetentionDays'] = $this->appLogRetention->currentDays();
            $viewData['appLogRetentionOptions'] = $this->appLogRetention->allowedDays();
        }

        return view('settings.mobile', $viewData);
    }

    public function update(UpdateMobileSettingsRequest $request): RedirectResponse
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tab = $request->formTab();

        if ($tab === '') {
            abort(422, 'แท็บตั้งค่าไม่ถูกต้อง');
        }

        if ($tab === 'home') {
            return $this->updateHomeTab($request, $tabs);
        }

        $this->config->saveFromFormTab($request->validated(), $tab);

        $tabLabel = $tabs[$tab]['label'] ?? $tab;

        return redirect()
            ->route('settings.mobile.index', ['tab' => $tab])
            ->with('success', 'บันทึกแท็บ «'.$tabLabel.'» เรียบร้อยแล้ว');
    }

    private function updateHomeTab(UpdateMobileSettingsRequest $request, array $tabs): RedirectResponse
    {
        $validated = $request->validated();
        $this->config->saveFromFormTab($validated, 'home');

        $roleId = (int) ($validated['role_id'] ?? $request->input('role_id', 0));
        $redirectParams = ['tab' => 'home'];

        if ($roleId > 0) {
            $role = Role::query()->findOrFail($roleId);
            $this->roleLayouts->saveMobileLayoutForRole($role, $validated);
            $redirectParams['role_id'] = $role->id;
        }

        $tabLabel = $tabs['home']['label'] ?? 'หน้าแรก & เมนู';
        $message = $roleId > 0
            ? 'บันทึกแท็บ «'.$tabLabel.'» และหน้า Home ของบทบาท «'.$role->name.'» เรียบร้อยแล้ว'
            : 'บันทึกแท็บ «'.$tabLabel.'» เรียบร้อยแล้ว';

        return redirect()
            ->route('settings.mobile.index', $redirectParams)
            ->with('success', $message);
    }

    /**
     * @param  list<string>  $validTabKeys
     */
    private function resolveTab(string $tab, array $validTabKeys): string
    {
        $aliases = (array) config('mobile.settings_tab_aliases', []);

        if (isset($aliases[$tab])) {
            $tab = (string) $aliases[$tab];
        }

        return in_array($tab, $validTabKeys, true) ? $tab : 'overview';
    }

    /**
     * @return array<string, mixed>
     */
    private function homeRolesViewData(Request $request): array
    {
        $roles = Role::query()
            ->where('inactive', 0)
            ->orderByDesc('hierarchy_level')
            ->orderBy('name')
            ->get();

        $roleId = (int) $request->query('role_id', 0);
        if ($roleId < 1 && $roles->isNotEmpty()) {
            $roleId = (int) $roles->first()->id;
        }

        $selectedRole = $roles->firstWhere('id', $roleId);
        $layoutContext = $selectedRole
            ? $this->roleLayouts->mobileLayoutContextForRole($selectedRole)
            : [
                'widgets' => MobileHomeLayoutDefinition::fallback()['widgets'],
                'menus' => MobileHomeLayoutDefinition::fallback()['menus'],
                'dashboard' => null,
            ];

        return [
            'homeRoles' => $roles,
            'selectedRoleId' => $selectedRole ? (int) $selectedRole->id : 0,
            'selectedRole' => $selectedRole,
            'mobileLayout' => [
                'widgets' => $layoutContext['widgets'],
                'menus' => $layoutContext['menus'],
            ],
            'mobileDashboard' => $layoutContext['dashboard'],
            'mobileMenuKeys' => MobileHomeLayoutDefinition::MENU_KEYS,
            'mobileWidgetKeys' => MobileHomeLayoutDefinition::WIDGET_KEYS,
            'mobileMenuLabels' => (array) config('mobile.home_layout.menu_labels', []),
            'mobileWidgetLabels' => (array) config('mobile.home_layout.widget_labels', []),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<array{key: string, label: string, current: string, default: string, tab: string}>
     */
    private function settingsDeviations(array $values): array
    {
        $defaults = (array) config('mobile.defaults', []);
        $labels = (array) config('mobile.settings_labels', []);
        $deviations = [];

        foreach ($defaults as $key => $default) {
            if (! str_starts_with($key, 'mobile_')) {
                continue;
            }

            $current = (string) ($values[$key] ?? $default);
            $defaultStr = (string) $default;

            if ($current === $defaultStr) {
                continue;
            }

            $tab = match (true) {
                str_starts_with($key, 'mobile_demo_') || $key === 'mobile_show_environment_banner' || $key === 'mobile_environment_banner_text' => 'demo',
                str_starts_with($key, 'mobile_menu_') || $key === 'mobile_home_employee_profile_enabled' => 'home',
                default => 'rules',
            };

            $deviations[] = [
                'key' => $key,
                'label' => $labels[$key] ?? $key,
                'current' => $this->formatSettingDisplay($key, $current),
                'default' => $this->formatSettingDisplay($key, $defaultStr),
                'tab' => $tab,
            ];
        }

        return $deviations;
    }

    private function formatSettingDisplay(string $key, string $value): string
    {
        if ($key === 'mobile_checkin_gate_mode') {
            return $value === MobileCheckinGateService::MODE_FIRST_CHECKIN_TODAY
                ? 'เริ่มวันใหม่'
                : 'ตามการใช้งานล่าสุด';
        }

        if (in_array($value, ['0', '1'], true)) {
            return $value === '1' ? 'เปิด' : 'ปิด';
        }

        return $value;
    }
}
