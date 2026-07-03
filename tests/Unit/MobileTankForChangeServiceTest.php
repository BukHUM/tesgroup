<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankForChangeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankForChangeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_tank_qrcde');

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
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_loads_truck_bins_with_prepare_tn_id_not_transaction_id(): void
    {
        $now = now();

        DB::table('tb_tank_qrcde')->insert([
            'id' => 10,
            'qrcode' => 'BIN-001',
            'tank_code' => 'BIN-001',
            'tank_weight' => 15,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'qr_id' => 10,
            'qr' => 'BIN-001',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 26,
            'tank_weight' => 15,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = app(MobileTankForChangeService::class)->build([
            'group1' => 'hos',
            'gid1' => 5,
            'group2' => 'car',
            'gid2' => 26,
            'tnid' => 999,
        ]);

        $this->assertCount(1, $payload['group2']);
        $this->assertSame('BIN-001', $payload['group2'][0]['qr']);
        $this->assertSame(1, $payload['qty_scan']);
        $this->assertSame([], $payload['group1']);
    }
}
