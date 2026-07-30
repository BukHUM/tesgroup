<?php

namespace Tests\Unit;

use App\Services\Reports\ReportsHubService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportsHubServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        $this->createMinimalSchema();
        DB::table('tb_transaction')->insert([
            'id' => 1,
            'doc_date' => now()->toDateString(),
            'inactive' => 0,
            'hospital_id' => 10,
            'waste_type_id' => 1,
            'time_out' => '10:00:00',
            'checked_in_at' => now()->subHour()->toDateTimeString(),
            'customer_confirmed_at' => now()->toDateTimeString(),
        ]);
        DB::table('tb_transaction')->insert([
            'id' => 2,
            'doc_date' => now()->toDateString(),
            'inactive' => 0,
            'hospital_id' => 11,
            'waste_type_id' => 1,
            'time_out' => null,
            'checked_in_at' => null,
            'customer_confirmed_at' => null,
        ]);
        DB::table('tb_waste_type')->insert([
            'id' => 1,
            'waste_name' => 'มูลฝอยติดเชื้อ',
            'inactive' => 0,
        ]);
        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => 1,
            'tank_weight' => 10,
            'waste_weight' => 40,
            'tank_waste_weight' => 50,
            'inactive' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_waste_type');
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_catalog_includes_four_weight_and_tor_chor_reports(): void
    {
        $catalog = (new ReportsHubService)->catalog();
        $ids = array_column($catalog, 'id');

        $this->assertContains('weight-summary', $ids);
        $this->assertContains('weight-inspection', $ids);
        $this->assertContains('tank-count', $ids);
        $this->assertContains('tor-chor', $ids);
        $this->assertContains('satisfaction', $ids);
        $this->assertContains('checkin', $ids);
        $this->assertNotContains('waste-type', $ids);
        $this->assertNotContains('performance', $ids);
        $this->assertCount(8, $catalog);
    }

    public function test_active_catalog_id_for_weight_modes(): void
    {
        $hub = new ReportsHubService;
        $this->assertSame('weight-summary', $hub->activeCatalogId('weight', 'summary'));
        $this->assertSame('weight-inspection', $hub->activeCatalogId('weight', 'inspection'));
        $this->assertSame('tank-count', $hub->activeCatalogId('tank_count'));
        $this->assertSame('tor-chor', $hub->activeCatalogId(page: 'tor-chor'));
    }

    public function test_executive_snapshot_returns_kpis_and_charts(): void
    {
        $snap = (new ReportsHubService)->executiveSnapshot();

        $this->assertArrayHasKey('kpis', $snap);
        $this->assertArrayHasKey('status_chart', $snap);
        $this->assertArrayHasKey('waste_chart', $snap);
        $this->assertArrayHasKey('daily_chart', $snap);
        $this->assertGreaterThanOrEqual(2, (int) $snap['kpis']['transactions']);
        $this->assertEqualsWithDelta(40.0, (float) $snap['kpis']['waste_kg'], 0.01);
        $this->assertSame(3, count($snap['status_chart']['values']));
        $this->assertNotEmpty($snap['daily_chart']['labels']);
    }

    private function createMinimalSchema(): void
    {
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_waste_type');

        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->integer('inactive')->default(0);
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('time_out')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->integer('inactive')->default(0);
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->integer('inactive')->default(0);
        });
    }
}
