<?php

namespace Tests\Feature;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionRecurrenceSeries;
use App\Models\User;
use App\Services\TransactionRecurrenceSeriesBackfillService;
use App\Services\TransactionRecurrenceSeriesService;
use App\Services\TransactionRecurrenceService;
use App\Services\TransactionSeriesUpdateService;
use Illuminate\Support\Str;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class TransactionRecurrenceSeriesTest extends TestCase
{
    use SafeRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Transaction recurrence DB tests require MySQL (sqlite migrations incompatible).');
        }
    }

    public function test_single_scope_update_changes_only_anchor(): void
    {
        [$seriesId, $rows] = $this->seedWeeklySeries(driverId: 10);
        $anchor = $rows[1];

        $service = app(TransactionSeriesUpdateService::class);
        $result = $service->apply($anchor, 'single', [
            'driver_id' => 99,
            'worker_id1' => null,
            'worker_id2' => null,
            'worker_id3' => null,
            'worker_id4' => null,
            'worker_id5' => null,
            'car_id' => 1,
            'time_in' => '090000',
            'time_out' => '100000',
        ], 1);

        $this->assertSame(1, $result['updated_count']);
        $this->assertSame(99, (int) Transaction::find($anchor->id)->driver_id);
        $this->assertSame(10, (int) Transaction::find($rows[0]->id)->driver_id);
        $this->assertSame(10, (int) Transaction::find($rows[2]->id)->driver_id);
        $this->assertTrue((bool) Transaction::find($anchor->id)->recurrence_overridden);
    }

    public function test_bulk_scope_updates_following_editable_rows(): void
    {
        [, $rows] = $this->seedWeeklySeries(driverId: 10);
        $anchor = $rows[1];

        $service = app(TransactionSeriesUpdateService::class);
        $result = $service->apply($anchor, 'this_and_following', [
            'driver_id' => 88,
            'worker_id1' => null,
            'worker_id2' => null,
            'worker_id3' => null,
            'worker_id4' => null,
            'worker_id5' => null,
            'car_id' => 1,
            'time_in' => '090000',
            'time_out' => '100000',
        ], 1);

        $this->assertSame(2, $result['updated_count']);
        $this->assertSame(10, (int) Transaction::find($rows[0]->id)->driver_id);
        $this->assertSame(88, (int) Transaction::find($rows[1]->id)->driver_id);
        $this->assertSame(88, (int) Transaction::find($rows[2]->id)->driver_id);
    }

    public function test_bulk_scope_skips_completed_siblings(): void
    {
        [, $rows] = $this->seedWeeklySeries(driverId: 10);
        $rows[2]->update(['completed_at' => now()]);
        $anchor = $rows[1]->fresh();

        $preview = app(TransactionSeriesUpdateService::class)->preview($anchor, 'this_and_following');

        $this->assertSame(1, $preview['will_update_count']);
        $this->assertSame(1, $preview['skipped_count']);
        $this->assertSame((int) $rows[2]->id, $preview['skipped'][0]['id']);
    }

    public function test_delete_following_scope_removes_editable_rows_only(): void
    {
        [, $rows] = $this->seedWeeklySeries();
        $rows[2]->update(['completed_at' => now()]);
        $anchor = $rows[1]->fresh();

        $result = app(TransactionSeriesUpdateService::class)->deleteTargets(
            \App\Support\TransactionEditEligibility::seriesCandidates($anchor, 'this_and_following')
        );

        $this->assertSame(1, $result['deleted_count']);
        $this->assertSame(1, $result['skipped_count']);
        $this->assertNotNull(Transaction::find($rows[0]->id));
        $this->assertNull(Transaction::find($rows[1]->id));
        $this->assertNotNull(Transaction::find($rows[2]->id));
    }

    public function test_backfill_creates_metadata_for_legacy_series(): void
    {
        [$seriesId] = $this->seedWeeklySeries(withMetadata: false);

        $this->assertNull(TransactionRecurrenceSeries::find($seriesId));

        $result = app(TransactionRecurrenceSeriesBackfillService::class)->backfill($seriesId);

        $this->assertSame(1, $result['created']);
        $series = TransactionRecurrenceSeries::find($seriesId);
        $this->assertNotNull($series);
        $this->assertSame('weekly', $series->frequency);
        $this->assertSame(3, $series->occurrence_count);
    }

    public function test_extend_works_after_backfill(): void
    {
        [$seriesId, $rows] = $this->seedWeeklySeries(withMetadata: false);
        app(TransactionRecurrenceSeriesBackfillService::class)->backfill($seriesId);

        $series = TransactionRecurrenceSeries::find($seriesId);
        $series->update(['repeat_until' => '2026-07-31']);

        $this->actingAs($this->createTestUser());

        $result = app(TransactionRecurrenceSeriesService::class)->extend(
            $seriesId,
            app(TransactionRecurrenceService::class),
        );

        $this->assertGreaterThan(0, $result['created_count']);
        $this->assertGreaterThan(3, Transaction::where('recurrence_series_id', $seriesId)->count());
        $this->assertNotNull(Transaction::find($rows[2]->id));
    }

    public function test_destroy_endpoint_accepts_delete_scope(): void
    {
        [, $rows] = $this->seedWeeklySeries();
        $user = $this->createTestUser();
        $anchor = $rows[1];

        $response = $this->actingAs($user)
            ->delete(route('transactions.destroy', $anchor), [
                'delete_scope' => 'this_and_following',
            ]);

        $response->assertRedirect();
        $this->assertNull(Transaction::find($rows[1]->id));
        $this->assertNull(Transaction::find($rows[2]->id));
        $this->assertNotNull(Transaction::find($rows[0]->id));
    }

    public function test_delete_entire_series_scope_removes_all_editable_rows(): void
    {
        [$seriesId, $rows] = $this->seedWeeklySeries();
        $rows[2]->update(['completed_at' => now()]);
        $anchor = $rows[1]->fresh();

        $result = app(TransactionSeriesUpdateService::class)->deleteTargets(
            \App\Support\TransactionEditEligibility::seriesCandidates($anchor, 'entire_series')
        );

        $this->assertSame(2, $result['deleted_count']);
        $this->assertSame(1, $result['skipped_count']);
        $this->assertNull(Transaction::find($rows[0]->id));
        $this->assertNull(Transaction::find($rows[1]->id));
        $this->assertNotNull(Transaction::find($rows[2]->id));
        $this->assertNotNull(TransactionRecurrenceSeries::find($seriesId));
    }

    public function test_destroy_endpoint_accepts_entire_series_scope(): void
    {
        [$seriesId, $rows] = $this->seedWeeklySeries();
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->delete(route('transactions.destroy', $rows[0]), [
                'delete_scope' => 'entire_series',
            ]);

        $response->assertRedirect();
        $this->assertNull(Transaction::find($rows[0]->id));
        $this->assertNull(Transaction::find($rows[1]->id));
        $this->assertNull(Transaction::find($rows[2]->id));
        $this->assertNull(TransactionRecurrenceSeries::find($seriesId));
    }

    /**
     * @return array{0: string, 1: list<Transaction>}
     */
    private function seedWeeklySeries(int $driverId = 10, bool $withMetadata = true): array
    {
        $hospital = Hospital::create([
            'hospital_name' => 'Test Hospital '.Str::random(4),
            'inactive' => 0,
            'contract_end_date' => '2026-12-31',
        ]);
        $hospitalId = (int) $hospital->id;

        $seriesId = (string) Str::uuid();
        $dates = ['2026-06-01', '2026-06-08', '2026-06-15'];
        $rows = [];
        $anchorId = null;

        foreach ($dates as $index => $date) {
            $row = Transaction::create([
                'inactive' => 0,
                'doc_date' => $date,
                'hospital_id' => $hospitalId,
                'factory_id' => 1,
                'driver_id' => $driverId,
                'car_id' => 1,
                'waste_type_id' => 1,
                'created_by' => 1,
                'tankcar' => 'N',
                'qty' => 0,
                'time_in' => '080000',
                'time_out' => '090000',
                'recurrence_series_id' => $seriesId,
                'recurrence_index' => $index,
                'ref_transaction_id' => $index > 0 ? $anchorId : null,
            ]);
            if ($index === 0) {
                $anchorId = $row->id;
            }
            $rows[] = $row;
        }

        if ($withMetadata) {
            TransactionRecurrenceSeries::create([
                'id' => $seriesId,
                'hospital_id' => $hospitalId,
                'factory_id' => 1,
                'anchor_transaction_id' => $anchorId,
                'frequency' => 'weekly',
                'schedule_json' => null,
                'doc_date_start' => $dates[0],
                'repeat_until' => '2026-06-15',
                'occurrence_count' => 3,
                'created_by' => 1,
            ]);
        }

        return [$seriesId, $rows];
    }

    private function createTestUser(): User
    {
        return User::create([
            'uname' => 'test_'.Str::random(6),
            'full_name' => 'Test User',
            'email' => 'test_'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
    }
}
