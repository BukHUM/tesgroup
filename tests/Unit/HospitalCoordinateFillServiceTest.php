<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Services\GooglePlacesSearchService;
use App\Services\HospitalCoordinateFillService;
use Tests\TestCase;

class HospitalCoordinateFillServiceTest extends TestCase
{
    public function test_builds_search_query_with_thailand_suffix(): void
    {
        $hospital = new Hospital([
            'hospital_name' => 'รพ.ตัวอย่าง',
            'note' => 'ถ.สุขุมวิท กรุงเทพ',
        ]);

        $service = new HospitalCoordinateFillService(new GooglePlacesSearchService);
        $query = $service->buildSearchQuery($hospital);

        $this->assertStringContainsString('รพ.ตัวอย่าง', $query);
        $this->assertStringContainsString('ประเทศไทย', $query);
    }

    public function test_thailand_bounds(): void
    {
        $service = new HospitalCoordinateFillService(new GooglePlacesSearchService);

        $this->assertTrue($service->isWithinThailand('13.7563', '100.5018'));
        $this->assertFalse($service->isWithinThailand('35.6762', '139.6503'));
    }

    public function test_address_from_search_row_prefers_secondary(): void
    {
        $service = new HospitalCoordinateFillService(new GooglePlacesSearchService);

        $this->assertSame(
            '123 ถนนสุขุมวิท กรุงเทพฯ',
            $service->addressFromSearchRow([
                'label' => 'รพ.ตัวอย่าง',
                'secondary' => '123 ถนนสุขุมวิท กรุงเทพฯ',
            ])
        );

        $this->assertSame(
            'ถนนสุขุมวิท, กรุงเทพ, ประเทศไทย',
            $service->addressFromSearchRow([
                'label' => 'ถนนสุขุมวิท, กรุงเทพ, ประเทศไทย',
                'secondary' => null,
            ])
        );
    }
}
