<?php

namespace Tests\Feature;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionBacklogResolutionService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class TransactionBacklogResolutionTest extends TestCase
{
    use SafeRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Backlog resolution DB tests require MySQL.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_cancel_marks_source_resolved(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14 10:00:00'));

        [$user, $source] = $this->seedBacklogTransaction();

        $result = app(TransactionBacklogResolutionService::class)->apply(
            [$source->id],
            'cancel',
            'customer_cancel',
            'ลูกค้าไม่ให้เก็บ',
            null,
            $user,
            'web',
            sendLine: false,
        );

        $this->assertSame(1, $result['processed']);
        $source->refresh();
        $this->assertSame(1, (int) $source->inactive);
        $this->assertNotNull($source->backlog_resolved_at);
        $this->assertDatabaseHas('tb_transaction_backlog_resolutions', [
            'source_transaction_id' => $source->id,
            'action' => 'cancel',
            'reason_code' => 'customer_cancel',
        ]);
    }

    public function test_merge_to_today_uses_existing_target(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14 10:00:00'));

        [$user, $source] = $this->seedBacklogTransaction(docDate: '2026-06-12');
        $target = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-06-14',
            'hospital_id' => $source->hospital_id,
            'factory_id' => $source->factory_id,
            'driver_id' => $source->driver_id,
            'car_id' => $source->car_id,
            'waste_type_id' => $source->waste_type_id,
            'created_by' => $user->id,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'time_out' => '090000',
            'recurrence_series_id' => (string) Str::uuid(),
            'recurrence_index' => 0,
        ]);

        $result = app(TransactionBacklogResolutionService::class)->apply(
            [$source->id],
            'merge_to_today',
            'route_combined',
            null,
            null,
            $user,
            'web',
            sendLine: false,
        );

        $this->assertSame(1, $result['processed']);
        $source->refresh();
        $target->refresh();

        $this->assertSame((int) $target->id, (int) $source->merged_into_transaction_id);
        $this->assertStringContainsString('[รวมรายการ]', (string) $target->note);
        $this->assertSame((int) $target->id, (int) $result['resolutions'][0]['target_transaction_id']);
    }

    /**
     * @return array{0: User, 1: Transaction}
     */
    private function seedBacklogTransaction(string $docDate = '2026-06-12'): array
    {
        $user = User::create([
            'uname' => 'backlog_'.Str::random(6),
            'full_name' => 'Backlog Tester',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);

        $hospital = Hospital::query()->first();
        if (! $hospital) {
            $this->markTestSkipped('Requires seeded hospital.');
        }

        $source = Transaction::create([
            'inactive' => 0,
            'doc_date' => $docDate,
            'hospital_id' => $hospital->id,
            'factory_id' => 1,
            'driver_id' => $user->id,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => $user->id,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'time_out' => '090000',
        ]);

        return [$user, $source];
    }
}
