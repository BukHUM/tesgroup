<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Services\Factory\FactoryVisitService;
use App\Services\Factory\FactoryVisitTankDropSyncService;
use App\Services\Mobile\MobileTankForChangeService;
use App\Support\FactoryVisitStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryVisitTankDropSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');
        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('factory_checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_id');
            $table->string('qr');
            $table->integer('tn_id')->default(-1);
            $table->string('dt_group', 10);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->string('newscan', 5)->default('0');
            $table->string('onsite')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('route_parent_zone_id')->default(1);
            $table->string('status', 32)->default(FactoryVisitStatus::ARRIVED);
            $table->decimal('gross_weight_kg', 10, 2)->nullable();
            $table->decimal('tare_weight_kg', 10, 2)->nullable();
            $table->decimal('net_weight_kg', 10, 2)->nullable();
            $table->decimal('sum_tank_weight_kg', 10, 2)->nullable();
            $table->decimal('sum_waste_weight_kg', 10, 2)->nullable();
            $table->decimal('weight_delta_kg', 10, 2)->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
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

    public function test_mark_unloaded_syncs_factory_tank_rows_per_transaction(): void
    {
        $now = now();

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tankId = (int) DB::table('tb_tank_qrcde')->insertGetId([
            'qrcode' => 'BIN-VISIT-01',
            'tank_code' => 'BIN-VISIT-01',
            'tank_weight' => 18.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'qr_id' => $tankId,
            'tank_weight' => 18.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'qr_id' => $tankId,
            'qr' => 'BIN-VISIT-01',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 26,
            'tank_weight' => 18.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => $now->toDateString(),
            'factory_id' => 3,
            'car_id' => 26,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 5200,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $txId,
        ]);

        app(FactoryVisitService::class)->markUnloaded($visit, 99);

        $this->assertDatabaseHas('tb_tank_no_scan', [
            'tn_id' => $txId,
            'dt_group' => 'fac',
            'group_id' => 3,
            'qr_id' => $tankId,
            'inactive' => 0,
        ]);

        $this->assertDatabaseHas('tb_tank_no_scan', [
            'tn_id' => -1,
            'dt_group' => 'car',
            'qr_id' => $tankId,
            'inactive' => 1,
        ]);

        $payload = app(MobileTankForChangeService::class)->build([
            'group1' => 'fac',
            'gid1' => 3,
            'group2' => 'car',
            'gid2' => 26,
            'tnid' => $txId,
        ]);

        $this->assertCount(1, $payload['group1']);
        $this->assertSame('BIN-VISIT-01', $payload['group1'][0]['qr']);
        $this->assertSame([], $payload['group2']);
    }

    public function test_sync_is_idempotent_for_same_transaction_tank(): void
    {
        $now = now();
        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $tankId = (int) DB::table('tb_tank_qrcde')->insertGetId([
            'qrcode' => 'BIN-VISIT-02',
            'tank_weight' => 10,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'qr_id' => $tankId,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => $now->toDateString(),
            'factory_id' => 5,
            'car_id' => 10,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 1000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $txId,
        ]);

        $first = app(FactoryVisitTankDropSyncService::class)->syncFromVisit($visit, 1);
        $second = app(FactoryVisitTankDropSyncService::class)->syncFromVisit($visit, 1);

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);
        $this->assertSame(
            1,
            DB::table('tb_tank_no_scan')
                ->where('tn_id', $txId)
                ->where('dt_group', 'fac')
                ->where('inactive', 0)
                ->count(),
        );
    }

    public function test_mark_unloaded_idempotent_still_backfills_missing_fac_rows(): void
    {
        $now = now();
        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $tankId = (int) DB::table('tb_tank_qrcde')->insertGetId([
            'qrcode' => 'BIN-VISIT-03',
            'tank_weight' => 12,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'qr_id' => $tankId,
            'tank_weight' => 12,
            'waste_weight' => 5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => $now->toDateString(),
            'factory_id' => 8,
            'car_id' => 15,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 3000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $txId,
        ]);

        app(FactoryVisitService::class)->markUnloaded($visit, 7);

        $this->assertDatabaseHas('tb_tank_no_scan', [
            'tn_id' => $txId,
            'dt_group' => 'fac',
            'group_id' => 8,
            'qr_id' => $tankId,
            'inactive' => 0,
        ]);
    }
}
