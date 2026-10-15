<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\QueryMonitor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Concerns\AssertsQueries;
use Tests\TestCase;

final class QueryMonitorAssertsQueriesTest extends TestCase
{
    use AssertsQueries;

    public function test_assert_query_helpers_detect_duplicates_and_count(): void
    {
        Schema::dropIfExists('tmp_query_monitor');
        Schema::create('tmp_query_monitor', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        $this->trackQueries(function (): void {
            DB::table('tmp_query_monitor')->count();
            DB::table('tmp_query_monitor')->count();
        });

        $this->assertQueryCountAtMost(2);
        $this->assertGreaterThanOrEqual(2, $this->app->make(QueryMonitor::class)->total());

        $caught = false;
        try {
            $this->assertNoDuplicateQueries();
        } catch (AssertionFailedError) {
            $caught = true;
        }

        $this->assertTrue($caught, 'Expected duplicate queries to be detected.');
    }
}
