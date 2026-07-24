<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\Dashboard\DashboardRoleAssignmentService;
use App\Services\Mobile\MobileCheckinGateService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\ApplicationLogRetentionService;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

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

    public function update(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_filter(array_keys($tabs), fn ($key) => ! empty($tabs[$key]['form']));
        $tab = $this->resolveTab((string) $request->input('_tab', ''), $tabKeys);

        if (! in_array($tab, $tabKeys, true)) {
            abort(422, 'แท็บตั้งค่าไม่ถูกต้อง');
        }

        if ($tab === 'home') {
            return $this->updateHomeTab($request, $tabs);
        }

        $limits = (array) config('mobile.limits', []);

        Validator::make($request->all(), match ($tab) {
            'demo' => [
                'mobile_demo_mode_enabled' => ['nullable', 'boolean'],
                'mobile_demo_bypass_gps' => ['nullable', 'boolean'],
                'mobile_demo_bypass_proximity' => ['nullable', 'boolean'],
                'mobile_demo_bypass_checkin_gate' => ['nullable', 'boolean'],
                'mobile_demo_bypass_backlog_gate' => ['nullable', 'boolean'],
                'mobile_demo_bypass_scheduled_due_gate' => ['nullable', 'boolean'],
                'mobile_demo_bypass_work_route_scope' => ['nullable', 'boolean'],
                'mobile_demo_bypass_hardware_scan' => ['nullable', 'boolean'],
                'mobile_demo_bypass_manual_weight' => ['nullable', 'boolean'],
                'mobile_demo_bypass_departure_prereqs' => ['nullable', 'boolean'],
                'mobile_demo_bypass_tank_qr' => ['nullable', 'boolean'],
                'mobile_demo_force_sign_modes_none' => ['nullable', 'boolean'],
                'mobile_demo_bypass_end_day_equipment' => ['nullable', 'boolean'],
                'mobile_show_environment_banner' => ['nullable', 'boolean'],
                'mobile_environment_banner_text' => ['nullable', 'string', 'max:'.($limits['mobile_environment_banner_text']['max'] ?? 120)],
            ],
            'rules' => [
                'mobile_require_gps' => ['nullable', 'boolean'],
                'mobile_block_today_when_backlog_pending' => ['nullable', 'boolean'],
                'mobile_block_today_when_scheduled_due_pending' => ['nullable', 'boolean'],
                'mobile_skip_hospital_tank_qr_check' => ['nullable', 'boolean'],
                'mobile_require_prev_day_tank_on_truck' => ['nullable', 'boolean'],
                'mobile_allow_cross_route_equipment' => ['nullable', 'boolean'],
                'mobile_allow_outside_factory_checkin' => ['nullable', 'boolean'],
                'mobile_show_all_start_work_factories' => ['nullable', 'boolean'],
                'mobile_checkin_prepare_factory_selector_enabled' => ['nullable', 'boolean'],
                'mobile_require_equipment_return_before_end_day' => ['nullable', 'boolean'],
                'mobile_require_employee_before_departure' => ['nullable', 'boolean'],
                'mobile_require_car_before_departure' => ['nullable', 'boolean'],
                'mobile_require_equipment_before_departure' => ['nullable', 'boolean'],
                'mobile_require_tank_on_truck_before_departure' => ['nullable', 'boolean'],
                'mobile_factory_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_factory_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_factory_checkin_radius_km']['max'] ?? 50)],
                'mobile_hospital_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_hospital_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_hospital_checkin_radius_km']['max'] ?? 50)],
                'mobile_checkin_gate_mode' => ['nullable', 'string', Rule::in([
                    MobileCheckinGateService::MODE_FIRST_CHECKIN_TODAY,
                    MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS,
                ])],
                'mobile_checkin_stale_hours' => ['nullable', 'integer', 'min:'.($limits['mobile_checkin_stale_hours']['min'] ?? 1), 'max:'.($limits['mobile_checkin_stale_hours']['max'] ?? 168)],
                'mobile_factory_ops_require_employee_checkin' => ['nullable', 'boolean'],
                'mobile_maintenance_enabled' => ['nullable', 'boolean'],
                'mobile_maintenance_message' => ['nullable', 'string', 'max:'.($limits['mobile_maintenance_message']['max'] ?? 500)],
                'mobile_login_emergency_enabled' => ['nullable', 'boolean'],
                'mobile_client_logging_enabled' => ['nullable', 'boolean'],
                'mobile_sign_mode_tes' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.tes', []))],
                'mobile_sign_mode_customer' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.customer', []))],
                'mobile_sign_mode_fac' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.fac', []))],
            ],
            default => ['_tab' => ['required', Rule::in($tabKeys)]],
        })->validate();

        $this->config->saveFromFormTab($request->all(), $tab);

        $tabLabel = $tabs[$tab]['label'] ?? $tab;

        return redirect()
            ->route('settings.mobile.index', ['tab' => $tab])
            ->with('success', 'บันทึกแท็บ «'.$tabLabel.'» เรียบร้อยแล้ว');
    }

    private function updateHomeTab(Request $request, array $tabs): RedirectResponse
    {
        $limits = (array) config('mobile.limits', []);

        Validator::make($request->all(), [
            'mobile_menu_collection_enabled' => ['nullable', 'boolean'],
            'mobile_menu_factory_enabled' => ['nullable', 'boolean'],
            'mobile_menu_checkin_prepare_enabled' => ['nullable', 'boolean'],
            'mobile_menu_tank_change_enabled' => ['nullable', 'boolean'],
            'mobile_menu_first_weight_enabled' => ['nullable', 'boolean'],
            'mobile_menu_factory_visit_enabled' => ['nullable', 'boolean'],
            'mobile_menu_end_of_day_enabled' => ['nullable', 'boolean'],
            'mobile_home_employee_profile_enabled' => ['nullable', 'boolean'],
            'role_id' => ['nullable', 'integer', 'min:1', Rule::exists('tb_roles', 'id')->where('inactive', 0)],
        ])->validate();

        $this->config->saveFromFormTab($request->all(), 'home');

        $roleId = (int) $request->input('role_id', 0);
        $redirectParams = ['tab' => 'home'];

        if ($roleId > 0) {
            $role = Role::query()->findOrFail($roleId);
            $this->roleLayouts->saveMobileLayoutForRole($role, $request->all());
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
