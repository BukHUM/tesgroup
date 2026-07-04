<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\Dashboard\DashboardRoleAssignmentService;
use App\Services\Mobile\MobileCheckinGateService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SettingsMobileController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
        private readonly DashboardRoleAssignmentService $roleLayouts,
    ) {}

    public function index(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_keys($tabs);
        $tab = in_array($request->query('tab'), $tabKeys, true)
            ? (string) $request->query('tab')
            : 'overview';

        $viewData = [
            'values' => $this->config->formValues(),
            'tabs' => $tabs,
            'tab' => $tab,
        ];

        if ($tab === 'home_roles') {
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

            $viewData = array_merge($viewData, [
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
            ]);
        }

        return view('settings.mobile', $viewData);
    }

    public function update(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_filter(array_keys($tabs), fn ($key) => ! empty($tabs[$key]['form']));
        $tab = (string) $request->input('_tab', '');

        if (! in_array($tab, $tabKeys, true)) {
            abort(422, 'แท็บตั้งค่าไม่ถูกต้อง');
        }

        if ($tab === 'home_roles') {
            return $this->updateHomeRolesTab($request, $tabs);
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
                'mobile_show_environment_banner' => ['nullable', 'boolean'],
                'mobile_environment_banner_text' => ['nullable', 'string', 'max:'.($limits['mobile_environment_banner_text']['max'] ?? 120)],
            ],
            'field' => [
                'mobile_require_gps' => ['nullable', 'boolean'],
                'mobile_block_today_when_backlog_pending' => ['nullable', 'boolean'],
                'mobile_block_today_when_scheduled_due_pending' => ['nullable', 'boolean'],
                'mobile_allow_outside_factory_checkin' => ['nullable', 'boolean'],
                'mobile_show_all_start_work_factories' => ['nullable', 'boolean'],
                'mobile_checkin_prepare_factory_selector_enabled' => ['nullable', 'boolean'],
                'mobile_require_equipment_return_before_end_day' => ['nullable', 'boolean'],
                'mobile_factory_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_factory_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_factory_checkin_radius_km']['max'] ?? 50)],
                'mobile_hospital_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_hospital_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_hospital_checkin_radius_km']['max'] ?? 50)],
                'mobile_checkin_gate_mode' => ['nullable', 'string', Rule::in([
                    MobileCheckinGateService::MODE_FIRST_CHECKIN_TODAY,
                    MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS,
                ])],
                'mobile_checkin_stale_hours' => ['nullable', 'integer', 'min:'.($limits['mobile_checkin_stale_hours']['min'] ?? 1), 'max:'.($limits['mobile_checkin_stale_hours']['max'] ?? 168)],
            ],
            'maintenance' => [
                'mobile_maintenance_enabled' => ['nullable', 'boolean'],
                'mobile_maintenance_message' => ['nullable', 'string', 'max:'.($limits['mobile_maintenance_message']['max'] ?? 500)],
            ],
            'menus' => [
                'mobile_menu_collection_enabled' => ['nullable', 'boolean'],
                'mobile_menu_factory_enabled' => ['nullable', 'boolean'],
                'mobile_menu_checkin_prepare_enabled' => ['nullable', 'boolean'],
                'mobile_menu_tank_change_enabled' => ['nullable', 'boolean'],
                'mobile_menu_first_weight_enabled' => ['nullable', 'boolean'],
                'mobile_home_employee_profile_enabled' => ['nullable', 'boolean'],
            ],
            default => ['_tab' => ['required', Rule::in($tabKeys)]],
        })->validate();

        $this->config->saveFromFormTab($request->all(), $tab);

        $tabLabel = $tabs[$tab]['label'] ?? $tab;

        return redirect()
            ->route('settings.mobile.index', ['tab' => $tab])
            ->with('success', 'บันทึกแท็บ «'.$tabLabel.'» เรียบร้อยแล้ว');
    }

    private function updateHomeRolesTab(Request $request, array $tabs)
    {
        $validated = Validator::make($request->all(), [
            'role_id' => ['required', 'integer', 'min:1', Rule::exists('tb_roles', 'id')->where('inactive', 0)],
        ])->validate();

        $role = Role::query()->findOrFail((int) $validated['role_id']);
        $this->roleLayouts->saveMobileLayoutForRole($role, $request->all());
        $this->config->touchConfigVersion();

        $tabLabel = $tabs['home_roles']['label'] ?? 'Home ตามบทบาท';

        return redirect()
            ->route('settings.mobile.index', [
                'tab' => 'home_roles',
                'role_id' => $role->id,
            ])
            ->with('success', 'บันทึกหน้า Home สำหรับบทบาท «'.$role->name.'» เรียบร้อยแล้ว');
    }
}
