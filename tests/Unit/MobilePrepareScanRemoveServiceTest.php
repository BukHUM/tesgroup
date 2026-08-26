<?php

namespace Tests\Unit;

use App\Services\Mobile\MobilePrepareScanRemoveService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobilePrepareScanRemoveServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('location')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->string('qr');
            $table->integer('tn_id')->default(-1);
            $table->string('dt_group', 10);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->date('doc_date')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->string('status', 40)->nullable();
            $table->decimal('tare_weight_kg', 12, 2)->nullable();
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
        });

        SchemaCache::reset();
    }

    private function attachFactoryVisit(
        int $transactionId,
        string $status,
        ?float $tareWeightKg = null,
    ): void {
        $visitId = DB::table('tb_factory_visit')->insertGetId([
            'inactive' => 0,
            'status' => $status,
            'tare_weight_kg' => $tareWeightKg,
        ]);

        DB::table('tb_factory_visit_transaction')->insert([
            'factory_visit_id' => $visitId,
            'transaction_id' => $transactionId,
        ]);
    }

    public function test_remove_checkin_marks_inactive(): void
    {
        $driverId = 91001;
        $empId = 91002;
        $now = now();

        $id = DB::table('tb_checkin')->insertGetId([
            'inactive' => 0,
            'user_id' => $empId,
            'transaction_id' => null,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => $empId,
        ]);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(1, (int) DB::table('tb_checkin')->where('id', $id)->value('inactive'));
    }

    public function test_remove_blocked_when_collection_started(): void
    {
        $driverId = 91011;
        $now = now();

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => $now->toDateString(),
            'departure_started_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => 91019,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertTrue($service->driverHasStartedCollection($driverId));

        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => 1,
        ]);
        $this->assertFalse($result['ok']);
        $this->assertTrue($result['collection_locked'] ?? false);
    }

    public function test_yesterday_started_backlog_does_not_lock_prepare_scan(): void
    {
        $driverId = 91012;
        $now = now();
        $yesterday = $now->copy()->subDay();

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => $yesterday->toDateString(),
            'departure_started_at' => $yesterday,
            'checked_in_at' => $yesterday,
            'created_at' => $yesterday,
            'updated_at' => $yesterday,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertFalse($service->driverHasStartedCollection($driverId));

        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => 1,
        ]);
        // ไม่มีรายการเช็คอิน — แต่ต้องไม่ติด collection_locked จากงานค้างวันก่อน
        $this->assertArrayNotHasKey('collection_locked', $result);
        $this->assertFalse($result['collection_locked'] ?? false);
    }

    public function test_checked_out_shift_does_not_lock_next_trip_prepare_scan(): void
    {
        $driverId = 91013;
        $empId = 91014;
        $now = now();

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => $now->toDateString(),
            'departure_started_at' => $now,
            'checked_in_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_checkin')->insert([
            [
                'inactive' => 0,
                'user_id' => $empId,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => $driverId,
                'checkin_datetime' => $now->copy()->subHours(6),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'inactive' => 0,
                'user_id' => $empId,
                'checkin_type' => 'emp',
                'shift_direction' => 'out',
                'update_by' => $driverId,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertFalse($service->driverHasStartedCollection($driverId));
    }

    public function test_weighed_first_trip_does_not_lock_second_trip_after_card_scan(): void
    {
        $driverId = 91051;
        $empId = 91052;
        $now = now();

        // เที่ยวแรก: ออกเดินทาง เช็คอินหน้างาน ชั่งทั้งคันเสร็จ แต่ยังรออนุมัติโรงกำจัด
        $firstTripId = DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => $now->toDateString(),
            'departure_started_at' => $now->copy()->subHours(5),
            'checked_in_at' => $now->copy()->subHours(4),
            'completed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->attachFactoryVisit($firstTripId, FactoryVisitStatus::PENDING_APPROVAL, 5200.00);

        // เที่ยวที่ 2: เพิ่งสแกนบัตรพนักงานใบแรก → มีรายการเข้างานค้างทันที
        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => $empId,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertFalse(
            $service->driverHasStartedCollection($driverId),
            'เที่ยวแรกที่ชั่งเสร็จแล้วต้องไม่ล็อกการสแกนของเที่ยวที่ 2',
        );

        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => $empId,
        ]);
        $this->assertTrue($result['ok'], $result['message'] ?? '');
    }

    public function test_unweighed_trip_in_progress_still_locks_prepare_scan(): void
    {
        $driverId = 91061;
        $empId = 91062;
        $now = now();

        // เที่ยวที่กำลังทำอยู่ — ถึงโรงกำจัดแล้วแต่ยังชั่งไม่ครบ
        $tripId = DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => $now->toDateString(),
            'departure_started_at' => $now->copy()->subHour(),
            'completed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->attachFactoryVisit($tripId, FactoryVisitStatus::GROSS_WEIGHED);

        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => $empId,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertTrue($service->driverHasStartedCollection($driverId));
    }

    public function test_remove_car_clears_stale_prepare_tanks(): void
    {
        $driverId = 91021;
        $carId = 91022;
        $now = now();
        $yesterday = $now->copy()->subDay();

        $checkinId = DB::table('tb_checkin')->insertGetId([
            'inactive' => 0,
            'user_id' => $carId,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        for ($i = 0; $i < 3; $i++) {
            DB::table('tb_tank_no_scan')->insert([
                'inactive' => 0,
                'dt_group' => 'car',
                'tn_id' => -1,
                'group_id' => $carId,
                'qr' => 'STALE-BIN-'.$i,
                'update_by' => $driverId,
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ]);
        }

        $service = app(MobilePrepareScanRemoveService::class);
        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'car',
            'user_id' => $carId,
        ]);

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertSame(1, (int) DB::table('tb_checkin')->where('id', $checkinId)->value('inactive'));
        $this->assertSame(3, (int) ($result['cleared_tanks'] ?? 0));
        $this->assertSame(
            0,
            (int) DB::table('tb_tank_no_scan')
                ->where('group_id', $carId)
                ->where('inactive', 0)
                ->count()
        );
    }

    public function test_remove_car_clears_today_prepare_tanks_then_deletes_car(): void
    {
        $driverId = 91031;
        $carId = 91032;
        $now = now();

        $checkinId = DB::table('tb_checkin')->insertGetId([
            'inactive' => 0,
            'user_id' => $carId,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'dt_group' => 'car',
            'tn_id' => -1,
            'group_id' => $carId,
            'qr' => 'TODAY-BIN-1',
            'update_by' => $driverId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'car',
            'user_id' => $carId,
        ]);

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertSame(1, (int) ($result['cleared_tanks'] ?? 0));
        $this->assertSame(1, (int) DB::table('tb_checkin')->where('id', $checkinId)->value('inactive'));
        $this->assertStringContainsString('ถัง', $result['message'] ?? '');
    }

    public function test_tank_clear_removes_all_prepare_tanks_on_car(): void
    {
        $driverId = 91041;
        $carId = 91042;
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            [
                'inactive' => 0,
                'dt_group' => 'car',
                'tn_id' => -1,
                'group_id' => $carId,
                'qr' => 'CLEAR-1',
                'update_by' => $driverId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'inactive' => 0,
                'dt_group' => 'car',
                'tn_id' => -1,
                'group_id' => $carId,
                'qr' => 'CLEAR-2',
                'update_by' => $driverId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $service = app(MobilePrepareScanRemoveService::class);
        $result = $service->remove($driverId, 'tank_clear', [
            'car_id' => $carId,
        ]);

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertSame(2, (int) ($result['cleared_tanks'] ?? 0));
        $this->assertSame(
            0,
            (int) DB::table('tb_tank_no_scan')
                ->where('group_id', $carId)
                ->where('inactive', 0)
                ->count()
        );
    }
}
