<?php

namespace Tests\Unit;

use App\Models\TransactionWorker;
use App\Services\Mobile\MobileTransactionEmpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTransactionEmpPersonnelSeedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_emp');
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('qrcode')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->string('qrcode')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_emp', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('tn_id');
            $table->unsignedBigInteger('qr_id');
            $table->string('qr');
            $table->string('dt_group', 20);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->unique();
            $table->string('pin_hash', 255)->nullable();
            $table->timestamp('pin_expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirmed_via', 16)->nullable();
            $table->timestamp('equipment_on_truck_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_ensure_personnel_from_shift_seeds_car_driver_workers_idempotently(): void
    {
        $now = now();

        DB::table('tb_user')->insert([
            ['id' => 10, 'full_name' => 'คนขับ', 'qrcode' => 'DRV-QR', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'full_name' => 'คนงาน 1', 'qrcode' => 'WRK1-QR', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_car')->insert([
            'id' => 5,
            'car_no' => 'กข-9999',
            'qrcode' => 'CAR-QR',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'car_id' => 5,
            'driver_id' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => $txId,
            'user_id' => 20,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(MobileTransactionEmpService::class);

        $this->assertTrue($service->ensurePersonnelFromShift($txId, 1));
        $this->assertSame(3, DB::table('tb_transaction_emp')->where('inactive', 0)->where('tn_id', $txId)->count());

        $this->assertFalse($service->ensurePersonnelFromShift($txId, 1));
        $this->assertSame(3, DB::table('tb_transaction_emp')->where('inactive', 0)->where('tn_id', $txId)->count());

        $envelope = $service->envelope($txId, 1);
        $this->assertTrue($envelope['personnel_ready'] ?? false);
        $this->assertSame('shift', $envelope['personnel_source'] ?? '');
        $this->assertCount(3, $envelope['data'] ?? []);
    }
}
