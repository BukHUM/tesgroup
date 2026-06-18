<?php

namespace Tests\Unit;

use App\Services\TransactionDailyCrewService;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDailyCrewServiceTest extends TestCase
{
    private TransactionDailyCrewService $service;

    protected function setUp(): void
    {
        parent::setUp();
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
}
