<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Services\TransactionPersonnelService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionPersonnelServiceTest extends TestCase
{
    #[Test]
    public function resolve_driver_from_legacy_column(): void
    {
        $transaction = new Transaction(['driver_id' => 5]);
        $transaction->id = 1;

        $this->assertSame(5, app(TransactionPersonnelService::class)->resolveDriverId($transaction));
    }

    #[Test]
    public function resolve_worker_from_junction(): void
    {
        $transaction = new Transaction();
        $transaction->id = 1;

        $transaction->setRelation('transactionWorkers', collect([
            new TransactionWorker([
                'user_id' => 7,
                'role' => TransactionWorker::ROLE_WORKER,
                'seq' => 2,
                'inactive' => 0,
            ]),
        ]));

        $this->assertSame(7, app(TransactionPersonnelService::class)->resolveWorkerId($transaction, 2));
    }

    #[Test]
    public function resolve_driver_prefers_junction_when_relation_loaded(): void
    {
        $transaction = new Transaction(['driver_id' => 1]);
        $transaction->id = 99;
        $transaction->setRelation('transactionWorkers', collect([
            new TransactionWorker([
                'transaction_id' => 99,
                'user_id' => 42,
                'role' => TransactionWorker::ROLE_DRIVER,
                'seq' => 1,
                'inactive' => 0,
            ]),
        ]));

        $this->assertSame(42, app(TransactionPersonnelService::class)->resolveDriverId($transaction));
    }
}
