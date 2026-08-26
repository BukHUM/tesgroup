<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Services\TransactionDailyPersonnelBlockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDailyPersonnelBlockServiceTest extends TestCase
{
    private TransactionDailyPersonnelBlockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->date('doc_date');
            $table->unsignedTinyInteger('trip_no')->default(1);
            $table->unsignedBigInteger('driver_id')->nullable();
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

        $this->service = app(TransactionDailyPersonnelBlockService::class);
    }

    #[Test]
    public function blocks_driver_already_assigned_on_same_date(): void
    {
        Transaction::query()->create([
            'ref_no' => 'TN-TEST-001',
            'doc_date' => '2026-07-07',
            'driver_id' => 100,
            'inactive' => 0,
        ]);

        $this->assertSame([100], $this->service->blockedUserIdsOnDate('2026-07-07'));
        $conflict = $this->service->findConflict(100, '2026-07-07');
        $this->assertNotNull($conflict);
        $this->assertSame('driver', $conflict['role']);
        $this->assertSame(100, $conflict['driver_id']);
        $this->assertSame('TN-TEST-001', $conflict['ref_display']);
        $this->assertTrue($this->service->isReusableOnSameCrew($conflict, 100, 100));
        $this->assertFalse($this->service->isReusableOnSameCrew($conflict, 999, 100));
    }

    #[Test]
    public function blocks_worker_already_assigned_on_same_date(): void
    {
        $tx = Transaction::query()->create([
            'ref_no' => 'TN-TEST-002',
            'doc_date' => '2026-07-07',
            'driver_id' => 200,
            'inactive' => 0,
        ]);

        TransactionWorker::query()->create([
            'transaction_id' => $tx->id,
            'user_id' => 300,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        $this->assertContains(300, $this->service->blockedUserIdsOnDate('2026-07-07'));
        $conflict = $this->service->findConflict(300, '2026-07-07');
        $this->assertNotNull($conflict);
        $this->assertSame('worker', $conflict['role']);
        $this->assertSame(200, $conflict['driver_id']);
    }

    #[Test]
    public function same_crew_worker_is_reusable_for_same_driver(): void
    {
        $tx = Transaction::query()->create([
            'ref_no' => 'TN-TEST-005',
            'doc_date' => '2026-07-07',
            'driver_id' => 200,
            'inactive' => 0,
        ]);

        TransactionWorker::query()->create([
            'transaction_id' => $tx->id,
            'user_id' => 300,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        $conflict = $this->service->findConflict(300, '2026-07-07');
        $this->assertNotNull($conflict);
        $this->assertTrue($this->service->isReusableOnSameCrew($conflict, 200, 300));
        $this->assertFalse($this->service->isReusableOnSameCrew($conflict, 999, 300));
    }

    #[Test]
    public function worker_on_other_crew_is_not_reusable(): void
    {
        $tx = Transaction::query()->create([
            'ref_no' => 'TN-TEST-006',
            'doc_date' => '2026-07-07',
            'driver_id' => 200,
            'inactive' => 0,
        ]);

        TransactionWorker::query()->create([
            'transaction_id' => $tx->id,
            'user_id' => 300,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        $conflict = $this->service->findConflict(300, '2026-07-07');
        $this->assertFalse($this->service->isReusableOnSameCrew($conflict, 201, 300));
    }

    #[Test]
    public function excludes_current_transaction_when_editing(): void
    {
        $tx = Transaction::query()->create([
            'ref_no' => 'TN-TEST-003',
            'doc_date' => '2026-07-07',
            'driver_id' => 400,
            'inactive' => 0,
        ]);

        $this->assertSame([], $this->service->blockedUserIdsOnDate('2026-07-07', [(int) $tx->id]));
        $this->assertNull($this->service->findConflict(400, '2026-07-07', [(int) $tx->id]));
    }

    #[Test]
    public function worker_on_one_transaction_blocks_driver_on_another_same_day(): void
    {
        $tx = Transaction::query()->create([
            'ref_no' => 'TN-TEST-004',
            'doc_date' => '2026-07-07',
            'driver_id' => 500,
            'inactive' => 0,
        ]);

        TransactionWorker::query()->create([
            'transaction_id' => $tx->id,
            'user_id' => 600,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 2,
            'inactive' => 0,
        ]);

        $conflict = $this->service->findConflict(600, '2026-07-07');
        $this->assertNotNull($conflict);
        $this->assertSame('worker', $conflict['role']);
        $this->assertSame(500, $conflict['driver_id']);
        // พนักงานของทีม 500 ไปเป็นคนขับคนละทีมไม่ได้ผ่าน isReusable
        $this->assertFalse($this->service->isReusableOnSameCrew($conflict, 600, 600));
    }

    #[Test]
    public function repeated_conflict_lookups_on_same_date_query_transactions_once(): void
    {
        Transaction::query()->create([
            'ref_no' => 'TN-MEMO-001',
            'doc_date' => '2026-08-26',
            'driver_id' => 900,
            'inactive' => 0,
        ]);

        $headerQueries = 0;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$headerQueries): void {
            $sql = strtolower(preg_replace('/\s+/', ' ', $query->sql) ?? '');
            if (str_starts_with(ltrim($sql), 'select')
                && preg_match('/from [`"]?tb_transaction[`"]?/i', $sql) === 1
                && ! str_contains($sql, 'tb_transaction_worker')) {
                $headerQueries++;
            }
        });

        $this->service->findConflict(900, '2026-08-26');
        $this->service->findConflict(901, '2026-08-26');
        $this->service->findConflict(902, '2026-08-26');
        $this->service->blockedUserIdsOnDate('2026-08-26');

        $this->assertSame(1, $headerQueries);
    }

    #[Test]
    public function worker_can_reuse_across_trips_of_same_driver_but_not_other_driver(): void
    {
        $trip1 = Transaction::query()->create([
            'ref_no' => 'TN-TRIP-1',
            'doc_date' => '2026-08-13',
            'trip_no' => 1,
            'driver_id' => 700,
            'inactive' => 0,
        ]);
        TransactionWorker::query()->create([
            'transaction_id' => $trip1->id,
            'user_id' => 800,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);
        TransactionWorker::query()->create([
            'transaction_id' => $trip1->id,
            'user_id' => 801,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 2,
            'inactive' => 0,
        ]);

        $trip2 = Transaction::query()->create([
            'ref_no' => 'TN-TRIP-2',
            'doc_date' => '2026-08-13',
            'trip_no' => 2,
            'driver_id' => 700,
            'inactive' => 0,
        ]);
        TransactionWorker::query()->create([
            'transaction_id' => $trip2->id,
            'user_id' => 800,
            'role' => TransactionWorker::ROLE_WORKER,
            'seq' => 1,
            'inactive' => 0,
        ]);

        $conflictA = $this->service->findConflict(800, '2026-08-13');
        $this->assertTrue($this->service->isReusableOnSameCrew($conflictA, 700, 800));
        $this->assertFalse($this->service->isReusableOnSameCrew($conflictA, 999, 800));

        $conflictB = $this->service->findConflict(801, '2026-08-13');
        $this->assertTrue($this->service->isReusableOnSameCrew($conflictB, 700, 801));
        $this->assertFalse($this->service->isReusableOnSameCrew($conflictB, 999, 801));
    }
}
