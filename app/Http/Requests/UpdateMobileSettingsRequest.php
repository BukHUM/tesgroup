<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Mobile\MobileCheckinGateService;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMobileSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasAnyWebPermission(['mobile_settings', 'maintenance', 'settings']);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return match ($this->formTab()) {
            'demo' => $this->demoRules(),
            'rules' => $this->rulesTabRules(),
            'home' => $this->homeRules(),
            default => [
                '_tab' => ['required', Rule::in($this->formTabKeys())],
            ],
        };
    }

    /**
     * Resolved writable settings tab (aliases applied).
     */
    public function formTab(): string
    {
        $tab = (string) $this->input('_tab', '');
        $aliases = (array) config('mobile.settings_tab_aliases', []);

        if (isset($aliases[$tab])) {
            $tab = (string) $aliases[$tab];
        }

        $keys = $this->formTabKeys();

        return in_array($tab, $keys, true) ? $tab : '';
    }

    /**
     * @return list<string>
     */
    public function formTabKeys(): array
    {
        $tabs = (array) config('mobile.settings_tabs', []);

        return array_values(array_filter(
            array_keys($tabs),
            static fn ($key) => ! empty($tabs[$key]['form'])
        ));
    }

    /** @return array<string, mixed> */
    private function demoRules(): array
    {
        $limits = (array) config('mobile.limits', []);

        return [
            'mobile_demo_mode_enabled' => ['nullable', 'boolean'],
            'mobile_demo_bypass_gps' => ['nullable', 'boolean'],
            'mobile_demo_bypass_proximity' => ['nullable', 'boolean'],
            'mobile_demo_bypass_checkin_gate' => ['nullable', 'boolean'],
            'mobile_demo_bypass_backlog_gate' => ['nullable', 'boolean'],
            'mobile_demo_bypass_scheduled_due_gate' => ['nullable', 'boolean'],
            'mobile_demo_bypass_hardware_scan' => ['nullable', 'boolean'],
            'mobile_demo_bypass_manual_weight' => ['nullable', 'boolean'],
            'mobile_demo_bypass_departure_prereqs' => ['nullable', 'boolean'],
            'mobile_demo_bypass_tank_qr' => ['nullable', 'boolean'],
            'mobile_demo_force_sign_modes_none' => ['nullable', 'boolean'],
            'mobile_demo_bypass_end_day_equipment' => ['nullable', 'boolean'],
            'mobile_show_environment_banner' => ['nullable', 'boolean'],
            'mobile_environment_banner_text' => ['nullable', 'string', 'max:'.($limits['mobile_environment_banner_text']['max'] ?? 120)],
        ];
    }

    /** @return array<string, mixed> */
    private function rulesTabRules(): array
    {
        $limits = (array) config('mobile.limits', []);

        return [
            'mobile_require_gps' => ['nullable', 'boolean'],
            'mobile_block_today_when_backlog_pending' => ['nullable', 'boolean'],
            'mobile_block_today_when_scheduled_due_pending' => ['nullable', 'boolean'],
            'mobile_skip_hospital_tank_qr_check' => ['nullable', 'boolean'],
            'mobile_require_prev_day_tank_on_truck' => ['nullable', 'boolean'],
            'mobile_allow_cross_route_equipment' => ['nullable', 'boolean'],
            'mobile_allow_outside_factory_checkin' => ['nullable', 'boolean'],
            'mobile_allow_outside_hospital_checkin' => ['nullable', 'boolean'],
            'mobile_show_all_start_work_factories' => ['nullable', 'boolean'],
            'mobile_checkin_prepare_factory_selector_enabled' => ['nullable', 'boolean'],
            'mobile_require_employee_before_departure' => ['nullable', 'boolean'],
            'mobile_require_car_before_departure' => ['nullable', 'boolean'],
            'mobile_require_equipment_before_departure' => ['nullable', 'boolean'],
            'mobile_require_tank_on_truck_before_departure' => ['nullable', 'boolean'],
            'mobile_factory_checkin_radius_km' => [
                'nullable',
                'numeric',
                'min:'.($limits['mobile_factory_checkin_radius_km']['min'] ?? 0.1),
                'max:'.($limits['mobile_factory_checkin_radius_km']['max'] ?? 50),
            ],
            'mobile_hospital_checkin_radius_km' => [
                'nullable',
                'numeric',
                'min:'.($limits['mobile_hospital_checkin_radius_km']['min'] ?? 0.1),
                'max:'.($limits['mobile_hospital_checkin_radius_km']['max'] ?? 50),
            ],
            'mobile_checkin_gate_mode' => ['nullable', 'string', Rule::in([
                MobileCheckinGateService::MODE_FIRST_CHECKIN_TODAY,
                MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS,
            ])],
            'mobile_checkin_stale_hours' => [
                'nullable',
                'integer',
                'min:'.($limits['mobile_checkin_stale_hours']['min'] ?? 1),
                'max:'.($limits['mobile_checkin_stale_hours']['max'] ?? 168),
            ],
            'mobile_factory_ops_require_employee_checkin' => ['nullable', 'boolean'],
            'mobile_maintenance_enabled' => ['nullable', 'boolean'],
            'mobile_maintenance_message' => ['nullable', 'string', 'max:'.($limits['mobile_maintenance_message']['max'] ?? 500)],
            'mobile_login_emergency_enabled' => ['nullable', 'boolean'],
            'mobile_client_logging_enabled' => ['nullable', 'boolean'],
            'mobile_sign_mode_tes' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.tes', []))],
            'mobile_sign_mode_customer' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.customer', []))],
            'mobile_sign_mode_fac' => ['nullable', 'string', Rule::in(config('mobile.sign_modes.fac', []))],
        ];
    }

    /** @return array<string, mixed> */
    private function homeRules(): array
    {
        $rules = [
            'mobile_menu_collection_enabled' => ['nullable', 'boolean'],
            'mobile_menu_factory_enabled' => ['nullable', 'boolean'],
            'mobile_menu_checkin_prepare_enabled' => ['nullable', 'boolean'],
            'mobile_menu_tank_change_enabled' => ['nullable', 'boolean'],
            'mobile_menu_first_weight_enabled' => ['nullable', 'boolean'],
            'mobile_menu_factory_visit_enabled' => ['nullable', 'boolean'],
            'mobile_menu_end_of_day_enabled' => ['nullable', 'boolean'],
            'mobile_home_employee_profile_enabled' => ['nullable', 'boolean'],
            'role_id' => ['nullable', 'integer', 'min:1', Rule::exists('tb_roles', 'id')->where('inactive', 0)],
            'mobile_widgets' => ['nullable', 'array'],
            'mobile_widgets.*' => ['string', Rule::in(MobileHomeLayoutDefinition::WIDGET_KEYS)],
            'mobile_menus' => ['nullable', 'array'],
        ];

        foreach (MobileHomeLayoutDefinition::MENU_KEYS as $menuKey) {
            $rules['mobile_menus.'.$menuKey] = ['nullable'];
        }

        return $rules;
    }
}
