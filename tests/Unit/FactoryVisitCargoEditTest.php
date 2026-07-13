<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Models\Transaction;
use App\Services\Factory\FactoryVisitPresenter;
use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryVisitCargoEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-07-13 10:00:00'));

        foreach ([
            'tb_transaction_dtl',
            'tb_factory_visit_transaction',
            'tb_factory_visit',
            'tb_transaction',
            'tb_factory',
            'tb_car',
            'tb_user',
            'tb_parent_zone',
            'tb_hospital',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('route_parent_zone_id')->default(1);
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('status', 32)->default(FactoryVisitStatus::ARRIVED);
            $table->decimal('gross_weight_kg', 10, 2)->nullable();
            $table->decimal('tare_weight_kg', 10, 2)->nullable();
            $table->decimal('net_weight_kg', 10, 2)->nullable();
            $table->decimal('sum_tank_weight_kg', 10, 2)->nullable();
            $table->decimal('sum_waste_weight_kg', 10, 2)->nullable();
            $table->decimal('weight_delta_kg', 10, 2)->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('approval_status', 32)->default(FactoryVisitStatus::APPROVAL_PENDING);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('request_edit_by')->nullable();
            $table->unsignedBigInteger('approve_edit_by')->nullable();
            $table->unsignedBigInteger('edit_by')->nullable();
            $table->string('note', 255)->nullable();
            $table->string('tankcar', 1)->nullable();
            $table->integer('qty')->nullable();
            $table->string('time_in', 20)->nullable();
            $table->timestamp('factory_checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->integer('seq')->default(1);
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('qr_id')->default(0);
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->string('is_scan', 1)->default('N');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
        });
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
        });
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
        });
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedTinyInteger('applies_all_regions')->default(0);
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
        });
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
        });
    }

    public function test_pending_cargo_edit_updates_weights(): void
    {
        [$visit, $tx] = $this->seedVisitWithDetail(
            approval: FactoryVisitStatus::APPROVAL_PENDING,
            completed: false,
            gross: 100.0,
        );

        $result = app(FactoryVisitService::class)->updatePendingCargoWeights(
            $visit,
            (int) $tx->id,
            [['qrcode' => '', 'gross_weight' => 150]],
            7,
        );

        $this->assertTrue($result['ok'], $result['message']);
        $tx->refresh()->load('details');
        $this->assertEquals(150.0, (float) $tx->details->where('inactive', 0)->sum('tank_waste_weight'));
    }

    public function test_approved_cargo_edit_is_rejected(): void
    {
        [$visit, $tx] = $this->seedVisitWithDetail(
            approval: FactoryVisitStatus::APPROVAL_APPROVED,
            completed: true,
            gross: 100.0,
        );

        $result = app(FactoryVisitService::class)->updatePendingCargoWeights(
            $visit,
            (int) $tx->id,
            [['qrcode' => '', 'gross_weight' => 150]],
            7,
        );

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('รออนุมัติ', $result['message']);
    }

    public function test_request_weight_edit_sets_flag_only_when_approved(): void
    {
        [$visit, $tx] = $this->seedVisitWithDetail(
            approval: FactoryVisitStatus::APPROVAL_APPROVED,
            completed: true,
            gross: 100.0,
        );

        $ok = app(FactoryVisitService::class)->requestWeightEdit(
            $visit,
            (int) $tx->id,
            'ชั่งผิด',
            11,
        );
        $this->assertTrue($ok['ok'], $ok['message']);
        $tx->refresh();
        $this->assertSame(11, (int) $tx->request_edit_by);

        $dup = app(FactoryVisitService::class)->requestWeightEdit(
            $visit,
            (int) $tx->id,
            'ซ้ำ',
            12,
        );
        $this->assertFalse($dup['ok']);
    }

    public function test_presenter_flags_for_pending_and_approved(): void
    {
        [$visitPending] = $this->seedVisitWithDetail(
            approval: FactoryVisitStatus::APPROVAL_PENDING,
            completed: false,
            gross: 80.0,
        );
        $visitPending->load([
            'visitTransactions.transaction.details',
        ]);

        $detail = app(FactoryVisitPresenter::class)->detail($visitPending, null, true);
        $row = $detail['transactions'][0];
        $this->assertTrue($row['can_edit_cargo_weights']);
        $this->assertFalse($row['can_request_weight_edit']);
        $this->assertFalse($row['can_reopen_for_edit']);
        $this->assertNotEmpty($row['details']);
        $this->assertEquals(80.0, (float) $row['details'][0]['gross_weight']);

        [$visitApproved] = $this->seedVisitWithDetail(
            approval: FactoryVisitStatus::APPROVAL_APPROVED,
            completed: true,
            gross: 90.0,
            factoryId: 2,
            carId: 2,
        );
        $visitApproved->load([
            'visitTransactions.transaction.details',
        ]);
        $approvedDetail = app(FactoryVisitPresenter::class)->detail($visitApproved, null, true);
        $approvedRow = $approvedDetail['transactions'][0];
        $this->assertFalse($approvedRow['can_edit_cargo_weights']);
        $this->assertTrue($approvedRow['can_request_weight_edit']);
    }

    /**
     * @return array{0: FactoryVisit, 1: Transaction}
     */
    private function seedVisitWithDetail(
        string $approval,
        bool $completed,
        float $gross,
        int $factoryId = 1,
        int $carId = 1,
    ): array {
        $visit = FactoryVisit::create([
            'visit_date' => '2026-07-13',
            'factory_id' => $factoryId,
            'car_id' => $carId,
            'route_parent_zone_id' => 1,
            'status' => $approval === FactoryVisitStatus::APPROVAL_APPROVED
                ? FactoryVisitStatus::CLOSED
                : FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 1400,
            'tare_weight_kg' => 1000,
            'net_weight_kg' => 400,
            'closed_at' => $approval === FactoryVisitStatus::APPROVAL_APPROVED ? now() : null,
            'inactive' => 0,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => '2026-07-13',
            'hospital_id' => 1,
            'factory_id' => $factoryId,
            'driver_id' => 1,
            'car_id' => $carId,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 1,
            'time_in' => '080000',
            'factory_checked_in_at' => now(),
            'hospital_checked_out_at' => now(),
            'completed_at' => $completed ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'inactive' => 0,
            'seq' => 1,
            'waste_type_id' => 1,
            'qr_id' => 0,
            'tank_weight' => 0,
            'waste_weight' => $gross,
            'tank_waste_weight' => $gross,
            'is_scan' => 'N',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $txId,
            'approval_status' => $approval,
            'approved_by' => $approval === FactoryVisitStatus::APPROVAL_APPROVED ? 1 : null,
            'approved_at' => $approval === FactoryVisitStatus::APPROVAL_APPROVED ? now() : null,
        ]);

        return [$visit->fresh(), Transaction::query()->findOrFail($txId)];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
