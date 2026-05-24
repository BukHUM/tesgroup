<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionRecurrenceSeries;
use App\Services\TransactionRecurrenceSeriesBackfillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionRecurrenceSeriesBackfillServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array(env('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Backfill DB tests require MySQL (sqlite migrations incompatible).');
        }

        parent::setUp();
    }

    public function test_infers_weekly_frequency_from_seven_day_gaps(): void
    {
        $hospital = Hospital::create([
            'hospital_name' => 'Backfill Test Hospital',
            'inactive' => 0,
            'contract_end_date' => '2026-12-31',
        ]);

        $seriesId = (string) Str::uuid();
        foreach (['2026-01-05', '2026-01-12', '2026-01-19'] as $index => $date) {
            Transaction::create([
                'inactive' => 0,
                'doc_date' => $date,
                'hospital_id' => $hospital->id,
                'factory_id' => 1,
                'driver_id' => 1,
                'car_id' => 1,
                'waste_type_id' => 1,
                'created_by' => 1,
                'tankcar' => 'N',
                'qty' => 0,
                'recurrence_series_id' => $seriesId,
                'recurrence_index' => $index,
            ]);
        }

        app(TransactionRecurrenceSeriesBackfillService::class)->backfill($seriesId);

        $series = TransactionRecurrenceSeries::find($seriesId);
        $this->assertNotNull($series);
        $this->assertSame('weekly', $series->frequency);
        $this->assertNull($series->schedule_json);
    }

    public function test_skips_series_that_already_have_metadata(): void
    {
        $seriesId = (string) Str::uuid();
        TransactionRecurrenceSeries::create([
            'id' => $seriesId,
            'hospital_id' => 1,
            'factory_id' => 1,
            'frequency' => 'weekly',
            'doc_date_start' => '2026-01-05',
            'repeat_until' => '2026-01-19',
            'occurrence_count' => 1,
        ]);

        $result = app(TransactionRecurrenceSeriesBackfillService::class)->backfill($seriesId);

        $this->assertSame(0, $result['created']);
        $this->assertSame(0, $result['skipped']);
    }
}
