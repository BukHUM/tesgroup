<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionSign;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Services\TransactionPersonnelService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionShowEagerLoadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'tb_transaction_sign',
            'tb_transaction_worker',
            'tb_transaction',
            'tb_user',
            'tb_waste_type',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('user_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20)->default('worker');
            $table->unsignedInteger('seq')->default(1);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedInteger('seq')->default(1);
            $table->string('sign_name')->nullable();
            $table->longText('sign_image')->nullable();
            $table->string('sign_type')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('chk_address')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_show_style_eager_load_avoids_extra_user_and_signature_queries(): void
    {
        $driver = User::query()->create([
            'full_name' => 'คนขับทดสอบ',
            'uname' => 'drv1',
            'user_code' => 'D1',
            'inactive' => 0,
        ]);

        $transaction = Transaction::withoutEvents(function () use ($driver) {
            return Transaction::query()->create([
                'driver_id' => $driver->id,
                'inactive' => 0,
                'doc_date' => '2026-07-13',
            ]);
        });

        TransactionWorker::query()->create([
            'transaction_id' => $transaction->id,
            'user_id' => $driver->id,
            'role' => TransactionWorker::ROLE_DRIVER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        TransactionSign::query()->create([
            'transaction_id' => $transaction->id,
            'seq' => 1,
            'sign_name' => 'ผู้รับ',
            'sign_image' => null,
            'inactive' => 0,
        ]);

        // Mirror TransactionController::show relation set (without nested wasteType).
        $loaded = Transaction::with([
            'transactionWorkers' => fn ($query) => $query
                ->where('inactive', 0)
                ->with('user:id,full_name,uname,user_code'),
            'signatures',
        ])->findOrFail($transaction->id);

        $userQueries = 0;
        $signQueries = 0;
        $wasteTypeListQueries = 0;
        DB::listen(function ($query) use (&$userQueries, &$signQueries, &$wasteTypeListQueries): void {
            $sql = $query->sql;
            if (preg_match('/from [`"]?tb_user[`"]?/i', $sql) === 1) {
                $userQueries++;
            }
            if (preg_match('/from [`"]?tb_transaction_sign[`"]?/i', $sql) === 1) {
                $signQueries++;
            }
            if (preg_match('/from [`"]?tb_waste_type[`"]?/i', $sql) === 1
                && stripos($sql, 'inactive') !== false) {
                $wasteTypeListQueries++;
            }
        });

        $this->assertTrue($loaded->relationLoaded('signatures'));
        $this->assertCount(1, $loaded->signatures);

        $resolvedDriver = app(TransactionPersonnelService::class)->resolveDriverUser($loaded);
        $this->assertNotNull($resolvedDriver);
        $this->assertSame('คนขับทดสอบ', $resolvedDriver->full_name);

        // No lazy signature query, no extra user lookup, no WasteType::active() scan.
        $this->assertSame(0, $signQueries);
        $this->assertSame(0, $userQueries);
        $this->assertSame(0, $wasteTypeListQueries);
    }
}
