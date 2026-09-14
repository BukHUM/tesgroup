<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Models\Transaction;
use App\Services\Factory\FactoryApprovalService;
use App\Services\Factory\FactoryVisitWeightAggregator;
use App\Services\Mobile\MobileSignModeService;
use App\Services\Mobile\MobileTransactionSignatureService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Reports\TorChorDocumentService;
use App\Services\TransactionCollectionStatusService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FactoryApprovalFacSignTest extends TestCase
{
    private const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        $this->dropTables();
        $this->createSchema();
        SchemaCache::reset();
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_approve_without_signature_is_rejected(): void
    {
        [$visit] = $this->seedVisitWithPendingTxns([101, 102]);

        $service = $this->makeService();
        $result = $service->approve($visit, null, 9);

        $this->assertFalse($result['ok']);
        $this->assertSame(0, $result['approved_count']);
        $this->assertStringContainsString('ลายเซ็น', $result['message']);
        $this->assertSame(0, DB::table('tb_transaction_sign')->count());
    }

    public function test_approve_upserts_fac_signature_on_each_transaction(): void
    {
        [$visit, $txnIds] = $this->seedVisitWithPendingTxns([201, 202]);

        $service = $this->makeService();
        $result = $service->approve(
            $visit,
            null,
            9,
            'เจ้าหน้าที่โรงกำจัด',
            'data:image/png;base64,'.self::PNG_B64,
        );

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(2, $result['approved_count']);

        foreach ($txnIds as $txnId) {
            $row = DB::table('tb_transaction_sign')
                ->where('transaction_id', $txnId)
                ->where('sign_type', 'fac')
                ->where('inactive', 0)
                ->first();
            $this->assertNotNull($row, "missing fac sign for txn {$txnId}");
            $this->assertSame('เจ้าหน้าที่โรงกำจัด', $row->sign_name);
            $this->assertSame(self::PNG_B64, $row->sign_image);
        }

        $payload = (new TorChorDocumentService)->buildPayload(
            Transaction::query()->findOrFail($txnIds[0]),
            'doc011',
        );
        $this->assertNotEmpty($payload['fac_sign_src']);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $payload['fac_sign_src']);
    }

    public function test_approve_selected_only_signs_those_transactions(): void
    {
        [$visit, $txnIds] = $this->seedVisitWithPendingTxns([301, 302, 303]);

        $service = $this->makeService();
        $result = $service->approve(
            $visit,
            [$txnIds[0], $txnIds[2]],
            9,
            'Ops Fac',
            self::PNG_B64,
        );

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(2, $result['approved_count']);
        $this->assertSame(2, DB::table('tb_transaction_sign')->where('sign_type', 'fac')->count());
        $this->assertNull(
            DB::table('tb_transaction_sign')
                ->where('transaction_id', $txnIds[1])
                ->where('sign_type', 'fac')
                ->first()
        );
    }

    /**
     * @return FactoryApprovalService
     */
    private function makeService(): FactoryApprovalService
    {
        $collection = $this->createMock(TransactionCollectionStatusService::class);
        $collection->method('completeAtFactory')->willReturn([
            'fnsuccess' => 'true',
            'message' => 'ok',
        ]);
        $collection->expects($this->any())->method('notifyFactoryVisitBulkApproved');

        $weights = $this->createMock(FactoryVisitWeightAggregator::class);
        $weights->method('refreshVisitTotals')->willReturnCallback(
            static fn (FactoryVisit $visit) => $visit,
        );

        $signatures = new MobileTransactionSignatureService(
            $this->createMock(MobileSignModeService::class),
            $this->createMock(TransactionCustomerConfirmationService::class),
        );

        return new FactoryApprovalService($collection, $weights, $signatures);
    }

    /**
     * @param  list<int>  $txnIds
     * @return array{0: FactoryVisit, 1: list<int>}
     */
    private function seedVisitWithPendingTxns(array $txnIds): array
    {
        $visitId = (int) DB::table('tb_factory_visit')->insertGetId([
            'visit_date' => '2026-09-14',
            'factory_id' => 1,
            'car_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 5000,
            'tare_weight_kg' => 2000,
            'net_weight_kg' => 3000,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($txnIds as $txnId) {
            DB::table('tb_transaction')->insert([
                'id' => $txnId,
                'inactive' => 0,
                'doc_date' => '2026-09-14',
                'ref_no' => 'DOC'.$txnId,
                'hospital_id' => 1,
                'factory_id' => 1,
                'driver_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('tb_transaction_dtl')->insert([
                'transaction_id' => $txnId,
                'tank_weight' => 10,
                'waste_weight' => 20,
                'tank_waste_weight' => 30,
                'seq' => 1,
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            FactoryVisitTransaction::create([
                'factory_visit_id' => $visitId,
                'transaction_id' => $txnId,
                'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
            ]);
        }

        return [FactoryVisit::query()->findOrFail($visitId), $txnIds];
    }

    private function createSchema(): void
    {
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('factory_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->string('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->integer('inactive')->default(0);
            $table->string('time_in')->nullable();
            $table->string('time_out')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('seq')->default(1);
            $table->string('sign_type', 10)->nullable();
            $table->string('sign_name')->nullable();
            $table->longText('sign_image')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('chk_address')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->string('status')->nullable();
            $table->decimal('gross_weight_kg', 12, 2)->nullable();
            $table->decimal('tare_weight_kg', 12, 2)->nullable();
            $table->decimal('net_weight_kg', 12, 2)->nullable();
            $table->decimal('sum_tank_weight_kg', 12, 2)->nullable();
            $table->decimal('sum_waste_weight_kg', 12, 2)->nullable();
            $table->decimal('weight_delta_kg', 12, 2)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('approval_status')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        DB::table('tb_hospital')->insert(['id' => 1, 'hospital_name' => 'H', 'inactive' => 0]);
        DB::table('tb_factory')->insert(['id' => 1, 'factory_name' => 'F', 'inactive' => 0]);
        DB::table('tb_user')->insert(['id' => 1, 'uname' => 'driver', 'full_name' => 'Driver', 'inactive' => 0]);
    }

    private function dropTables(): void
    {
        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_hospital');
    }
}
