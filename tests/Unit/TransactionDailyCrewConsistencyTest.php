<?php

namespace Tests\Unit;

use App\Http\Controllers\TransactionController;
use App\Models\Car;
use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Services\TransactionPerformanceService;
use App\Services\TransactionPersonnelService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDailyCrewConsistencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function same_trip_rejects_different_car(): void
    {
        $driver = $this->user('สุชาติ');
        $car1 = $this->car('ทบ.83-7344');
        $car2 = $this->car('ทบ.83-6861');
        $workerA = $this->user('A');
        $workerB = $this->user('B');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-1');

        $this->expectException(ValidationException::class);
        $this->assertCrew([
            'doc_date' => '2026-08-13',
            'driver_id' => $driver->id,
            'trip_no' => 1,
            'car_id' => $car2->id,
            'worker_id1' => $workerA->id,
            'worker_id2' => $workerB->id,
        ]);
    }

    #[Test]
    public function same_trip_accepts_matching_car_and_crew(): void
    {
        $driver = $this->user('สุชาติ');
        $car1 = $this->car('ทบ.83-7344');
        $workerA = $this->user('A');
        $workerB = $this->user('B');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-1');
        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-2');

        $this->assertCrew([
            'doc_date' => '2026-08-13',
            'driver_id' => $driver->id,
            'trip_no' => 1,
            'car_id' => $car1->id,
            'worker_id1' => $workerA->id,
            'worker_id2' => $workerB->id,
        ]);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function second_trip_allows_new_car_and_partial_crew_change(): void
    {
        $driver = $this->user('สุชาติ');
        $car1 = $this->car('ทบ.83-7344');
        $car2 = $this->car('ทบ.83-6861');
        $workerA = $this->user('A');
        $workerB = $this->user('B');
        $workerC = $this->user('C');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-1');
        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-2');
        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-3');

        $this->assertCrew([
            'doc_date' => '2026-08-13',
            'driver_id' => $driver->id,
            'trip_no' => 2,
            'car_id' => $car2->id,
            'worker_id1' => $workerA->id,
            'worker_id2' => $workerC->id,
        ]);

        $this->createTrip($driver->id, '2026-08-13', 2, $car2->id, [$workerA->id, $workerC->id], 'TN-T2-1');

        $this->assertCrew([
            'doc_date' => '2026-08-13',
            'driver_id' => $driver->id,
            'trip_no' => 2,
            'car_id' => $car2->id,
            'worker_id1' => $workerA->id,
            'worker_id2' => $workerC->id,
        ]);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function second_trip_second_row_rejects_different_car(): void
    {
        $driver = $this->user('สุชาติ');
        $car1 = $this->car('ทบ.83-7344');
        $car2 = $this->car('ทบ.83-6861');
        $car3 = $this->car('ทบ.00-1111');
        $workerA = $this->user('A');
        $workerC = $this->user('C');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id], 'TN-T1-1');
        $this->createTrip($driver->id, '2026-08-13', 2, $car2->id, [$workerA->id, $workerC->id], 'TN-T2-1');

        $this->expectException(ValidationException::class);
        $this->assertCrew([
            'doc_date' => '2026-08-13',
            'driver_id' => $driver->id,
            'trip_no' => 2,
            'car_id' => $car3->id,
            'worker_id1' => $workerA->id,
            'worker_id2' => $workerC->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertCrew(array $input): void
    {
        $performance = Mockery::mock(TransactionPerformanceService::class);
        $controller = new TransactionController($performance);
        $method = new \ReflectionMethod($controller, 'assertDailyCrewConsistency');
        $method->setAccessible(true);
        $method->invoke($controller, Request::create('/transactions', 'POST', $input));
    }

    private function user(string $name): User
    {
        return User::query()->create([
            'uname' => 'u_'.uniqid(),
            'full_name' => $name,
            'password' => 'secret',
            'inactive' => 0,
        ]);
    }

    private function car(string $carNo): Car
    {
        return Car::query()->create([
            'car_no' => $carNo,
            'inactive' => 0,
        ]);
    }

    /**
     * @param  list<int>  $workerIds
     */
    private function createTrip(int $driverId, string $date, int $tripNo, int $carId, array $workerIds, string $ref): Transaction
    {
        $tx = Transaction::withoutEvents(function () use ($driverId, $date, $tripNo, $carId, $ref) {
            return Transaction::query()->create([
                'ref_no' => $ref,
                'doc_date' => $date,
                'trip_no' => $tripNo,
                'driver_id' => $driverId,
                'car_id' => $carId,
                'inactive' => 0,
            ]);
        });

        foreach (array_values($workerIds) as $index => $userId) {
            TransactionWorker::query()->create([
                'transaction_id' => $tx->id,
                'user_id' => $userId,
                'role' => TransactionWorker::ROLE_WORKER,
                'seq' => $index + 1,
                'inactive' => 0,
            ]);
        }

        return $tx;
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->date('doc_date');
            $table->unsignedTinyInteger('trip_no')->default(1);
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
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

        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->increments('id');
                $table->string('uname')->nullable();
                $table->string('full_name')->nullable();
                $table->string('password')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_car')) {
            Schema::create('tb_car', function (Blueprint $table) {
                $table->increments('id');
                $table->string('car_no')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        SchemaCache::reset();

        $prop = (new \ReflectionClass(TransactionPersonnelService::class))
            ->getProperty('transactionWorkerTableExists');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }
}
