<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionEditHistoryService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionEditHistoryWeightTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();

        foreach (['tb_audit_logs', 'tb_transaction', 'tb_user'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();
        });
    }

    public function test_record_weight_edit_stores_from_to_on_transaction(): void
    {
        $user = User::query()->create(['full_name' => 'คนแก้', 'uname' => 'editor', 'inactive' => 0]);
        $tx = Transaction::query()->create(['ref_no' => 'T-1', 'inactive' => 0]);

        $service = app(TransactionEditHistoryService::class);
        $service->recordWeightEdit(
            $tx,
            ['sum_tank' => 10.0, 'sum_waste' => 40.0, 'sum_gross' => 50.0],
            ['sum_tank' => 10.0, 'sum_waste' => 55.5, 'sum_gross' => 65.5],
            (int) $user->id,
        );

        $log = AuditLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('collection_weight_edit', $log->action);
        $this->assertSame('Transaction', $log->model_type);
        $this->assertSame((int) $tx->id, (int) $log->model_id);
        $this->assertSame((int) $user->id, (int) $log->user_id);

        $changes = $log->new_values['changes'] ?? [];
        $waste = collect($changes)->firstWhere('field', 'sum_waste');
        $this->assertNotNull($waste);
        $this->assertSame('40 กก.', $waste['from']);
        $this->assertSame('55.5 กก.', $waste['to']);
    }

    public function test_events_for_transaction_includes_weight_edit_and_approve(): void
    {
        $user = User::query()->create(['full_name' => 'ผู้อนุมัติ', 'uname' => 'approver', 'inactive' => 0]);
        $tx = Transaction::query()->create(['ref_no' => 'T-2', 'inactive' => 0]);
        $service = app(TransactionEditHistoryService::class);

        $service->recordWeightEdit(
            $tx,
            ['sum_tank' => 0.0, 'sum_waste' => 10.0, 'sum_gross' => 10.0],
            ['sum_tank' => 0.0, 'sum_waste' => 12.0, 'sum_gross' => 12.0],
            (int) $user->id,
        );
        $service->recordFactoryVisitApprove($tx, (int) $user->id, 99);

        $events = $service->eventsForTransaction((int) $tx->id, 10);

        $this->assertCount(2, $events);
        $actions = array_column($events, 'action');
        $this->assertContains('collection_weight_edit', $actions);
        $this->assertContains('factory_visit_approve', $actions);

        $weightEvent = collect($events)->firstWhere('action', 'collection_weight_edit');
        $this->assertSame('ผู้อนุมัติ', $weightEvent['editor_name']);
        $this->assertNotEmpty($weightEvent['changes']);

        $approveEvent = collect($events)->firstWhere('action', 'factory_visit_approve');
        $this->assertSame('อนุมัติรับมอบที่โรงกำจัด', $approveEvent['action_label']);
        $this->assertSame('ผู้อนุมัติ', $approveEvent['editor_name']);
    }

    public function test_record_weight_edit_skips_when_unchanged(): void
    {
        $user = User::query()->create(['full_name' => 'A', 'uname' => 'a', 'inactive' => 0]);
        $tx = Transaction::query()->create(['ref_no' => 'T-3', 'inactive' => 0]);
        $service = app(TransactionEditHistoryService::class);

        $same = ['sum_tank' => 1.0, 'sum_waste' => 2.0, 'sum_gross' => 3.0];
        $service->recordWeightEdit($tx, $same, $same, (int) $user->id);

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_sum_detail_weights_from_rows(): void
    {
        $service = app(TransactionEditHistoryService::class);
        $sums = $service->sumDetailWeightsFromRows([
            (object) ['inactive' => 0, 'delete_at' => null, 'tank_weight' => 5, 'waste_weight' => 10, 'tank_waste_weight' => 15],
            (object) ['inactive' => 1, 'delete_at' => null, 'tank_weight' => 99, 'waste_weight' => 99, 'tank_waste_weight' => 99],
            ['inactive' => 0, 'delete_at' => null, 'tank_weight' => 1.5, 'waste_weight' => 2.25, 'tank_waste_weight' => 3.75],
        ]);

        $this->assertSame(6.5, $sums['sum_tank']);
        $this->assertSame(12.25, $sums['sum_waste']);
        $this->assertSame(18.75, $sums['sum_gross']);
    }
}
