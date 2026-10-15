<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Services\Mobile\MobileReceiptThermalService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileReceiptThermalServiceTest extends TestCase
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_waste_type');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->string('user_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('shot_name')->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no', 25)->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('tankcar', 1)->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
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

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->string('sign_name')->nullable();
            $table->string('sign_type', 10)->nullable();
            $table->longText('sign_image')->nullable();
            $table->timestamps();
        });
    }

    public function test_build_payload_matches_legacy_thermal_fields(): void
    {
        $now = now();

        DB::table('tb_user')->insert([
            ['id' => 10, 'uname' => 'drv01', 'full_name' => 'คนขับ ทดสอบ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'uname' => 'wrk01', 'full_name' => 'คนงาน หนึ่ง', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 21, 'uname' => 'wrk02', 'full_name' => 'คนงาน สอง', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'โรงพยาบาลทดสอบ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 2,
            'shot_name' => 'TES FAC',
            'full_name' => 'ศูนย์กำจัดทดสอบ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 3,
            'car_no' => '51-5030',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            'id' => 100,
            'qrcode' => '01-0000123',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_waste_type')->insert([
            'id' => 7,
            'waste_name' => 'ขยะติดเชื้อ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'id' => 42,
            'ref_no' => 'TN-2607070042',
            'doc_date' => '2026-07-07',
            'hospital_id' => 1,
            'factory_id' => 2,
            'car_id' => 3,
            'driver_id' => 10,
            'waste_type_id' => 7,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_worker')->insert([
            [
                'transaction_id' => 42,
                'user_id' => 10,
                'role' => TransactionWorker::ROLE_DRIVER,
                'seq' => 1,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'transaction_id' => 42,
                'user_id' => 20,
                'role' => TransactionWorker::ROLE_WORKER,
                'seq' => 1,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'transaction_id' => 42,
                'user_id' => 21,
                'role' => TransactionWorker::ROLE_WORKER,
                'seq' => 2,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => 42,
            'inactive' => 0,
            'seq' => 1,
            'qr_id' => 100,
            'tank_weight' => 12.50,
            'waste_weight' => 88.00,
            'tank_waste_weight' => 100.50,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_sign')->insert([
            [
                'transaction_id' => 42,
                'inactive' => 0,
                'seq' => 1,
                'sign_type' => 'tes',
                'sign_name' => 'พขร. ทดสอบ',
                'sign_image' => self::PNG_BASE64,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'transaction_id' => 42,
                'inactive' => 0,
                'seq' => 2,
                'sign_type' => 'hos',
                'sign_name' => 'เจ้าหน้าที่ รพ.',
                'sign_image' => 'data:image/png;base64,'.self::PNG_BASE64,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $transaction = Transaction::query()->findOrFail(42);
        $payload = app(MobileReceiptThermalService::class)->buildPayload($transaction);

        $this->assertSame('โรงพยาบาลทดสอบ', $payload['HOS_NAME']);
        $this->assertSame('07/07/2026', $payload['DOC_DATE']);
        $this->assertSame('TN-2607070042', $payload['DOC_NO']);
        $this->assertSame('51-5030', $payload['CAR_NO']);
        $this->assertSame('คนขับ ทดสอบ', $payload['DRIVER_NAME']);
        $this->assertSame('คนงาน หนึ่ง', $payload['WORKER2_NAME']);
        $this->assertSame('คนงาน สอง', $payload['WORKER3_NAME']);
        $this->assertSame('', $payload['WORKER4_NAME']);
        $this->assertSame(self::PNG_BASE64, $payload['BASE64TES']);
        $this->assertSame(self::PNG_BASE64, $payload['BASE64HOS']);
        $this->assertSame('พขร. ทดสอบ', $payload['TES_EMP_NAME']);
        $this->assertSame('เจ้าหน้าที่ รพ.', $payload['HOS_EMP_NAME']);
        $this->assertSame('ศูนย์กำจัดทดสอบ', $payload['FAC_NAME']);
        $this->assertSame('ขยะติดเชื้อ', $payload['WASTE_TYPE_NAME']);
        $this->assertSame('full', $payload['RECEIPT_VARIANT']);
        $this->assertStringContainsString('/portal/transactions/42/receipt', $payload['QR_LINK']);

        $summary = app(MobileReceiptThermalService::class)->buildPayload($transaction, 'summary');
        $this->assertSame('summary', $summary['RECEIPT_VARIANT']);

        $details = json_decode((string) $payload['DETAIL_WEIGHT'], true);
        $this->assertIsArray($details);
        $this->assertCount(1, $details);
        $this->assertSame(1, $details[0]['SEQ']);
        $this->assertSame('01-0000123', $details[0]['QRCODE']);
        $this->assertSame('12.50', $details[0]['TANK_WEIGHT']);
        $this->assertSame('88.00', $details[0]['WASTE_WEIGHT']);
        $this->assertSame('100.50', $details[0]['TANK_WASTE_WEIGHT']);
    }

    public function test_build_payload_bag_mode_uses_bag_summary_fields(): void
    {
        $now = now();

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'รพ.ถุง',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_waste_type')->insert([
            'id' => 8,
            'waste_name' => 'ขยะโควิด',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'id' => 50,
            'hospital_id' => 1,
            'tankcar' => 'N',
            'qty' => 3,
            'waste_type_id' => 8,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            [
                'transaction_id' => 50,
                'inactive' => 0,
                'seq' => 1,
                'tank_weight' => 0,
                'waste_weight' => 10.5,
                'tank_waste_weight' => 10.5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'transaction_id' => 50,
                'inactive' => 0,
                'seq' => 2,
                'tank_weight' => 0,
                'waste_weight' => 15,
                'tank_waste_weight' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $transaction = Transaction::query()->findOrFail(50);
        $payload = app(MobileReceiptThermalService::class)->buildPayload($transaction);

        $this->assertSame('Y', $payload['IS_BAG_MODE']);
        $this->assertSame('3', $payload['BAG_COUNT']);
        $this->assertSame('ขยะโควิด', $payload['WASTE_TYPE_NAME']);

        $details = json_decode((string) $payload['DETAIL_WEIGHT'], true);
        $this->assertCount(2, $details);
        $this->assertSame(1, $details[0]['SEQ']);
        $this->assertSame('ถุงติดเชื้อ', $details[0]['QRCODE']);
        $this->assertSame('000', $details[0]['BAG_CODE']);
        $this->assertSame('1', $details[0]['BAG_COUNT']);
        $this->assertSame('0.00', $details[0]['TANK_WEIGHT']);
        $this->assertSame('10.50', $details[0]['WASTE_WEIGHT']);
        $this->assertSame('10.50', $details[0]['TANK_WASTE_WEIGHT']);
        $this->assertSame(2, $details[1]['SEQ']);
        $this->assertSame('000', $details[1]['BAG_CODE']);
        $this->assertSame('1', $details[1]['BAG_COUNT']);
        $this->assertSame('15.00', $details[1]['TANK_WASTE_WEIGHT']);
    }

    public function test_resolve_transaction_by_ref_no(): void
    {
        $now = now();
        DB::table('tb_transaction')->insert([
            'id' => 99,
            'ref_no' => 'REF-XYZ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $resolved = app(MobileReceiptThermalService::class)->resolveTransaction('REF-XYZ');

        $this->assertNotNull($resolved);
        $this->assertSame(99, $resolved->id);
    }
}
