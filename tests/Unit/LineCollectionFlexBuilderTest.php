<?php

namespace Tests\Unit;

use App\Support\LineCollectionFlexBuilder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LineCollectionFlexBuilderTest extends TestCase
{
    #[Test]
    public function departure_includes_track_button_and_bubble(): void
    {
        $flex = LineCollectionFlexBuilder::departure(
            'รพ.ทดสอบ',
            'TX-001',
            'https://example.com/track/abc',
        );

        $this->assertNotSame('', $flex['altText']);
        $this->assertStringContainsString('รพ.ทดสอบ', $flex['altText']);
        $this->assertSame('bubble', $flex['contents']['type']);
        $this->assertArrayHasKey('header', $flex['contents']);
        $this->assertArrayHasKey('body', $flex['contents']);
        $this->assertSame('uri', $flex['contents']['footer']['contents'][0]['action']['type']);
        $this->assertSame('https://example.com/track/abc', $flex['contents']['footer']['contents'][0]['action']['uri']);
        $this->assertSame('ติดตามตำแหน่ง', $flex['contents']['footer']['contents'][0]['action']['label']);
    }

    #[Test]
    public function near_arrival_omits_button_when_track_url_empty(): void
    {
        $flex = LineCollectionFlexBuilder::nearArrival('รพ.A', 'TX-2', 2.5, '');

        $this->assertStringContainsString('2.5', $flex['altText']);
        $this->assertArrayNotHasKey('footer', $flex['contents']);
    }

    #[Test]
    public function hospital_checkout_has_survey_button(): void
    {
        $flex = LineCollectionFlexBuilder::hospitalCheckOut(
            'รพ.B',
            'TX-3',
            'https://example.com/survey/tok',
        );

        $this->assertSame('ประเมินบริการ', $flex['contents']['footer']['contents'][0]['action']['label']);
        $this->assertSame('https://example.com/survey/tok', $flex['contents']['footer']['contents'][0]['action']['uri']);
    }

    #[Test]
    public function awaiting_confirm_has_portal_button(): void
    {
        $flex = LineCollectionFlexBuilder::awaitingCustomerConfirm(
            'รพ.C',
            'TX-4',
            'https://example.com/portal/transactions/4',
        );

        $this->assertSame('เปิดพอร์ทัล', $flex['contents']['footer']['contents'][0]['action']['label']);
        $this->assertStringContainsString('รอลูกค้ายืนยัน', $flex['altText']);
    }

    #[Test]
    public function customer_confirmed_has_no_footer(): void
    {
        $flex = LineCollectionFlexBuilder::customerConfirmed('รพ.D', 'TX-5');

        $this->assertArrayNotHasKey('footer', $flex['contents']);
        $this->assertStringContainsString('ยืนยันน้ำหนัก', $flex['altText']);
    }

    #[Test]
    public function backlog_resolution_renders_rows_and_portal(): void
    {
        $flex = LineCollectionFlexBuilder::backlogResolution(
            'รพ.E',
            'TX-6',
            [
                ['label' => 'วันเดิม', 'value' => '01/01/2026'],
                ['label' => 'การดำเนินการ', 'value' => 'เลื่อน'],
            ],
            'https://example.com/portal/transactions/6',
        );

        $this->assertSame('bubble', $flex['contents']['type']);
        $this->assertStringContainsString('แจ้งจัดการงานเก็บขน', $flex['altText']);
        $bodyTexts = array_column($flex['contents']['body']['contents'], 'text');
        $this->assertContains('วันเดิม: 01/01/2026', $bodyTexts);
        $this->assertSame('เปิดพอร์ทัล', $flex['contents']['footer']['contents'][0]['action']['label']);
    }

    #[Test]
    public function hospital_check_in_payload_is_valid(): void
    {
        $flex = LineCollectionFlexBuilder::hospitalCheckIn('รพ.F', 'TX-7');

        $this->assertSame('bubble', $flex['contents']['type']);
        $this->assertNotSame('', $flex['altText']);
        $this->assertArrayNotHasKey('footer', $flex['contents']);
    }
}
