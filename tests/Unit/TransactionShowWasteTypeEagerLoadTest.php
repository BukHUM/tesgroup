<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\WasteType;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionShowWasteTypeEagerLoadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['tb_transaction_dtl', 'tb_transaction', 'tb_waste_type'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedInteger('seq')->default(1);
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->nullable();
            $table->decimal('waste_weight', 10, 2)->nullable();
            $table->decimal('tank_waste_weight', 10, 2)->nullable();
            $table->string('is_scan', 1)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_show_eager_load_queries_waste_type_once_when_header_and_details_share_id(): void
    {
        $wasteType = WasteType::query()->create([
            'waste_name' => 'มูลฝอยติดเชื้อ',
            'inactive' => 0,
        ]);

        $transaction = Transaction::withoutEvents(function () use ($wasteType) {
            return Transaction::query()->create([
                'inactive' => 0,
                'doc_date' => '2026-07-13',
                'waste_type_id' => $wasteType->id,
            ]);
        });

        TransactionDtl::query()->create([
            'transaction_id' => $transaction->id,
            'seq' => 1,
            'waste_type_id' => $wasteType->id,
            'tank_weight' => 10,
            'waste_weight' => 5,
            'tank_waste_weight' => 15,
            'is_scan' => 'Y',
            'inactive' => 0,
        ]);

        $wasteTypeQueries = 0;
        DB::listen(function ($query) use (&$wasteTypeQueries): void {
            if (preg_match('/from [`"]?tb_waste_type[`"]?/i', $query->sql) !== 1) {
                return;
            }
            if (stripos($query->sql, ' where ') === false) {
                return;
            }
            $wasteTypeQueries++;
        });

        // Mirrors TransactionController::show relation set (without nested details.wasteType).
        $loaded = Transaction::with([
            'wasteType:id,waste_name',
            'details' => function ($query) {
                $query->select('id', 'transaction_id', 'seq', 'waste_type_id', 'qr_id',
                    'tank_weight', 'waste_weight', 'tank_waste_weight',
                    'is_scan', 'inactive')
                    ->where('inactive', 0)
                    ->whereNull('delete_at')
                    ->orderBy('seq');
            },
        ])->findOrFail($transaction->id);

        $this->assertSame(1, $wasteTypeQueries);
        $this->assertTrue($loaded->relationLoaded('wasteType'));
        $this->assertSame($wasteType->waste_name, $loaded->wasteType?->waste_name);
        $this->assertCount(1, $loaded->details);
    }
}
