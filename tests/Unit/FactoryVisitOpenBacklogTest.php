<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryVisitOpenBacklogTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as protected runRefreshDatabase;
    }

    protected function refreshDatabase(): void
    {
        if (! in_array((string) config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Factory visit open tests require MySQL.');
        }

        $this->runRefreshDatabase();
    }

    public function test_open_visit_accepts_en_route_transaction_from_previous_doc_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 15:36:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040011',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $result = app(FactoryVisitService::class)->openVisit(
            1,
            1,
            [(int) $transaction->id],
            99,
            '2026-07-05',
        );

        $this->assertTrue($result['ok'], $result['message'] ?? 'open failed');
        $visit = FactoryVisit::query()->find($result['visit']['id'] ?? 0);
        $this->assertNotNull($visit);
        $this->assertSame('2026-07-05', $visit->visit_date->format('Y-m-d'));
        $this->assertSame(FactoryVisitStatus::ARRIVED, $visit->status);
        $this->assertSame(1, $visit->visitTransactions()->count());
    }

    public function test_open_visit_rejects_future_doc_date_with_message_not_server_error(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 15:36:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-06',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('พร้อมรับเข้าโรงกำจัด');

        app(FactoryVisitService::class)->openVisit(
            1,
            1,
            [(int) $transaction->id],
            99,
            '2026-07-05',
        );
    }

    public function test_open_visit_resumes_existing_open_visit_instead_of_422(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 16:04:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040012',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $service = app(FactoryVisitService::class);
        $first = $service->openVisit(1, 1, [(int) $transaction->id], 99, '2026-07-05');
        $this->assertTrue($first['ok'], $first['message'] ?? 'first open failed');
        $visitId = (int) ($first['visit']['id'] ?? 0);
        $this->assertGreaterThan(0, $visitId);

        $second = $service->openVisit(1, 1, [(int) $transaction->id], 99, '2026-07-05');
        $this->assertTrue($second['ok'], $second['message'] ?? 'resume open failed');
        $this->assertSame($visitId, (int) ($second['visit']['id'] ?? 0));
    }

    public function test_open_visit_resumes_prior_visit_date_instead_of_busy_422(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 10:00:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040099',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $service = app(FactoryVisitService::class);
        $first = $service->openVisit(1, 1, [(int) $transaction->id], 99, '2026-07-04');
        $this->assertTrue($first['ok'], $first['message'] ?? 'first open failed');
        $visitId = (int) ($first['visit']['id'] ?? 0);
        $this->assertGreaterThan(0, $visitId);

        Carbon::setTestNow(Carbon::parse('2026-07-05 16:30:00'));

        $second = $service->openVisit(1, 1, [(int) $transaction->id], 99, '2026-07-05');
        $this->assertTrue($second['ok'], $second['message'] ?? 'resume prior visit failed');
        $this->assertSame($visitId, (int) ($second['visit']['id'] ?? 0));
        $this->assertStringContainsString('รอบที่เปิดอยู่', (string) ($second['message'] ?? ''));
    }

    public function test_open_visit_ignores_transactions_from_other_cars(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 16:20:00'));

        $matching = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040013',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $otherCar = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040014',
            'hospital_id' => 2,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 2,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:30:00'),
        ]);

        $result = app(FactoryVisitService::class)->openVisit(
            1,
            1,
            [(int) $matching->id, (int) $otherCar->id],
            99,
            '2026-07-05',
        );

        $this->assertTrue($result['ok'], $result['message'] ?? 'open failed');
        $visit = FactoryVisit::query()->find($result['visit']['id'] ?? 0);
        $this->assertNotNull($visit);
        $this->assertSame(1, $visit->visitTransactions()->count());
        $this->assertSame((int) $matching->id, (int) $visit->visitTransactions()->first()->transaction_id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
