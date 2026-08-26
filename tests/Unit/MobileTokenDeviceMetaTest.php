<?php

namespace Tests\Unit;

use App\Support\MobileTokenDeviceMeta;
use PHPUnit\Framework\TestCase;

class MobileTokenDeviceMetaTest extends TestCase
{
    public function test_from_login_input_normalizes_android_fields(): void
    {
        $meta = MobileTokenDeviceMeta::fromLoginInput([
            'device_platform' => 'Android',
            'os_version' => '8.1.0',
            'os_sdk' => '27',
            'device_model' => 'Pixel 2',
            'app_version' => '1.0.1',
        ]);

        $this->assertSame('android', $meta['device_platform']);
        $this->assertSame('8.1.0', $meta['os_version']);
        $this->assertSame(27, $meta['os_sdk']);
        $this->assertSame('Pixel 2', $meta['device_model']);
        $this->assertSame('Google', $meta['device_brand']);
        $this->assertNull($meta['device_id']);
        $this->assertSame('1.0.1 (2)', $meta['app_version']);
    }

    public function test_from_login_input_appends_build_number(): void
    {
        $meta = MobileTokenDeviceMeta::fromLoginInput([
            'app_version' => '1.0.1',
            'app_build' => '2',
        ]);

        $this->assertSame('1.0.1 (2)', $meta['app_version']);
    }

    public function test_from_login_input_keeps_play_console_label(): void
    {
        $meta = MobileTokenDeviceMeta::fromLoginInput([
            'app_version' => '1.0.1 (2)',
            'app_build' => '2',
        ]);

        $this->assertSame('1.0.1 (2)', $meta['app_version']);
    }

    public function test_from_client_payload_uses_release_and_sdk_int(): void
    {
        $meta = MobileTokenDeviceMeta::fromClientPayload([
            'platform' => 'android',
            'brand' => 'OPPO',
            'model' => 'CPH2725',
            'sdk_int' => 36,
            'release' => '16',
            'android_id' => 'a1b2c3d4e5f67890',
        ], '1.0.1');

        $this->assertSame('android', $meta['device_platform']);
        $this->assertSame('16', $meta['os_version']);
        $this->assertSame(36, $meta['os_sdk']);
        $this->assertSame('CPH2725', $meta['device_model']);
        $this->assertSame('OPPO', $meta['device_brand']);
        $this->assertSame('A1B2C3D4E5F67890', $meta['device_id']);
        $this->assertSame('1.0.1 (2)', $meta['app_version']);
    }

    public function test_normalize_app_version_matches_play_console(): void
    {
        $this->assertSame('1.0.1 (2)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.1'));
        $this->assertSame('1.0.0 (1)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.0'));
        $this->assertSame('1.0.1 (2)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.1 (2)'));
        $this->assertSame('1.0.2 (5)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.2'));
        $this->assertSame('1.0.2 (5)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.2', '5'));
        $this->assertSame('1.0.2 (4)', MobileTokenDeviceMeta::normalizeAppVersion('1.0.2', '4'));
    }

    public function test_from_login_input_uses_explicit_brand(): void
    {
        $meta = MobileTokenDeviceMeta::fromLoginInput([
            'device_platform' => 'android',
            'device_model' => 'SM-A546E',
            'device_brand' => 'samsung',
            'device_id' => 'a1b2c3d4e5f67890',
        ]);

        $this->assertSame('Samsung', $meta['device_brand']);
        $this->assertSame('SM-A546E', $meta['device_model']);
        $this->assertSame('A1B2C3D4E5F67890', $meta['device_id']);
    }

    public function test_display_label_formats_android_and_ios(): void
    {
        $this->assertSame(
            'Android 16 (API 36)',
            MobileTokenDeviceMeta::displayLabel('android', '16', 36)
        );
        $this->assertSame(
            'Android 8.1.0',
            MobileTokenDeviceMeta::displayLabel('android', '8.1.0', null)
        );
        $this->assertSame(
            'iOS 17.4',
            MobileTokenDeviceMeta::displayLabel('ios', '17.4', null)
        );
        $this->assertSame('—', MobileTokenDeviceMeta::displayLabel(null, null, null));
    }
}
