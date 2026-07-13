<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\CollectionSurveyService;
use App\Services\LineCollectionNotificationService;
use App\Services\TransactionCollectionStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionCollectionStatusServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_hospital');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->string('ref_no')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('time_out', 10)->nullable();
            $table->timestamp('track_expires_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->string('survey_token')->nullable();
            $table->timestamp('survey_expires_at')->nullable();
            $table->timestamp('line_hospital_checkin_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('equipment_on_truck_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_check_in_notifies_customer_via_line(): void
    {
        $this->mock(LineCollectionNotificationService::class, function ($mock) {
            $mock->shouldReceive('sendAfterHospitalCheckIn')
                ->once()
                ->andReturn([
                    'fnsuccess' => 'true',
                    'message' => 'ส่ง LINE แล้ว 1 ราย',
                    'line_sent' => true,
                ]);
        });

        $hospitalId = \DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hospital',
            'inactive' => 0,
        ]);

        $transactionId = \DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => now()->toDateString(),
            'ref_no' => 'TN-CHECKIN-001',
            'hospital_id' => $hospitalId,
            'checked_in_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transaction = Transaction::query()->findOrFail($transactionId);
        $result = app(TransactionCollectionStatusService::class)->checkIn($transaction);

        $this->assertSame('true', $result['fnsuccess']);
        $this->assertTrue($result['line_sent']);
        $transaction->refresh();
        $this->assertNotNull($transaction->checked_in_at);
    }

    public function test_hospital_checkout_requires_customer_confirmation_by_default(): void
    {
        $transaction = $this->makeCheckedInTransaction();

        $result = app(TransactionCollectionStatusService::class)->checkOutHospital($transaction);

        $this->assertSame('false', $result['fnsuccess']);
        $this->assertStringContainsString('ถ่ายรูป', $result['message']);
    }

    public function test_web_admin_checkout_bypasses_customer_confirmation(): void
    {
        $this->mock(LineCollectionNotificationService::class, function ($mock) {
            $mock->shouldReceive('sendAfterHospitalCheckOut')
                ->once()
                ->andReturn(['line_sent' => false]);
        });
        $this->mock(CollectionSurveyService::class, function ($mock) {
            $mock->shouldReceive('prepareSurveyToken')->once();
        });

        $transaction = $this->makeCheckedInTransaction();

        $result = app(TransactionCollectionStatusService::class)->checkOutHospital(
            $transaction,
            updateBy: 1,
            detailRows: null,
            bypassFieldRequirements: true,
        );

        $this->assertSame('true', $result['fnsuccess']);
        $transaction->refresh();
        $this->assertNotNull($transaction->hospital_checked_out_at);
    }

    private function makeCheckedInTransaction(): Transaction
    {
        $hospitalId = \DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hospital',
            'inactive' => 0,
        ]);

        $transactionId = \DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => now()->toDateString(),
            'ref_no' => 'TN-TEST-001',
            'hospital_id' => $hospitalId,
            'checked_in_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Transaction::query()->findOrFail($transactionId);
    }
}
