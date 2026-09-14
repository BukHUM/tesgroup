<?php

namespace Tests\Unit;

use App\Services\LineCollectionNotificationService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Mobile\TransactionCollectionPhotoService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class HospitalCustomerConfirmPinTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('hospital_name', 255)->nullable();
            $table->string('customer_confirm_pin_hash', 255)->nullable();
            $table->string('customer_sign_mode', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_sign_mode_customer',
            'value' => 'pin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('tankcar', 1)->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->string('customer_confirmed_via', 32)->nullable();
            $table->unsignedTinyInteger('allow_portal_defer')->default(0);
            $table->unsignedBigInteger('allow_portal_defer_by')->nullable();
            $table->timestamp('allow_portal_defer_at')->nullable();
            $table->timestamp('line_customer_confirmed_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->integer('inactive')->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('pin_hash', 255)->nullable();
            $table->timestamp('pin_expires_at')->nullable();
            $table->timestamp('signature_pin_verified_at')->nullable();
            $table->timestamp('portal_deferred_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirmed_via', 32)->nullable();
            $table->string('confirmed_by_line_user_id', 64)->nullable();
            $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
            $table->timestamp('equipment_on_truck_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->string('sign_type', 10)->nullable();
            $table->string('sign_name')->nullable();
            $table->timestamps();
        });

        SchemaCache::reset();
    }

    public function test_confirm_with_hospital_pin_succeeds(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $this->mock(LineCollectionNotificationService::class, function ($mock) {
            $mock->shouldReceive('sendAfterCustomerConfirmed')
                ->once()
                ->andReturn([
                    'fnsuccess' => 'true',
                    'message' => 'ส่ง LINE แล้ว 1 ราย',
                    'line_sent' => true,
                ]);
        });

        $service = app(TransactionCustomerConfirmationService::class);
        $result = $service->confirmWithPin($txn, '123456', 'mobile');

        $this->assertTrue($result['ok']);
        $this->assertNotNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
    }

    public function test_confirm_fails_when_hospital_has_no_pin(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'No Pin Hosp',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);
        $result = $service->confirmWithPin($txn, '123456', 'mobile');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('ยังไม่ได้ตั้ง PIN', $result['message']);
    }

    public function test_generate_pin_is_disabled(): void
    {
        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => 1, 'inactive' => 0]);
        $txn->exists = true;

        $result = app(TransactionCustomerConfirmationService::class)->generatePin($txn);

        $this->assertFalse($result['ok']);
    }

    public function test_checkout_ready_after_pin_without_equipment_scan(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'tank_waste_weight' => 12.5,
        ]);

        DB::table('tb_transaction_customer_confirmation')->insert([
            'transaction_id' => $txnId,
            'confirmed_at' => now(),
            'confirmed_via' => 'mobile',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_sign')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'sign_type' => 'tes',
            'sign_name' => 'พนักงานทดสอบ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);

        $this->assertSame('', $service->checkoutHintForTransaction($txnId));
        $this->assertTrue($service->isReadyForHospitalCheckout(
            (new \App\Models\Transaction)->forceFill(['id' => $txnId, 'inactive' => 0])
        ));
    }

    public function test_checkout_blocked_until_tes_sign(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'tank_waste_weight' => 12.5,
        ]);

        DB::table('tb_transaction_customer_confirmation')->insert([
            'transaction_id' => $txnId,
            'confirmed_at' => now(),
            'confirmed_via' => 'mobile',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);

        $this->assertSame('รอพนักงานลงชื่อ TES', $service->checkoutHintForTransaction($txnId));
        $this->assertFalse($service->isReadyForHospitalCheckout(
            (new \App\Models\Transaction)->forceFill(['id' => $txnId, 'inactive' => 0])
        ));
    }

    public function test_bag_only_checkout_ready_without_customer_pin(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Clinic Bag',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'tankcar' => 'N',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'tank_waste_weight' => 200,
        ]);

        DB::table('tb_transaction_sign')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'sign_type' => 'tes',
            'sign_name' => 'พนักงานทดสอบ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);

        $this->assertSame('', $service->checkoutHintForTransaction($txnId));
        $this->assertTrue($service->isReadyForHospitalCheckout(
            (new \App\Models\Transaction)->forceFill(['id' => $txnId, 'inactive' => 0, 'tankcar' => 'N'])
        ));
    }

    public function test_verify_pin_for_signature_does_not_confirm(): void
    {
        DB::table('tb_app_settings')->where('key', 'mobile_sign_mode_customer')->update([
            'value' => 'signature',
            'updated_at' => now(),
        ]);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Sign Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('654321'),
            'customer_sign_mode' => 'signature',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);
        $result = $service->verifyPinForSignature($txn, '654321');

        $this->assertTrue($result['ok']);
        $this->assertNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
        $this->assertNotNull(
            DB::table('tb_transaction_customer_confirmation')->where('transaction_id', $txnId)->value('signature_pin_verified_at')
        );
        $this->assertTrue($service->hasRecentSignaturePinVerification($txnId));
    }

    public function test_mark_confirmed_from_signature_requires_pin(): void
    {
        DB::table('tb_app_settings')->where('key', 'mobile_sign_mode_customer')->update([
            'value' => 'signature',
            'updated_at' => now(),
        ]);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Sign Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('654321'),
            'customer_sign_mode' => 'signature',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0]);
        $txn->exists = true;

        $service = app(TransactionCustomerConfirmationService::class);
        $blocked = $service->markConfirmedFromSignature($txn, 1);
        $this->assertFalse($blocked['ok']);
        $this->assertStringContainsString('PIN', $blocked['message']);

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);
        $this->assertTrue($service->verifyPinForSignature($txn, '654321')['ok']);
        $ok = $service->markConfirmedFromSignature($txn, 1);
        $this->assertTrue($ok['ok']);
        $this->assertNotNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
        $this->assertNull(
            DB::table('tb_transaction_customer_confirmation')->where('transaction_id', $txnId)->value('signature_pin_verified_at')
        );
    }

    public function test_portal_confirm_ready_for_signature_mode_with_hospital_pin(): void
    {
        DB::table('tb_app_settings')->where('key', 'mobile_sign_mode_customer')->update([
            'value' => 'signature',
            'updated_at' => now(),
        ]);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Sign Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('654321'),
            'customer_sign_mode' => 'signature',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        $minPhotos = TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED;
        for ($i = 0; $i < $minPhotos; $i++) {
            DB::table('tb_transaction_collection_photo')->insert([
                'transaction_id' => $txnId,
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(TransactionCustomerConfirmationService::class);
        $status = $service->statusForTransaction($txnId);

        $this->assertTrue($status['pin_active']);
        $this->assertTrue($status['portal_confirm_ready']);
        $this->assertTrue($status['awaiting_customer_confirm']);
        $this->assertSame('signature', $status['customer_sign_mode']);
    }

    public function test_confirm_with_pin_via_portal_succeeds_in_signature_mode(): void
    {
        DB::table('tb_app_settings')->where('key', 'mobile_sign_mode_customer')->update([
            'value' => 'signature',
            'updated_at' => now(),
        ]);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Sign Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('654321'),
            'customer_sign_mode' => 'signature',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);

        $blockedMobile = $service->confirmWithPin($txn, '654321', 'mobile');
        $this->assertFalse($blockedMobile['ok']);
        $this->assertStringContainsString('พอร์ทัล', $blockedMobile['message']);

        $ok = $service->confirmWithPin($txn, '654321', 'portal');
        $this->assertTrue($ok['ok']);
        $this->assertNotNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
        $this->assertSame(
            'portal',
            DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_via')
        );
    }

    public function test_mark_confirmed_from_signature_ok_when_already_portal_confirmed(): void
    {
        DB::table('tb_app_settings')->where('key', 'mobile_sign_mode_customer')->update([
            'value' => 'signature',
            'updated_at' => now(),
        ]);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Sign Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('654321'),
            'customer_sign_mode' => 'signature',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'customer_confirmed_at' => now(),
            'customer_confirmed_via' => 'portal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_customer_confirmation')->insert([
            'transaction_id' => $txnId,
            'confirmed_at' => now(),
            'confirmed_via' => 'portal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill([
            'id' => $txnId,
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'customer_confirmed_at' => now(),
            'customer_confirmed_via' => 'portal',
        ]);
        $txn->exists = true;

        $service = app(TransactionCustomerConfirmationService::class);
        $result = $service->markConfirmedFromSignature($txn, 1);
        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('ก่อนหน้า', $result['message']);
    }

    public function test_defer_portal_requires_factory_allow_flag(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'allow_portal_defer' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill(['id' => $txnId, 'hospital_id' => $hospitalId, 'inactive' => 0, 'allow_portal_defer' => 0]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $service = app(TransactionCustomerConfirmationService::class);
        $blocked = $service->deferPortalConfirm($txn, 1);
        $this->assertFalse($blocked['ok']);
        $this->assertStringContainsString('โรงกำจัด', $blocked['message']);
    }

    public function test_defer_portal_unlocks_checkout_until_customer_confirms(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'allow_portal_defer' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'tank_waste_weight' => 10,
        ]);

        DB::table('tb_transaction_sign')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'sign_type' => 'tes',
            'sign_name' => 'พนักงานทดสอบ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = new \App\Models\Transaction;
        $txn->forceFill([
            'id' => $txnId,
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'allow_portal_defer' => 1,
        ]);
        $txn->exists = true;

        $photos = Mockery::mock(TransactionCollectionPhotoService::class);
        $photos->shouldReceive('hasRequiredPhotos')->andReturn(true);
        $photos->shouldReceive('statusCounts')->andReturn([
            'count' => 1,
            'required' => 1,
            'max' => 5,
            'complete' => true,
            'at_max' => false,
        ]);
        $this->app->instance(TransactionCollectionPhotoService::class, $photos);

        $line = Mockery::mock(LineCollectionNotificationService::class);
        $line->shouldReceive('sendAwaitingCustomerConfirmation')->once()->andReturn([
            'fnsuccess' => 'true',
            'message' => 'ok',
            'line_sent' => false,
        ]);
        $this->app->instance(LineCollectionNotificationService::class, $line);

        $service = app(TransactionCustomerConfirmationService::class);
        $ok = $service->deferPortalConfirm($txn, 1);
        $this->assertTrue($ok['ok']);
        $this->assertNotNull(
            DB::table('tb_transaction_customer_confirmation')->where('transaction_id', $txnId)->value('portal_deferred_at')
        );
        $this->assertNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
        $this->assertSame('', $service->checkoutHintForTransaction($txnId));

        $status = $service->statusForTransaction($txnId);
        $this->assertTrue($status['portal_deferred']);
        $this->assertTrue($status['customer_step_ready_for_checkout']);
        $this->assertFalse($status['can_defer_portal']);

        $portalOk = $service->confirmWithPin($txn, '123456', 'portal');
        $this->assertTrue($portalOk['ok']);
        $this->assertNull(
            DB::table('tb_transaction_customer_confirmation')->where('transaction_id', $txnId)->value('portal_deferred_at')
        );
        $this->assertNotNull(DB::table('tb_transaction')->where('id', $txnId)->value('customer_confirmed_at'));
    }
}
