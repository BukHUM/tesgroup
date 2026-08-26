<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\Mobile\ThermalReceiptPngService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Renders the portal receipt PNG (same 58mm layout the mobile app prints) and
 * asserts it produces a valid, narrow image for both tank and bag modes.
 */
class ThermalReceiptPngServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available');
        }

        foreach ([
            'tb_transaction_sign', 'tb_transaction_dtl', 'tb_transaction_worker',
            'tb_transaction', 'tb_tank_qrcde', 'tb_car', 'tb_factory',
            'tb_hospital', 'tb_user', 'tb_waste_type',
        ] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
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

    public function test_renders_valid_narrow_png_for_tank_mode(): void
    {
        $now = now();
        DB::table('tb_hospital')->insert(['id' => 1, 'hospital_name' => 'รพ.ทดสอบ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_factory')->insert(['id' => 2, 'full_name' => 'ศูนย์กำจัดทดสอบ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_car')->insert(['id' => 3, 'car_no' => '51-5030', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_waste_type')->insert(['id' => 7, 'waste_name' => 'ขยะติดเชื้อ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_transaction')->insert([
            'id' => 42, 'ref_no' => 'TN-TEST', 'doc_date' => '2026-08-15',
            'hospital_id' => 1, 'factory_id' => 2, 'car_id' => 3, 'tankcar' => 'Y',
            'waste_type_id' => 7,
            'inactive' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('tb_transaction_dtl')->insert([
            ['transaction_id' => 42, 'inactive' => 0, 'seq' => 1, 'tank_weight' => 13.98, 'waste_weight' => 76.40, 'tank_waste_weight' => 90.38, 'created_at' => $now, 'updated_at' => $now],
            ['transaction_id' => 42, 'inactive' => 0, 'seq' => 2, 'tank_weight' => 14.02, 'waste_weight' => 87.70, 'tank_waste_weight' => 101.72, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $transaction = Transaction::query()->findOrFail(42);
        $svc = app(ThermalReceiptPngService::class);

        $full = $svc->renderPngBinary($transaction, 'full');
        $summary = $svc->renderPngBinary($transaction, 'summary');

        $this->assertNotNull($full);
        $this->assertNotNull($summary);
        $this->assertTrue(str_starts_with((string) $full, "\x89PNG\r\n\x1a\n"), 'output is a PNG');
        $infoFull = getimagesizefromstring((string) $full);
        $infoSummary = getimagesizefromstring((string) $summary);
        $this->assertNotFalse($infoFull);
        $this->assertNotFalse($infoSummary);
        $this->assertSame(576, $infoFull[0], 'receipt width is 58mm-style narrow');
        $this->assertGreaterThan(600, $infoFull[1], 'full receipt is a tall slip');
        $this->assertLessThan($infoFull[1], $infoSummary[1], 'summary slip is shorter than full');
    }

    public function test_renders_valid_png_for_bag_mode(): void
    {
        $now = now();
        DB::table('tb_hospital')->insert(['id' => 1, 'hospital_name' => 'รพ.ถุง', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_waste_type')->insert(['id' => 8, 'waste_name' => 'ขยะโควิด', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('tb_transaction')->insert([
            'id' => 50, 'hospital_id' => 1, 'tankcar' => 'N', 'qty' => 14,
            'waste_type_id' => 8,
            'inactive' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('tb_transaction_dtl')->insert([
            [
                'transaction_id' => 50, 'inactive' => 0, 'seq' => 1,
                'tank_weight' => 0, 'waste_weight' => 190.40, 'tank_waste_weight' => 190.40,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'transaction_id' => 50, 'inactive' => 0, 'seq' => 2,
                'tank_weight' => 0, 'waste_weight' => 207.50, 'tank_waste_weight' => 207.50,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $transaction = Transaction::query()->findOrFail(50);
        $service = app(ThermalReceiptPngService::class);
        $full = $service->renderPngBinary($transaction, 'full');
        $summary = $service->renderPngBinary($transaction, 'summary');

        $this->assertNotNull($full);
        $this->assertNotNull($summary);
        $fullInfo = getimagesizefromstring((string) $full);
        $summaryInfo = getimagesizefromstring((string) $summary);
        $this->assertNotFalse($fullInfo);
        $this->assertNotFalse($summaryInfo);
        $this->assertSame(576, $fullInfo[0]);
        $this->assertLessThan($fullInfo[1], $summaryInfo[1]);
    }
}
