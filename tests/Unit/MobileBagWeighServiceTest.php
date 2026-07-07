<?php

namespace Tests\Unit;

use App\Models\TransactionWorker;
use App\Services\Mobile\MobileBagWeighService;
use App\Support\TransactionCollectionMode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileBagWeighServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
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

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('tankcar', 1)->default('Y');
            $table->unsignedInteger('qty')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->string('qrcode')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->string('is_scan', 1)->default('N');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_save_bag_weigh_creates_single_detail_row_and_updates_qty(): void
    {
        $now = now();

        DB::table('tb_user')->insert([
            'id' => 5,
            'uname' => 'drv',
            'full_name' => 'Driver',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            'id' => 900,
            'qrcode' => TransactionCollectionMode::BAG_VIRTUAL_QRCODE,
            'tank_weight' => 0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'id' => 10,
            'waste_type_id' => 3,
            'tankcar' => 'N',
            'qty' => 0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tx = (object) DB::table('tb_transaction')->where('id', 10)->first();
        $transaction = new \App\Models\Transaction((array) $tx);
        $transaction->id = 10;
        $transaction->exists = true;

        $result = app(MobileBagWeighService::class)->save($transaction, 3, 25.5, 5);

        $this->assertTrue($result['ok']);
        $this->assertSame(3, (int) DB::table('tb_transaction')->where('id', 10)->value('qty'));

        $active = DB::table('tb_transaction_dtl')->where('transaction_id', 10)->where('inactive', 0)->get();
        $this->assertCount(1, $active);
        $row = $active->first();
        $this->assertSame(900, (int) $row->qr_id);
        $this->assertSame('25.50', number_format((float) $row->tank_waste_weight, 2, '.', ''));
        $this->assertStringContainsString('ถุงติดเชื้อ', (string) $row->qrcode);
        $this->assertSame('N', $row->is_scan);
    }

    public function test_rejects_non_bag_transaction(): void
    {
        $now = now();
        DB::table('tb_transaction')->insert([
            'id' => 11,
            'waste_type_id' => 3,
            'tankcar' => 'Y',
            'qty' => 0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tx = (object) DB::table('tb_transaction')->where('id', 11)->first();
        $transaction = new \App\Models\Transaction((array) $tx);
        $transaction->id = 11;
        $transaction->exists = true;

        $result = app(MobileBagWeighService::class)->save($transaction, 2, 10.0, 1);

        $this->assertFalse($result['ok']);
    }
}
