<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateMobileSettingsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateMobileSettingsRequestTest extends TestCase
{
    public function test_form_tab_keys_only_include_writable_tabs(): void
    {
        $request = UpdateMobileSettingsRequest::create('/settings/mobile', 'POST', ['_tab' => 'rules']);
        $request->setContainer($this->app);

        $keys = $request->formTabKeys();

        $this->assertContains('rules', $keys);
        $this->assertContains('home', $keys);
        $this->assertContains('demo', $keys);
        $this->assertNotContains('overview', $keys);
    }

    public function test_form_tab_resolves_aliases(): void
    {
        $request = UpdateMobileSettingsRequest::create('/settings/mobile', 'POST', ['_tab' => 'menus']);
        $request->setContainer($this->app);

        $this->assertSame('home', $request->formTab());
    }

    public function test_demo_banner_text_rejects_overlong_value(): void
    {
        $request = UpdateMobileSettingsRequest::create('/settings/mobile', 'POST', [
            '_tab' => 'demo',
            'mobile_environment_banner_text' => str_repeat('x', 200),
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('mobile_environment_banner_text', $validator->errors()->toArray());
    }

    public function test_rules_tab_rejects_out_of_range_radius(): void
    {
        $request = UpdateMobileSettingsRequest::create('/settings/mobile', 'POST', [
            '_tab' => 'rules',
            'mobile_factory_checkin_radius_km' => 999,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('mobile_factory_checkin_radius_km', $validator->errors()->toArray());
    }

    public function test_rules_tab_accepts_valid_payload(): void
    {
        $request = UpdateMobileSettingsRequest::create('/settings/mobile', 'POST', [
            '_tab' => 'rules',
            'mobile_require_gps' => '1',
            'mobile_factory_checkin_radius_km' => 1.5,
            'mobile_checkin_gate_mode' => 'first_checkin_today',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }
}
