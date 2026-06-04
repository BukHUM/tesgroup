<?php

namespace App\Http\Controllers;

use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SettingsMobileController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
    ) {}

    public function index()
    {
        return view('settings.mobile', [
            'values' => $this->config->formValues(),
        ]);
    }

    public function update(Request $request)
    {
        $limits = (array) config('mobile.limits', []);

        Validator::make($request->all(), [
            'mobile_demo_mode_enabled' => ['nullable', 'boolean'],
            'mobile_demo_bypass_gps' => ['nullable', 'boolean'],
            'mobile_demo_bypass_proximity' => ['nullable', 'boolean'],
            'mobile_demo_bypass_checkin_gate' => ['nullable', 'boolean'],
            'mobile_demo_bypass_work_route_scope' => ['nullable', 'boolean'],
            'mobile_show_environment_banner' => ['nullable', 'boolean'],
            'mobile_environment_banner_text' => ['nullable', 'string', 'max:'.($limits['mobile_environment_banner_text']['max'] ?? 120)],
            'mobile_require_gps' => ['nullable', 'boolean'],
            'mobile_hospital_checkin_radius_km' => ['nullable', 'numeric', 'min:'.($limits['mobile_hospital_checkin_radius_km']['min'] ?? 0.1), 'max:'.($limits['mobile_hospital_checkin_radius_km']['max'] ?? 50)],
            'mobile_checkin_stale_hours' => ['nullable', 'integer', 'min:'.($limits['mobile_checkin_stale_hours']['min'] ?? 1), 'max:'.($limits['mobile_checkin_stale_hours']['max'] ?? 168)],
            'mobile_maintenance_enabled' => ['nullable', 'boolean'],
            'mobile_maintenance_message' => ['nullable', 'string', 'max:'.($limits['mobile_maintenance_message']['max'] ?? 500)],
            'mobile_menu_collection_enabled' => ['nullable', 'boolean'],
            'mobile_menu_factory_enabled' => ['nullable', 'boolean'],
            'mobile_menu_checkin_prepare_enabled' => ['nullable', 'boolean'],
            'mobile_menu_tank_change_enabled' => ['nullable', 'boolean'],
            'mobile_menu_first_weight_enabled' => ['nullable', 'boolean'],
        ])->validate();

        $this->config->saveFromForm($request->all());

        return redirect()
            ->route('settings.mobile.index')
            ->with('success', 'บันทึกการตั้งค่าแอปมือถือเรียบร้อยแล้ว');
    }
}
