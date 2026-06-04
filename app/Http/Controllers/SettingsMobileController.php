<?php

namespace App\Http\Controllers;

use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SettingsMobileController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
    ) {}

    public function index(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_keys($tabs);
        $tab = in_array($request->query('tab'), $tabKeys, true)
            ? (string) $request->query('tab')
            : 'overview';

        return view('settings.mobile', [
            'values' => $this->config->formValues(),
            'tabs' => $tabs,
            'tab' => $tab,
        ]);
    }

    public function update(Request $request)
    {
        $tabs = (array) config('mobile.settings_tabs', []);
        $tabKeys = array_filter(array_keys($tabs), fn ($key) => ! empty($tabs[$key]['form']));
        $tab = (string) $request->input('_tab', '');

        if (! in_array($tab, $tabKeys, true)) {
            abort(422, 'แท็บตั้งค่าไม่ถูกต้อง');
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
                'mobile_hospital_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_hospital_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_hospital_checkin_radius_km']['max'] ?? 50)],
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
}
