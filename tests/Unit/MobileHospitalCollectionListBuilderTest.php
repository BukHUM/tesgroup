<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileHospitalCollectionListBuilder;
use Carbon\Carbon;
use Tests\TestCase;

class MobileHospitalCollectionListBuilderTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_splits_scheduled_and_today_and_sorts_by_list_group(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00')); // Wednesday = ISO 3

        $dayJson = json_encode([
            'enabled' => true,
            'slots' => [['from' => '09:00', 'to' => '10:00']],
        ]);

        $rows = [
            (object) [
                'id' => 1,
                'doc_date' => '2026-06-03',
                'hospital_name' => 'Today only',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => null,
            ],
            (object) [
                'id' => 2,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'Scheduled overdue',
                'hospt_lat' => '13.75',
                'host_long' => '100.51',
                'collection_day_json' => $dayJson,
            ],
        ];

        $builder = new MobileHospitalCollectionListBuilder;
        $out = $builder->build($rows, 13.74, 100.49);

        $this->assertCount(2, $out);
        $this->assertSame('today', $out[0]->list_group);
        $this->assertSame('1', (string) $out[0]->id);
        $this->assertSame('scheduled', $out[1]->list_group);
        $this->assertSame('2', (string) $out[1]->id);
        $this->assertStringContainsString('09:00', $out[1]->schedule_time_label);
        $this->assertTrue($out[1]->scheduled_due);
        $this->assertTrue($out[1]->pending_backlog);
        $this->assertFalse($out[0]->scheduled_due ?? false);
        $this->assertFalse($out[0]->pending_backlog ?? false);
    }

    public function test_excludes_future_doc_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $rows = [
            (object) [
                'id' => 9,
                'doc_date' => '2027-01-01',
                'hospital_name' => 'Future',
                'hospt_lat' => '0',
                'host_long' => '0',
                'collection_day_json' => null,
            ],
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);

        $this->assertCount(0, $out);
    }

    public function test_doc_date_today_goes_to_today_group_not_scheduled(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $dayJson = json_encode([
            'enabled' => true,
            'slots' => [['from' => '09:00', 'to' => '10:00']],
        ]);

        $rows = [
            (object) [
                'id' => 5,
                'doc_date' => '2026-06-03',
                'hospital_name' => 'Today with schedule',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => $dayJson,
            ],
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);

        $this->assertCount(1, $out);
        $this->assertSame('today', $out[0]->list_group);
    }

    public function test_overdue_row_without_schedule_json_still_listed_as_scheduled(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $rows = [
            (object) [
                'id' => 8,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'SQL already filtered',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => null,
            ],
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);

        $this->assertCount(1, $out);
        $this->assertSame('scheduled', $out[0]->list_group);
        $this->assertFalse($out[0]->scheduled_due);
        $this->assertTrue($out[0]->pending_backlog);
    }

    /**
     * งานย้อนหลังที่เช็คเอาท์แล้วยังต้องอยู่ในรายการ แต่ไม่ใช่งานค้างอีก
     */
    public function test_started_backlog_row_is_listed_without_backlog_flags(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $dayJson = json_encode([
            'enabled' => true,
            'slots' => [['from' => '09:00', 'to' => '10:00']],
        ]);

        $rows = [
            (object) [
                'id' => 11,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'Checked out backlog',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => $dayJson,
                'departure_started_at' => '2026-06-01 08:10:00',
                'checked_in_at' => '2026-06-01 09:20:00',
                'hospital_checked_out_at' => '2026-06-01 10:05:00',
            ],
            (object) [
                'id' => 12,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'Untouched backlog',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => $dayJson,
                'departure_started_at' => null,
                'checked_in_at' => null,
                'hospital_checked_out_at' => null,
            ],
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);

        $this->assertCount(2, $out);
        // งานค้างที่เริ่มแล้วต้องมาก่อนงานค้างที่ยังไม่เริ่ม (กันโดน pagination ตัด)
        $this->assertSame('11', (string) $out[0]->id);
        $this->assertSame('12', (string) $out[1]->id);

        $byId = [];
        foreach ($out as $item) {
            $byId[(string) $item->id] = $item;
        }

        $this->assertArrayHasKey('11', $byId);
        $this->assertFalse($byId['11']->pending_backlog);
        $this->assertFalse($byId['11']->scheduled_due);

        $this->assertTrue($byId['12']->pending_backlog);
        $this->assertTrue($byId['12']->scheduled_due);
    }

    public function test_started_backlog_is_ordered_before_untouched_backlog_even_with_today_rows(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $rows = [];
        for ($i = 1; $i <= 5; $i++) {
            $rows[] = (object) [
                'id' => 100 + $i,
                'doc_date' => '2026-05-20',
                'hospital_name' => "Backlog $i",
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => null,
            ];
        }
        $rows[] = (object) [
            'id' => 50,
            'doc_date' => '2026-06-03',
            'hospital_name' => 'Today pending',
            'hospt_lat' => '13.70',
            'host_long' => '100.50',
            'collection_day_json' => null,
        ];
        $rows[] = (object) [
            'id' => 60,
            'doc_date' => '2026-05-18',
            'hospital_name' => 'Started carry',
            'hospt_lat' => '13.70',
            'host_long' => '100.50',
            'collection_day_json' => null,
            'departure_started_at' => '2026-05-18 08:00:00',
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);
        $ids = array_map(static fn ($r) => (string) $r->id, $out);

        $this->assertSame('50', $ids[0], 'today first');
        $this->assertSame('60', $ids[1], 'started carry right after today');
        $this->assertContains('101', array_slice($ids, 2));
    }

    public function test_excludes_driver_completed_backlog_from_list(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-03 10:00:00'));

        $rows = [
            (object) [
                'id' => 7,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'Done backlog',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => null,
                'factory_weighing_complete' => true,
            ],
            (object) [
                'id' => 8,
                'doc_date' => '2026-06-01',
                'hospital_name' => 'Open backlog',
                'hospt_lat' => '13.70',
                'host_long' => '100.50',
                'collection_day_json' => null,
                'factory_weighing_complete' => false,
            ],
        ];

        $out = (new MobileHospitalCollectionListBuilder)->build($rows, null, null);

        $this->assertCount(1, $out);
        $this->assertSame('8', (string) $out[0]->id);
    }
}
