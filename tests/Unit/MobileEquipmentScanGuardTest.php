<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileEquipmentScanGuard;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Support\CheckinTimeColumns;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class MobileEquipmentScanGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_scales');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20);
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_scales', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('equipment_on_truck_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_blocks_other_team_checkin_while_equipment_active(): void
    {
        DB::table('tb_user')->insert([
            ['id' => 10, 'full_name' => 'คนขับ A', 'uname' => 'drvA', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'full_name' => 'คนขับ B', 'uname' => 'drvB', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->seedEquipmentCheckin(driverId: 10, equipmentId: 55);

        $guard = app(MobileEquipmentScanGuard::class);
        $msg = $guard->assertAvailableForCheckIn(55, 'เครื่องชั่ง SCA-001', 20);

        $this->assertNotNull($msg);
        $this->assertStringContainsString('ทีมอื่น', $msg);
        $this->assertStringContainsString('คนขับ A', $msg);
    }

    public function test_allows_checkin_after_previous_team_checked_out(): void
    {
        DB::table('tb_user')->insert([
            ['id' => 10, 'full_name' => 'คนขับ A', 'uname' => 'drvA', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'full_name' => 'คนขับ B', 'uname' => 'drvB', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->seedEquipmentCheckin(driverId: 10, equipmentId: 55);
        $this->seedEquipmentCheckout(driverId: 10, equipmentId: 55);

        $guard = app(MobileEquipmentScanGuard::class);
        $msg = $guard->assertAvailableForCheckIn(55, 'เครื่องชั่ง SCA-001', 20);

        $this->assertNull($msg);
    }

    public function test_same_driver_gets_duplicate_message_on_checkin(): void
    {
        DB::table('tb_user')->insert([
            'id' => 10,
            'full_name' => 'คนขับ A',
            'uname' => 'drvA',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seedEquipmentCheckin(driverId: 10, equipmentId: 55);

        $guard = app(MobileEquipmentScanGuard::class);
        $msg = $guard->assertAvailableForCheckIn(55, 'เครื่องชั่ง SCA-001', 10, 'tb_scales');

        $this->assertNotNull($msg);
        $this->assertStringContainsString('สแกนในงานนี้แล้ว', $msg);
    }

    public function test_scale_and_inverter_with_same_id_do_not_block_each_other(): void
    {
        DB::table('tb_user')->insert([
            'id' => 10,
            'full_name' => 'คนขับ A',
            'uname' => 'drvA',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Same numeric PK in different master tables — previously collided in tb_checkin.user_id
        $this->seedEquipmentCheckin(
            driverId: 10,
            equipmentId: 7,
            note: 'UPS/อินเวอร์เตอร์ delta MS300 INV-7',
        );

        $guard = app(MobileEquipmentScanGuard::class);

        $this->assertNotNull(
            $guard->assertAvailableForCheckIn(7, 'UPS/อินเวอร์เตอร์ delta MS300', 10, 'tb_inverters')
        );
        $this->assertNull(
            $guard->assertAvailableForCheckIn(7, 'เครื่องชั่ง tanita HD-351', 10, 'tb_scales')
        );
        $this->assertNull(
            $guard->activeHolderForEquipment(7, null, 'tb_scales')
        );
        $this->assertNotNull(
            $guard->activeHolderForEquipment(7, null, 'tb_inverters')
        );
    }

    public function test_other_team_still_blocked_for_same_kind(): void
    {
        DB::table('tb_user')->insert([
            ['id' => 10, 'full_name' => 'คนขับ A', 'uname' => 'drvA', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'full_name' => 'คนขับ B', 'uname' => 'drvB', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->seedEquipmentCheckin(
            driverId: 10,
            equipmentId: 7,
            note: 'เครื่องชั่ง tanita HD-351 SCA-7',
        );

        $guard = app(MobileEquipmentScanGuard::class);
        $msg = $guard->assertAvailableForCheckIn(7, 'เครื่องชั่ง tanita HD-351', 20, 'tb_scales');

        $this->assertNotNull($msg);
        $this->assertStringContainsString('ทีมอื่น', $msg);
    }

    public function test_mark_equipment_on_truck_blocks_other_team(): void
    {
        DB::table('tb_user')->insert([
            ['id' => 10, 'full_name' => 'คนขับ A', 'uname' => 'drvA', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'full_name' => 'คนขับ B', 'uname' => 'drvB', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('tb_scales')->insert([
            'id' => 55,
            'qr_code' => 'SCA-TEST-001',
            'brand' => 'Test',
            'model' => 'Scale',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seedEquipmentCheckin(driverId: 10, equipmentId: 55);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_customer_confirmation')->insert([
            'transaction_id' => $txnId,
            'confirmed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'inactive' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(\App\Services\Mobile\TransactionCollectionPhotoService::class);
        $this->app->instance(\App\Services\Mobile\TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);
        $result = $service->markEquipmentOnTruck($txn, 'SCA-TEST-001', 20);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('ทีมอื่น', $result['message']);
    }

    private function seedEquipmentCheckin(int $driverId, int $equipmentId, string $note = 'เครื่องชั่ง Test'): void
    {
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $equipmentId,
            'checkin_type' => 'other',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'note' => $note,
            'created_at' => now(),
            'updated_at' => now(),
        ], now()));
    }

    private function seedEquipmentCheckout(int $driverId, int $equipmentId, string $note = 'เครื่องชั่ง Test'): void
    {
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $equipmentId,
            'checkin_type' => 'other',
            'shift_direction' => 'out',
            'update_by' => $driverId,
            'note' => $note,
            'created_at' => now(),
            'updated_at' => now(),
        ], now()));
    }
}
