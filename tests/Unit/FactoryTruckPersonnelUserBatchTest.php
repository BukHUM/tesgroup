<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Services\Factory\FactoryTruckOperationsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class FactoryTruckPersonnelUserBatchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['tb_transaction_worker', 'tb_transaction', 'tb_user'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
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
    }

    public function test_load_personnel_queries_users_once(): void
    {
        $driver = User::query()->create(['full_name' => 'คนขับ A', 'uname' => 'd1', 'inactive' => 0]);
        $worker = User::query()->create(['full_name' => 'พนักงาน B', 'uname' => 'w1', 'inactive' => 0]);

        $tx = Transaction::withoutEvents(function () use ($driver) {
            return Transaction::query()->create([
                'driver_id' => $driver->id,
                'inactive' => 0,
            ]);
        });

        TransactionWorker::query()->create([
            'transaction_id' => $tx->id,
            'user_id' => $worker->id,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        $userQueries = 0;
        DB::listen(function ($query) use (&$userQueries): void {
            if (preg_match('/from [`"]?tb_user[`"]?/i', $query->sql) === 1
                && stripos($query->sql, 'full_name') !== false) {
                $userQueries++;
            }
        });

        $service = app(FactoryTruckOperationsService::class);
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'loadPersonnelForTransactions');
        $method->setAccessible(true);
        $map = $method->invoke($service, [(int) $tx->id]);

        $this->assertSame(1, $userQueries);
        $this->assertSame('คนขับ A', $map[(int) $tx->id]['driver_name']);
        $this->assertSame(['พนักงาน B'], $map[(int) $tx->id]['worker_names']);
    }
}
