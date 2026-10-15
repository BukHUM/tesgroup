<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TransactionWriteGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class TransactionWriteGuardTest extends TestCase
{
    public function test_assert_unique_personnel_per_date_rejects_duplicate_dates(): void
    {
        $guard = new TransactionWriteGuard;

        $this->expectException(ValidationException::class);

        $guard->assertUniquePersonnelPerDateInBatch([
            ['doc_date' => '2026-10-15'],
            ['doc_date' => '2026-10-15'],
        ]);
    }

    public function test_assert_distinct_worker_slots_rejects_duplicates(): void
    {
        $guard = new TransactionWriteGuard;
        $request = Request::create('/transactions', 'POST', [
            'worker_id1' => 10,
            'worker_id2' => 10,
        ]);

        try {
            $guard->assertDistinctWorkerSlots($request);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('worker_id2', $e->errors());
        }
    }

    public function test_assert_unique_personnel_allows_distinct_dates(): void
    {
        $guard = new TransactionWriteGuard;

        $guard->assertUniquePersonnelPerDateInBatch([
            ['doc_date' => '2026-10-15'],
            ['doc_date' => '2026-10-16'],
        ]);

        $this->assertTrue(true);
    }
}
