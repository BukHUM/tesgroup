<?php

namespace Tests\Unit;

use App\Support\DeviceBrand;
use PHPUnit\Framework\TestCase;

class DeviceBrandTest extends TestCase
{
    public function test_normalizes_known_brands(): void
    {
        $this->assertSame('Samsung', DeviceBrand::normalize('samsung'));
        $this->assertSame('OPPO', DeviceBrand::normalize('OPPO'));
        $this->assertSame('Google', DeviceBrand::normalize('google'));
        $this->assertNull(DeviceBrand::normalize('unknown'));
        $this->assertNull(DeviceBrand::normalize(''));
    }

    public function test_infers_brand_from_model(): void
    {
        $this->assertSame('Samsung', DeviceBrand::inferFromModel('SM-A546E'));
        $this->assertSame('Google', DeviceBrand::inferFromModel('Pixel 2'));
        $this->assertSame('OPPO', DeviceBrand::inferFromModel('CPH2725'));
        $this->assertSame('realme', DeviceBrand::inferFromModel('RMX3840'));
        $this->assertSame('Apple', DeviceBrand::inferFromModel('iPhone15,2'));
        $this->assertSame('Xiaomi', DeviceBrand::inferFromModel('23127PN0CG'));
        $this->assertSame('Xiaomi', DeviceBrand::inferFromText('โน้ตเครื่อง Xiaomi 14'));
        $this->assertNull(DeviceBrand::inferFromModel(''));
    }

    public function test_from_login_input_prefers_explicit_brand(): void
    {
        $this->assertSame('Xiaomi', DeviceBrand::fromLoginInput([
            'brand' => 'xiaomi',
            'device_model' => 'CPH2725',
        ]));
    }
}
