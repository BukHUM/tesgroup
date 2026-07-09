<?php

namespace Tests\Unit;

use App\Services\TransactionUnifiedQueryService;
use App\Support\TransactionTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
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

    #[Test]
    public function index_stats_aggregates_card_counts_in_one_query(): void
    {
        $this->createTransactionTableForStats();

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'doc_date' => $tomorrow,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => now(),
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => now(),
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'doc_date' => $yesterday,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $request = Request::create('/transactions', 'GET');
        $stats = app(TransactionUnifiedQueryService::class)->indexStats($request, $today, $tomorrow);
        $cards = collect($stats['cards'])->keyBy('filter_value');

        $this->assertSame(4, $stats['total_for_percent']);
        $this->assertSame(4, $cards['']['value']);
        $this->assertSame(1, $cards['scheduled']['value']);
        $this->assertSame(1, $cards['pending']['value']);
        $this->assertSame(1, $cards['in_progress']['value']);
        $this->assertSame(1, $cards['completed']['value']);
        $this->assertSame(1, $cards['overdue']['value']);
    }

    private function createTransactionTableForStats(): void
    {
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->date('doc_date')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('backlog_resolved_at')->nullable();
            $table->timestamps();
        });
    }
}
