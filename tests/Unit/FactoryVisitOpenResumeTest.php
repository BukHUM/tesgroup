<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryVisitPresenter;
use App\Services\Factory\FactoryVisitService;
use App\Services\Factory\FactoryVisitTankDropSyncService;
use App\Services\Factory\FactoryVisitWeightAggregator;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryVisitOpenResumeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('tankcar', 8)->nullable();
            $table->decimal('qty', 12, 2)->default(0);
            $table->string('time_in', 20)->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('factory_checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->string('status', 32)->default(FactoryVisitStatus::ARRIVED);
            $table->decimal('gross_weight_kg', 12, 2)->nullable();
            $table->decimal('tare_weight_kg', 12, 2)->nullable();
            $table->decimal('net_weight_kg', 12, 2)->nullable();
            $table->decimal('sum_tank_weight_kg', 12, 2)->nullable();
            $table->decimal('sum_waste_weight_kg', 12, 2)->nullable();
            $table->decimal('weight_delta_kg', 12, 2)->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('approval_status', 20)->default(FactoryVisitStatus::APPROVAL_PENDING);
            $table->timestamps();
        });

        SchemaCache::reset();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_open_visit_resumes_prior_visit_date_instead_of_busy_422(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 10:00:00'));

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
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
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = $this->makeService();
        $first = $service->openVisit(1, 1, [$txId], 99, '2026-07-04');
        $this->assertTrue($first['ok'], $first['message'] ?? 'first open failed');
        $visitId = (int) ($first['visit']['id'] ?? 0);
        $this->assertGreaterThan(0, $visitId);

        Carbon::setTestNow(Carbon::parse('2026-07-05 16:30:00'));

        $second = $service->openVisit(1, 1, [$txId], 99, '2026-07-05');
        $this->assertTrue($second['ok'], $second['message'] ?? 'resume prior visit failed');
        $this->assertSame($visitId, (int) ($second['visit']['id'] ?? 0));
        $this->assertStringContainsString('รอบที่เปิดอยู่', (string) ($second['message'] ?? ''));
        $this->assertSame(1, FactoryVisit::query()->count());
    }

    public function test_open_visit_skips_completed_tx_and_opens_remaining(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 12:00:00'));

        $readyId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => '2026-07-05',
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
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $doneId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => '2026-07-05',
            'hospital_id' => 2,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '090000',
            'hospital_checked_out_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->makeService()->openVisit(1, 1, [$readyId, $doneId], 99, '2026-07-05');
        $this->assertTrue($result['ok'], $result['message'] ?? 'open failed');
        $visitId = (int) ($result['visit']['id'] ?? 0);
        $this->assertGreaterThan(0, $visitId);
        $this->assertSame(
            [$readyId],
            DB::table('tb_factory_visit_transaction')
                ->where('factory_visit_id', $visitId)
                ->pluck('transaction_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    private function makeService(): FactoryVisitService
    {
        $weights = $this->createMock(FactoryVisitWeightAggregator::class);
        $weights->method('refreshVisitTotals')->willReturnCallback(
            static fn (FactoryVisit $visit) => $visit
        );

        $presenter = $this->createMock(FactoryVisitPresenter::class);
        $presenter->method('listItem')->willReturnCallback(
            static fn (FactoryVisit $visit) => [
                'id' => (int) $visit->id,
                'status' => (string) $visit->status,
            ]
        );

        $tankDrop = $this->createMock(FactoryVisitTankDropSyncService::class);

        return new FactoryVisitService($weights, $presenter, $tankDrop);
    }
}
