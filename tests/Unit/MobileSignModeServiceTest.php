<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Services\AppSettingService;
use App\Services\Mobile\MobileSignModeService;
use Tests\TestCase;

class MobileSignModeServiceTest extends TestCase
{
    public function test_normalize_mode_falls_back_to_defaults(): void
    {
        $service = app(MobileSignModeService::class);

        $this->assertSame('signature', $service->normalizeMode('invalid', 'tes'));
        $this->assertSame('pin', $service->normalizeMode('invalid', 'customer'));
        $this->assertSame('signature', $service->normalizeMode('invalid', 'fac'));
    }

    public function test_normalize_mode_rejects_pin_for_tes_and_fac(): void
    {
        $service = app(MobileSignModeService::class);

        $this->assertSame('signature', $service->normalizeMode('pin', 'tes'));
        $this->assertSame('signature', $service->normalizeMode('pin', 'fac'));
    }

    public function test_is_auto_sign_image_detects_placeholder(): void
    {
        $service = app(MobileSignModeService::class);

        $this->assertTrue($service->isAutoSignImage(MobileSignModeService::AUTO_SIGN_IMAGE_PLACEHOLDER));
        $this->assertFalse($service->isAutoSignImage('iVBORw0KGgo='));
    }

    public function test_config_defaults_include_sign_mode_keys(): void
    {
        $defaults = (array) config('mobile.defaults', []);

        $this->assertSame('signature', $defaults['mobile_sign_mode_tes'] ?? null);
        $this->assertSame('pin', $defaults['mobile_sign_mode_customer'] ?? null);
        $this->assertSame('signature', $defaults['mobile_sign_mode_fac'] ?? null);
    }

    public function test_customer_mode_for_hospital_inherits_global_when_null(): void
    {
        $settings = $this->createMock(AppSettingService::class);
        $settings->method('get')->willReturn('signature');
        $service = new MobileSignModeService($settings);
        $hospital = new Hospital(['customer_sign_mode' => null]);

        $this->assertSame('signature', $service->customerModeForHospital($hospital));
    }

    public function test_customer_mode_for_hospital_overrides_global(): void
    {
        $service = app(MobileSignModeService::class);
        $hospital = new Hospital(['customer_sign_mode' => 'signature']);

        $this->assertSame('signature', $service->customerModeForHospital($hospital));
    }

    public function test_customer_mode_for_hospital_treats_inherit_as_global(): void
    {
        $settings = $this->createMock(AppSettingService::class);
        $settings->method('get')->willReturn('none');
        $service = new MobileSignModeService($settings);
        $hospital = new Hospital(['customer_sign_mode' => MobileSignModeService::MODE_INHERIT]);

        $this->assertSame('none', $service->customerModeForHospital($hospital));
    }
}
