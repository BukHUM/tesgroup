<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileOpenTransactionListQuery;
use App\Support\FactoryVisitStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFactoryVisitLockEnrichmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('route_parent_zone_id')->default(1);
            $table->string('status', 32)->default(FactoryVisitStatus::ARRIVED);
            $table->decimal('tare_weight_kg', 10, 2)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->timestamps();
        });
    }

    public function test_enrich_marks_rows_linked_to_completed_visit(): void
    {
        $now = now();
        $today = $now->toDateString();

        $visitId = (int) DB::table('tb_factory_visit')->insertGetId([
            'visit_date' => $today,
            'factory_id' => 3,
            'car_id' => 26,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::TARE_WEIGHED,
            'tare_weight_kg' => 5200.0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory_visit_transaction')->insert([
            'factory_visit_id' => $visitId,
            'transaction_id' => 101,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $rows = [
            (object) ['id' => 101, 'car_id' => 26, 'factory_id' => 3],
            (object) ['id' => 102, 'car_id' => 26, 'factory_id' => 3],
        ];

        $enriched = app(MobileOpenTransactionListQuery::class)->enrichFactoryRowsWithVisitLock($rows);

        $this->assertTrue($enriched[0]->factory_weighing_complete);
        $this->assertFalse($enriched[1]->factory_weighing_complete);
    }

    public function test_enrich_does_not_lock_when_visit_still_at_unload_step(): void
    {
        $now = now();
        $today = $now->toDateString();

        $visitId = (int) DB::table('tb_factory_visit')->insertGetId([
            'visit_date' => $today,
            'factory_id' => 3,
            'car_id' => 26,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::UNLOADED,
            'tare_weight_kg' => null,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory_visit_transaction')->insert([
            'factory_visit_id' => $visitId,
            'transaction_id' => 201,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $rows = [(object) ['id' => 201, 'car_id' => 26, 'factory_id' => 3]];

        $enriched = app(MobileOpenTransactionListQuery::class)->enrichFactoryRowsWithVisitLock($rows);

        $this->assertFalse($enriched[0]->factory_weighing_complete);
    }
}
