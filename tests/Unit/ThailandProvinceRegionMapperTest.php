<?php

namespace Tests\Unit;

use App\Support\ThailandProvinceRegionMapper;
use Tests\TestCase;

class ThailandProvinceRegionMapperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ThailandProvinceRegionMapper::resetCache();
    }

    public function test_maps_rayong_to_east(): void
    {
        $this->assertSame('EAST', ThailandProvinceRegionMapper::regionCodeForProvince('ระยอง'));
    }

    public function test_maps_bangkok_aliases(): void
    {
        $this->assertSame('BANGKOK', ThailandProvinceRegionMapper::regionCodeForProvince('กทม'));
        $this->assertSame('BANGKOK', ThailandProvinceRegionMapper::regionCodeForProvince('กรุงเทพมหานคร'));
    }

    public function test_extracts_province_from_note_text(): void
    {
        $province = ThailandProvinceRegionMapper::extractProvinceFromText(
            '123 ถ.สุขุมวิท อ.เมือง จังหวัดชลบุรี 20000'
        );

        $this->assertSame('ชลบุรี', $province);
        $this->assertSame('EAST', ThailandProvinceRegionMapper::regionCodeForProvince($province));
    }
}
