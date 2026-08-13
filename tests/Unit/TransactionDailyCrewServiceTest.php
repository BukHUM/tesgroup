<?php

namespace Tests\Unit;

use App\Models\Car;
use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Services\TransactionDailyCrewService;
use App\Services\TransactionPersonnelService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDailyCrewServiceTest extends TestCase
{
    private TransactionDailyCrewService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->service = app(TransactionDailyCrewService::class);
    }

    #[Test]
    public function submitted_worker_ids_are_sorted_and_skip_empty_slots(): void
    {
        $request = Request::create('/', 'POST', [
            'worker_id1' => 102,
            'worker_id2' => 0,
            'worker_id3' => 101,
        ]);

        $this->assertSame([101, 102], $this->service->submittedWorkerIdsFromRequest($request));
    }

    #[Test]
    public function workers_match_compares_sorted_unique_ids(): void
    {
        $request = Request::create('/', 'POST', [
            'worker_id1' => 102,
            'worker_id2' => 101,
            'worker_id3' => 0,
        ]);

        $submitted = $this->service->submittedWorkerIdsFromRequest($request);

        $this->assertTrue($this->service->workersMatch([1 => 101, 2 => 102], $submitted));
        $this->assertFalse($this->service->workersMatch([1 => 101, 2 => 103], $submitted));
        $this->assertFalse($this->service->workersMatch([1 => 101, 2 => 102, 3 => 103], $submitted));
    }

    #[Test]
    public function resolve_returns_null_for_invalid_input(): void
    {
        $this->assertNull($this->service->resolve(0, '2026-06-18'));
        $this->assertNull($this->service->resolve(10, ''));
    }

    #[Test]
    public function same_driver_second_trip_is_unlocked_until_first_row_exists(): void
    {
        $driver = $this->user('สุชาติ');
        $car1 = $this->car('ทบ.83-7344');
        $workerA = $this->user('A');
        $workerB = $this->user('B');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id, $workerB->id], 'TN-T1-1');

        $trip1 = $this->service->resolve((int) $driver->id, '2026-08-13', null, 1);
        $this->assertNotNull($trip1);
        $this->assertTrue($trip1['locked']);
        $this->assertSame((int) $car1->id, $trip1['car_id']);
        $this->assertSame('ทบ.83-7344', $trip1['car_no']);
        $this->assertSame([(int) $workerA->id, (int) $workerB->id], array_values($trip1['workers']));

        $this->assertNull($this->service->resolve((int) $driver->id, '2026-08-13', null, 2));
    }

    #[Test]
    public function same_driver_can_lock_different_car_and_crew_on_trip_two(): void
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
        $this->createTrip($driver->id, '2026-08-13', 2, $car2->id, [$workerA->id, $workerC->id], 'TN-T2-1');
        $this->createTrip($driver->id, '2026-08-13', 2, $car2->id, [$workerA->id, $workerC->id], 'TN-T2-2');

        $trip1 = $this->service->resolve((int) $driver->id, '2026-08-13', null, 1);
        $trip2 = $this->service->resolve((int) $driver->id, '2026-08-13', null, 2);

        $this->assertSame((int) $car1->id, $trip1['car_id']);
        $this->assertSame([(int) $workerA->id, (int) $workerB->id], array_values($trip1['workers']));

        $this->assertSame((int) $car2->id, $trip2['car_id']);
        $this->assertSame('ทบ.83-6861', $trip2['car_no']);
        $this->assertSame([(int) $workerA->id, (int) $workerC->id], array_values($trip2['workers']));

        $others = $this->service->otherTripsForDriverDate((int) $driver->id, '2026-08-13', 2);
        $this->assertCount(1, $others);
        $this->assertSame(1, $others[0]['trip_no']);
        $this->assertSame('ทบ.83-7344', $others[0]['car_no']);
    }

    #[Test]
    public function car_of_same_driver_other_trip_is_not_blocked(): void
    {
        $driver = $this->user('สุชาติ');
        $otherDriver = $this->user('คนขับอื่น');
        $car1 = $this->car('ทบ.83-7344');
        $car2 = $this->car('ทบ.83-6861');
        $foreignCar = $this->car('ทบ.99-0001');
        $workerA = $this->user('A');

        $this->createTrip($driver->id, '2026-08-13', 1, $car1->id, [$workerA->id], 'TN-T1-1');
        $this->createTrip($otherDriver->id, '2026-08-13', 1, $foreignCar->id, [], 'TN-OTHER');

        $blocked = $this->service->carIdsBlockedForDate('2026-08-13', null, (int) $driver->id);

        $this->assertContains((int) $foreignCar->id, $blocked);
        $this->assertNotContains((int) $car1->id, $blocked);
        $this->assertNotContains((int) $car2->id, $blocked);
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
