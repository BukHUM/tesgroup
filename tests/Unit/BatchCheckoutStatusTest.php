<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\TransactionCollectionPhoto;
use App\Models\TransactionCustomerConfirmation;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class BatchCheckoutStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_sign_mode')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('tankcar', 1)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('kind')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('portal_deferred_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('sign_type', 16);
            $table->unsignedTinyInteger('inactive')->default(0);
        });
    }

    public function test_batch_checkout_uses_bounded_queries_not_per_id_loop(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'customer_sign_mode' => 'pin',
            'inactive' => 0,
        ]);

        $readyId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'tankcar' => 'Y',
            'inactive' => 0,
        ]);
        $missingWeightId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'tankcar' => 'Y',
            'inactive' => 0,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $readyId,
            'tank_waste_weight' => 12.5,
            'inactive' => 0,
        ]);

        TransactionCollectionPhoto::query()->create([
            'transaction_id' => $readyId,
            'kind' => 'before',
            'inactive' => 0,
        ]);

        TransactionCustomerConfirmation::query()->create([
            'transaction_id' => $readyId,
            'confirmed_at' => now(),
        ]);

        DB::table('tb_transaction_sign')->insert([
            'transaction_id' => $readyId,
            'sign_type' => 'tes',
            'inactive' => 0,
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $result = app(TransactionCustomerConfirmationService::class)
            ->batchCheckoutStatus([$readyId, $missingWeightId]);

        $queryCount = count(DB::getQueryLog());

        $this->assertLessThanOrEqual(8, $queryCount, 'Expected a bounded batch of queries, got '.$queryCount);
        $this->assertTrue($result[$readyId]['checkout_ready']);
        $this->assertFalse($result[$missingWeightId]['checkout_ready']);
        $this->assertSame('ยังไม่ชั่งน้ำหนัก', $result[$missingWeightId]['checkout_hint']);
    }
}
