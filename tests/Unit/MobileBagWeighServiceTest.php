<?php

namespace Tests\Unit;

use App\Models\Transaction;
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
        $transaction = new Transaction((array) $tx);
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
        $this->assertSame(3, (int) ($result['bag_count'] ?? 0));
        $this->assertEqualsWithDelta(25.5, (float) ($result['total_weight_kg'] ?? 0), 0.001);
    }

    public function test_save_appends_second_round_and_sums_qty_and_weight(): void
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
        $transaction = new Transaction((array) $tx);
        $transaction->id = 10;
        $transaction->exists = true;

        $service = app(MobileBagWeighService::class);
        $first = $service->save($transaction, 3, 25.5, 5);
        $this->assertTrue($first['ok']);

        $second = $service->save($transaction, 2, 10.25, 5);
        $this->assertTrue($second['ok']);
        $this->assertSame(5, (int) ($second['bag_count'] ?? 0));
        $this->assertEqualsWithDelta(35.75, (float) ($second['total_weight_kg'] ?? 0), 0.001);
        $this->assertSame(5, (int) DB::table('tb_transaction')->where('id', 10)->value('qty'));

        $active = DB::table('tb_transaction_dtl')
            ->where('transaction_id', 10)
            ->where('inactive', 0)
            ->orderBy('seq')
            ->get();
        $this->assertCount(2, $active);
        $this->assertSame(1, (int) $active[0]->seq);
        $this->assertSame(2, (int) $active[1]->seq);
        $this->assertSame('ถุงติดเชื้อ x3', (string) $active[0]->qrcode);
        $this->assertSame('ถุงติดเชื้อ x2', (string) $active[1]->qrcode);
        $this->assertSame(0, (int) DB::table('tb_transaction_dtl')->where('transaction_id', 10)->where('inactive', 1)->count());
    }

    public function test_save_replace_existing_inactivates_prior_rounds(): void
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
        $transaction = new Transaction((array) $tx);
        $transaction->id = 10;
        $transaction->exists = true;

        $service = app(MobileBagWeighService::class);
        $this->assertTrue($service->save($transaction, 3, 25.5, 5)['ok']);
        $this->assertTrue($service->save($transaction, 2, 10.0, 5)['ok']);

        $replaced = $service->save($transaction, 4, 40.0, 5, replaceExisting: true);
        $this->assertTrue($replaced['ok']);
        $this->assertSame(4, (int) ($replaced['bag_count'] ?? 0));
        $this->assertEqualsWithDelta(40.0, (float) ($replaced['total_weight_kg'] ?? 0), 0.001);
        $this->assertSame(4, (int) DB::table('tb_transaction')->where('id', 10)->value('qty'));

        $active = DB::table('tb_transaction_dtl')->where('transaction_id', 10)->where('inactive', 0)->get();
        $this->assertCount(1, $active);
        $this->assertSame('ถุงติดเชื้อ x4', (string) $active->first()->qrcode);
        $this->assertSame(2, (int) DB::table('tb_transaction_dtl')->where('transaction_id', 10)->where('inactive', 1)->count());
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
        $transaction = new Transaction((array) $tx);
        $transaction->id = 11;
        $transaction->exists = true;

        $result = app(MobileBagWeighService::class)->save($transaction, 2, 10.0, 1);

        $this->assertFalse($result['ok']);
    }

    public function test_save_works_when_dtl_has_no_qrcode_column(): void
    {
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->string('is_scan', 1)->default('N');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });
        \App\Support\SchemaCache::reset();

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
            'id' => 12,
            'waste_type_id' => 3,
            'tankcar' => 'N',
            'qty' => 0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tx = (object) DB::table('tb_transaction')->where('id', 12)->first();
        $transaction = new Transaction((array) $tx);
        $transaction->id = 12;
        $transaction->exists = true;

        $service = app(MobileBagWeighService::class);
        $first = $service->save($transaction, 1, 3.84, 5);
        $this->assertTrue($first['ok'], $first['message'] ?? 'first save failed');
        $this->assertSame(1, (int) ($first['bag_count'] ?? 0));
        $this->assertEqualsWithDelta(3.84, (float) ($first['total_weight_kg'] ?? 0), 0.001);

        $second = $service->save($transaction, 1, 2.16, 5);
        $this->assertTrue($second['ok'], $second['message'] ?? 'second save failed');
        $this->assertSame(2, (int) ($second['bag_count'] ?? 0));
        $this->assertEqualsWithDelta(6.0, (float) ($second['total_weight_kg'] ?? 0), 0.001);
        $this->assertSame(2, (int) DB::table('tb_transaction')->where('id', 12)->value('qty'));
    }
}
