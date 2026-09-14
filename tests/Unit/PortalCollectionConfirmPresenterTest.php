<?php

namespace Tests\Unit;

use App\Services\Portal\PortalCollectionConfirmPresenter;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\PortalSyncState;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalCollectionConfirmPresenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 128)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_sign_mode_customer',
            'value' => 'pin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('hospital_name', 255)->nullable();
            $table->string('customer_confirm_pin_hash', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->char('tankcar', 1)->default('Y');
            $table->unsignedInteger('qty')->default(0);
            $table->string('sync_status', 20)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->integer('inactive')->default(0);
            $table->integer('seq')->default(0);
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->string('latitude', 25)->nullable();
            $table->string('longitude', 25)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('pin_ready_latitude', 25)->nullable();
            $table->string('pin_ready_longitude', 25)->nullable();
            $table->timestamp('portal_deferred_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirmed_via', 32)->nullable();
            $table->string('confirmed_latitude', 25)->nullable();
            $table->string('confirmed_longitude', 25)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('kind', 32)->default('evidence');
            $table->string('storage_path', 255)->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamp('taken_at')->nullable();
            $table->string('latitude', 25)->nullable();
            $table->string('longitude', 25)->nullable();
            $table->timestamps();
        });
    }

    public function test_batch_awaiting_customer_confirm_flags_ready_transactions(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $readyId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $confirmedId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'customer_confirmed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            ['transaction_id' => $readyId, 'kind' => 'evidence', 'storage_path' => 'collection-photos/1/a.jpg', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['transaction_id' => $confirmedId, 'kind' => 'evidence', 'storage_path' => 'collection-photos/2/a.jpg', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $presenter = app(PortalCollectionConfirmPresenter::class);
        $flags = $presenter->batchAwaitingCustomerConfirm([$readyId, $confirmedId]);

        $this->assertTrue($flags[$readyId]);
        $this->assertFalse($flags[$confirmedId]);
        $this->assertSame(1, $presenter->countAwaitingForHospital($hospitalId));
    }

    public function test_awaiting_includes_checked_out_but_unconfirmed(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $deferredId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'hospital_checked_out_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $deferredId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/3/a.jpg',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $presenter = app(PortalCollectionConfirmPresenter::class);
        $flags = $presenter->batchAwaitingCustomerConfirm([$deferredId]);

        $this->assertTrue($flags[$deferredId]);
        $this->assertSame(1, $presenter->countAwaitingForHospital($hospitalId));
    }

    public function test_batch_portal_sync_states_uses_read_only_batch_status(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $readyId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $readyId,
            'inactive' => 0,
            'seq' => 1,
            'tank_waste_weight' => 5.5,
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $readyId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$readyId.'/a.jpg',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $presenter = app(PortalCollectionConfirmPresenter::class);
        $states = $presenter->batchPortalSyncStates([$readyId]);

        $this->assertSame(PortalSyncState::READY_TO_CONFIRM, $states[$readyId]);
        $this->assertSame(0, DB::table('tb_transaction_customer_confirmation')->count());
    }

    public function test_for_transaction_includes_weights_and_awaiting_status(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'seq' => 1,
            'tank_waste_weight' => 12.5,
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $txnId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$txnId.'/a.jpg',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $presenter = app(PortalCollectionConfirmPresenter::class);
        $review = $presenter->forTransaction($txn);

        $this->assertTrue($review['status']['awaiting_customer_confirm']);
        $this->assertCount(1, $review['weights']);
        $this->assertSame(12.5, $review['total_kg']);
        $this->assertCount(1, $review['photos']);
        $this->assertStringContainsString('/storage/', $review['photos'][0]['url']);
    }

    public function test_for_transaction_includes_portal_sync_state_for_pending_offline(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'sync_status' => OfflineTransactionSyncStatus::PENDING,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $review = app(PortalCollectionConfirmPresenter::class)->forTransaction($txn);

        $this->assertSame(PortalSyncState::SYNCING, $review['portal_sync_state']);
        $this->assertSame('ทีมเก็บขนกำลังบันทึกข้อมูล', $review['portal_sync_label']);
        $this->assertFalse($review['evidence_checklist']['weights_complete']);
    }

    public function test_for_transaction_pin_ready_false_when_weights_missing(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $review = app(PortalCollectionConfirmPresenter::class)->forTransaction($txn);

        $this->assertTrue($review['evidence_checklist']['pin_configured']);
        $this->assertFalse($review['evidence_checklist']['pin_ready']);

        $pinStep = collect($review['evidence_steps'])->firstWhere('key', 'pin_ready');
        $this->assertNotNull($pinStep);
        $this->assertSame('pending', $pinStep['state']);
    }

    public function test_for_transaction_evidence_steps_include_timestamps_when_complete(): void
    {
        $weightsAt = now()->subMinutes(20);
        $photosAt = now()->subMinutes(10);

        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'seq' => 1,
            'tank_waste_weight' => 8.0,
            'created_at' => $weightsAt,
            'updated_at' => $weightsAt,
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $txnId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$txnId.'/a.jpg',
            'inactive' => 0,
            'taken_at' => $photosAt,
            'created_at' => $photosAt,
            'updated_at' => $photosAt,
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $review = app(PortalCollectionConfirmPresenter::class)->forTransaction($txn);

        $weightsStep = collect($review['evidence_steps'])->firstWhere('key', 'weights');
        $photosStep = collect($review['evidence_steps'])->firstWhere('key', 'photos');
        $pinStep = collect($review['evidence_steps'])->firstWhere('key', 'pin_ready');

        $this->assertNotNull($weightsStep['completed_at']);
        $this->assertNotNull($photosStep['completed_at']);
        $this->assertNotNull($pinStep['completed_at']);
        $this->assertSame('done', $pinStep['state']);
    }

    public function test_for_transaction_evidence_steps_include_clickable_locations(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'customer_confirmed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'seq' => 1,
            'tank_waste_weight' => 10.0,
            'latitude' => '13.75630',
            'longitude' => '100.50180',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $txnId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$txnId.'/a.jpg',
            'inactive' => 0,
            'taken_at' => now(),
            'latitude' => '13.75640',
            'longitude' => '100.50190',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_customer_confirmation')->insert([
            'transaction_id' => $txnId,
            'pin_ready_latitude' => '13.75650',
            'pin_ready_longitude' => '100.50200',
            'confirmed_at' => now(),
            'confirmed_via' => 'portal',
            'confirmed_latitude' => '13.75660',
            'confirmed_longitude' => '100.50210',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $review = app(PortalCollectionConfirmPresenter::class)->forTransaction($txn);

        $weightsStep = collect($review['evidence_steps'])->firstWhere('key', 'weights');
        $photosStep = collect($review['evidence_steps'])->firstWhere('key', 'photos');
        $pinStep = collect($review['evidence_steps'])->firstWhere('key', 'pin_ready');
        $confirmedStep = collect($review['evidence_steps'])->firstWhere('key', 'confirmed');

        $this->assertStringContainsString('google.com/maps', $weightsStep['location']['maps_url']);
        $this->assertSame('13.75630, 100.50180', $weightsStep['location']['label']);
        $this->assertStringContainsString('google.com/maps', $photosStep['location']['maps_url']);
        $this->assertStringContainsString('google.com/maps', $pinStep['location']['maps_url']);
        $this->assertStringContainsString('google.com/maps', $confirmedStep['location']['maps_url']);
        $this->assertSame('ยืนยันผ่านพอร์ทัลลูกค้า', $confirmedStep['confirmer_label']);
    }

    public function test_photos_location_uses_newest_photo_with_coordinates(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Portal Hosp',
            'inactive' => 0,
            'customer_confirm_pin_hash' => Hash::make('123456'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txnId = DB::table('tb_transaction')->insertGetId([
            'hospital_id' => $hospitalId,
            'inactive' => 0,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txnId,
            'inactive' => 0,
            'seq' => 1,
            'tank_waste_weight' => 8.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $txnId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$txnId.'/old.jpg',
            'inactive' => 0,
            'taken_at' => now()->subHour(),
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        DB::table('tb_transaction_collection_photo')->insert([
            'transaction_id' => $txnId,
            'kind' => 'evidence',
            'storage_path' => 'collection-photos/'.$txnId.'/new.jpg',
            'inactive' => 0,
            'latitude' => '13.61753',
            'longitude' => '100.49315',
            'taken_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txn = \App\Models\Transaction::query()->find($txnId);
        $review = app(PortalCollectionConfirmPresenter::class)->forTransaction($txn);
        $photosStep = collect($review['evidence_steps'])->firstWhere('key', 'photos');

        $this->assertSame('13.61753, 100.49315', $photosStep['location']['label']);
    }
}
