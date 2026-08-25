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
        // ต้องเช็คก่อน parent::setUp() — migration ของโปรเจกต์รันได้เฉพาะ MySQL
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        if (! in_array((string) $connection, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Backlog resolution DB tests require MySQL (phpunit.mysql.xml).');
        }

        parent::setUp();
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

    public function test_merge_batch_keeps_note_within_column_limit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14 10:00:00'));

        [$user, $firstSource] = $this->seedBacklogTransaction(docDate: '2026-06-01');
        $sourceIds = [$firstSource->id];
        foreach (['2026-06-02', '2026-06-03', '2026-06-04', '2026-06-05', '2026-06-08', '2026-06-09'] as $docDate) {
            $sourceIds[] = $this->makeTransaction($user, $firstSource->hospital_id, $docDate)->id;
        }

        $target = $this->makeTransaction($user, $firstSource->hospital_id, '2026-06-14');
        $target->note = 'ห้ามเข้าก่อน 09:00 — โทรแจ้งเจ้าหน้าที่ก่อน';
        $target->save();

        $result = app(TransactionBacklogResolutionService::class)->apply(
            $sourceIds,
            'merge_to_today',
            'customer_postpone',
            null,
            null,
            $user,
            'web',
            sendLine: false,
        );

        $this->assertSame(7, $result['processed']);

        $target->refresh();
        $note = (string) $target->note;

        $this->assertLessThanOrEqual(255, mb_strlen($note));
        $this->assertStringContainsString('[รวมรายการ]', $note);
        $this->assertStringContainsString('ลูกค้าเลื่อนนัด', $note);
        $this->assertStringContainsString('และอีก 1 รายการ', $note);
        // ทุก source ต้องชี้มาที่ปลายทางเดียวกัน — ไม่มีบรรทัดหมายเหตุซ้ำต่อรายการ
        $this->assertSame(1, mb_substr_count($note, '[รวมรายการ]'));
        $this->assertSame(
            7,
            Transaction::query()->where('merged_into_transaction_id', $target->id)->count()
        );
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

        return [$user, $this->makeTransaction($user, $hospital->id, $docDate)];
    }

    private function makeTransaction(User $user, int $hospitalId, string $docDate): Transaction
    {
        return Transaction::create([
            'inactive' => 0,
            'doc_date' => $docDate,
            'hospital_id' => $hospitalId,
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
    }
}
