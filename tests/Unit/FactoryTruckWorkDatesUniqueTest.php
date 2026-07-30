<?php

namespace Tests\Unit;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

/**
 * Regression: after map() to date strings, call unique() with a key callback
 * (Eloquent Collection::unique() without a key uses getKey() and 500s on strings).
 */
class FactoryTruckWorkDatesUniqueTest extends TestCase
{
    public function test_unique_work_dates_from_eloquent_collection_of_strings(): void
    {
        $rows = new EloquentCollection([
            new Transaction(['doc_date' => '2026-07-04']),
            new Transaction(['doc_date' => '2026-07-04']),
            new Transaction(['doc_date' => '2026-07-05']),
        ]);

        $viewDateNorm = '2026-07-30';

        $workDates = $rows
            ->map(fn (Transaction $tx) => Carbon::parse($tx->doc_date)->format('Y-m-d'))
            ->push($viewDateNorm)
            ->unique(fn (string $date) => $date)
            ->values()
            ->all();

        $this->assertSame(['2026-07-04', '2026-07-05', '2026-07-30'], $workDates);
    }
}
