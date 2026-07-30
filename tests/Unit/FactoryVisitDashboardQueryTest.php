<?php

namespace Tests\Unit;

use App\Services\Dashboard\FactoryVisitDashboardQuery;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class FactoryVisitDashboardQueryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_factory_visit');
        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->date('visit_date');
            $table->string('status', 40);
            $table->decimal('net_weight_kg', 12, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
        SchemaCache::reset();
    }

    public function test_for_date_aggregates_visits_in_one_query_pass(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_factory_visit')->insert([
            [
                'route_parent_zone_id' => 1,
                'visit_date' => $today,
                'status' => FactoryVisitStatus::PENDING_APPROVAL,
                'net_weight_kg' => 10,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'route_parent_zone_id' => 1,
                'visit_date' => $today,
                'status' => FactoryVisitStatus::CLOSED,
                'net_weight_kg' => 25.5,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'route_parent_zone_id' => 2,
                'visit_date' => $today,
                'status' => FactoryVisitStatus::ARRIVED,
                'net_weight_kg' => 0,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'route_parent_zone_id' => 1,
                'visit_date' => $today,
                'status' => FactoryVisitStatus::CLOSED,
                'net_weight_kg' => 4.5,
                'inactive' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $trucks = Mockery::mock(FactoryTruckOperationsService::class);
        $trucks->shouldReceive('listActiveTrucks')->once()->andReturn([]);
        $this->app->instance(FactoryTruckOperationsService::class, $trucks);

        $result = app(FactoryVisitDashboardQuery::class)->forDate($today, [1, 2]);

        $this->assertSame(3, $result['summary']['visits_total']);
        $this->assertSame(2, $result['summary']['visits_open']);
        $this->assertSame(1, $result['summary']['visits_pending_approval']);
        $this->assertSame(1, $result['summary']['visits_closed']);
        $this->assertSame(25.5, $result['summary']['net_weight_closed_kg']);

        $this->assertSame(2, $result['by_route'][1]['visits_total']);
        $this->assertSame(1, $result['by_route'][1]['visits_pending_approval']);
        $this->assertSame(25.5, $result['by_route'][1]['net_weight_closed_kg']);
        $this->assertSame(1, $result['by_route'][2]['visits_total']);
        $this->assertSame(1, $result['by_route'][2]['visits_open']);
    }
}
