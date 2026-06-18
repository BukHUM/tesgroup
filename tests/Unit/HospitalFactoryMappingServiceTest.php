<?php

namespace Tests\Unit;

use App\Services\HospitalFactoryMappingService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalFactoryMappingServiceTest extends TestCase
{
    #[Test]
    public function primary_source_labels_are_thai(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame('ตั้งค่าในโรงพยาบาล', $service->primarySourceLabel('hospital_default'));
        $this->assertSame('สัญญา', $service->primarySourceLabel('contract'));
        $this->assertSame('แผนขนส่ง', $service->primarySourceLabel('plan'));
        $this->assertSame('ประวัติรายการล่าสุด', $service->primarySourceLabel('transaction'));
        $this->assertSame('สายงาน/ภูมิภาค', $service->primarySourceLabel('route'));
        $this->assertSame('ไม่ระบุ', $service->primarySourceLabel('none'));
    }

    #[Test]
    public function export_headers_have_twelve_columns(): void
    {
        $headers = app(HospitalFactoryMappingService::class)->exportHeaders();

        $this->assertCount(12, $headers);
        $this->assertSame('โรงกำจัด (สัญญา)', $headers[5]);
    }

    #[Test]
    public function format_factory_list_returns_dash_when_empty(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame('—', $service->formatFactoryList([], collect()));
        $this->assertSame([], $service->factoryLabels([], collect()));
    }

    #[Test]
    public function primary_display_by_hospitals_returns_empty_for_empty_collection(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame([], $service->primaryDisplayByHospitals(collect()));
    }
}
