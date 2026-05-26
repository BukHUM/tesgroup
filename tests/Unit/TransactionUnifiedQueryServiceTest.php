<?php

namespace Tests\Unit;

use App\Services\TransactionUnifiedQueryService;
use App\Support\TransactionTables;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionUnifiedQueryServiceTest extends TestCase
{
    #[Test]
    public function resolve_index_table_uses_live_for_recent_date_range(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $request = Request::create('/transactions', 'GET', ['status' => 'pending']);
        $start = now()->subDays(7)->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::liveTransactions(), $table);
    }

    #[Test]
    public function resolve_index_table_uses_unified_for_overdue_status(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);

        $request = Request::create('/transactions', 'GET', ['status' => 'overdue']);
        $start = now()->subDays(7)->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::allTransactions(), $table);
    }

    #[Test]
    public function resolve_index_table_uses_unified_when_searching(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);

        $request = Request::create('/transactions', 'GET', ['search' => 'TN-0001']);
        $start = now()->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::allTransactions(), $table);
    }
}
