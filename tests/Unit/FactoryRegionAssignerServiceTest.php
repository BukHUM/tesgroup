<?php

namespace Tests\Unit;

use App\Models\Factory;
use App\Services\HospitalRegionAssignerService;
use Tests\TestCase;

class FactoryRegionAssignerServiceTest extends TestCase
{
    public function test_resolve_for_factory_from_address_text(): void
    {
        $factory = new Factory([
            'full_name' => 'โรงกำจัดมูลฝอย จ.เชียงใหม่',
            'shot_name' => 'CM-FAC',
            'address' => '',
            'note' => '',
            'factory_code' => 'CM01',
            'latitude' => null,
            'longitude' => null,
        ]);

        $service = app(HospitalRegionAssignerService::class);
        $match = $service->resolveForFactory($factory);

        $this->assertNotNull($match);
        $this->assertSame('NORTH', $match['region_code']);
        $this->assertSame('เชียงใหม่', $match['province']);
        $this->assertSame('catalog', $match['source']);
    }

    public function test_resolve_from_text_finds_bangkok(): void
    {
        $service = app(HospitalRegionAssignerService::class);
        $match = $service->resolveFromText('บริษัท ตัวอย่าง จังหวัดกรุงเทพมหานคร');

        $this->assertNotNull($match);
        $this->assertSame('BANGKOK', $match['region_code']);
    }
}
