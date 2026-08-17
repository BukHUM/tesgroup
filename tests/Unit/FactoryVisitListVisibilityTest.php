<?php

namespace Tests\Unit;

use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryVisitListVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-08-17 10:00:00', 'Asia/Bangkok'));

        foreach ([
            'tb_factory_visit_transaction',
            'tb_factory_visit',
            'tb_transaction',
            'tb_factory',
            'tb_car',
            'tb_user',
            'tb_parent_zone',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
        });
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
        });
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
        });
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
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
            $table->string('status', 32);
            $table->decimal('net_weight_kg', 12, 2)->nullable();
            $table->timestamp('arrived_at')->nullable();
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

        DB::table('tb_factory')->insert(['id' => 1, 'full_name' => 'โรงทดสอบ', 'shot_name' => 'โรง']);
        DB::table('tb_car')->insert(['id' => 1, 'car_no' => '55-3041']);
        DB::table('tb_user')->insert(['id' => 1, 'full_name' => 'นายภูมิรพี เรืองรัตน์', 'uname' => 'd1']);
        DB::table('tb_parent_zone')->insert(['id' => 1, 'parent_zone_name' => 'สาย 1', 'parent_zone_code' => 'R1']);

        SchemaCache::reset();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hides_backlog_visit_when_transaction_already_completed(): void
    {
        $this->seedPendingVisit(
            visitDate: '2026-08-11',
            docDate: '2026-08-11',
            completed: true,
        );

        $rows = app(FactoryVisitService::class)->listForDate('2026-08-17');

        $this->assertSame([], $rows);
    }

    public function test_hides_backlog_visit_when_transaction_inactive(): void
    {
        $this->seedPendingVisit(
            visitDate: '2026-08-11',
            docDate: '2026-08-11',
            completed: false,
            txInactive: true,
        );

        $rows = app(FactoryVisitService::class)->listForDate('2026-08-17');

        $this->assertSame([], $rows);
    }

    public function test_shows_backlog_visit_when_transaction_still_open(): void
    {
        $visitId = $this->seedPendingVisit(
            visitDate: '2026-08-11',
            docDate: '2026-08-11',
            completed: false,
        );

        $rows = app(FactoryVisitService::class)->listForDate('2026-08-17');

        $this->assertCount(1, $rows);
        $this->assertSame($visitId, (int) $rows[0]['id']);
        $this->assertTrue($rows[0]['is_backlog']);
    }

    public function test_today_visit_still_shows_even_if_transaction_completed(): void
    {
        $visitId = $this->seedPendingVisit(
            visitDate: '2026-08-17',
            docDate: '2026-08-17',
            completed: true,
        );

        $rows = app(FactoryVisitService::class)->listForDate('2026-08-17');

        $this->assertCount(1, $rows);
        $this->assertSame($visitId, (int) $rows[0]['id']);
        $this->assertFalse($rows[0]['is_backlog']);
    }

    private function seedPendingVisit(
        string $visitDate,
        string $docDate,
        bool $completed,
        bool $txInactive = false,
    ): int {
        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => $txInactive ? 1 : 0,
            'doc_date' => $docDate,
            'factory_id' => 1,
            'car_id' => 1,
            'driver_id' => 1,
            'route_parent_zone_id' => 1,
            'hospital_checked_out_at' => $visitDate.' 18:00:00',
            'factory_checked_in_at' => $visitDate.' 19:00:00',
            'completed_at' => $completed ? $visitDate.' 20:00:00' : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $visitId = (int) DB::table('tb_factory_visit')->insertGetId([
            'visit_date' => $visitDate,
            'factory_id' => 1,
            'car_id' => 1,
            'driver_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'net_weight_kg' => 100,
            'arrived_at' => $visitDate.' 19:00:00',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_factory_visit_transaction')->insert([
            'factory_visit_id' => $visitId,
            'transaction_id' => $txId,
            'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $visitId;
    }
}
