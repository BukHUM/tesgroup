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
