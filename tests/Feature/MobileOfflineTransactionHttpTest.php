<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionRefNoService;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\TransactionCollectionMode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileOfflineTransactionHttpTest extends TestCase
{
    private const CLIENT_TXN_ID = '550e8400-e29b-41d4-a716-446655440000';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        foreach ([
            'tb_transaction_collection_photo',
            'tb_transaction_sign',
            'tb_transaction_worker',
            'tb_transaction_dtl',
            'tb_transaction',
            'tb_transaction_ref_daily_seq',
            'tb_tank_qrcde',
            'tb_car',
            'tb_hospital',
            'tb_factory',
            'personal_access_tokens',
            'tb_app_settings',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->string('ref_no', 25)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('note')->nullable();
            $table->string('time_in', 6)->nullable();
            $table->string('time_out', 6)->nullable();
            $table->char('tankcar', 1)->default('Y');
            $table->unsignedInteger('qty')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->char('offline_client_id', 36)->nullable()->unique();
            $table->timestamp('offline_synced_at')->nullable();
            $table->string('sync_status', 20)->nullable();
            $table->unsignedTinyInteger('is_emergency_origin')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->string('qrcode')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->string('is_scan', 1)->default('N');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedTinyInteger('seq')->default(1);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('seq')->default(1);
            $table->string('sign_type', 10)->nullable();
            $table->string('sign_name')->nullable();
            $table->longText('sign_image')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->string('kind', 20)->default('evidence');
            $table->string('storage_path')->nullable();
            $table->unsignedBigInteger('taken_by')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        $this->seedMasters();

        $this->mock(TransactionRefNoService::class, function ($mock): void {
            $mock->shouldReceive('assignIfEmpty')->andReturnUsing(function (Transaction $transaction): string {
                if (trim((string) ($transaction->ref_no ?? '')) !== '') {
                    return (string) $transaction->ref_no;
                }
                $transaction->forceFill(['ref_no' => 'TN-HTTP0001'])->saveQuietly();

                return 'TN-HTTP0001';
            });
        });
    }

    public function test_create_and_weights_via_http(): void
    {
        $user = $this->driverUser();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/mobile/offline-transactions', [
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => $user->id,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'Y',
            'is_emergency_origin' => true,
        ], ['Idempotency-Key' => 'offline-create-'.self::CLIENT_TXN_ID]);

        $create->assertOk()
            ->assertJsonPath('fnsuccess', 'true')
            ->assertJsonPath('data.sync_status', OfflineTransactionSyncStatus::PENDING);

        $txnId = (int) $create->json('data.server_transaction_id');
        $this->assertGreaterThan(0, $txnId);

        $weights = $this->postJson(
            '/api/mobile/offline-transactions/'.self::CLIENT_TXN_ID.'/weights',
            [
                'lines' => [[
                    'qrcode' => '01-0000123',
                    'tank_weight' => '12.50',
                    'waste_weight' => '88.00',
                    'tank_waste_weight' => '100.50',
                    'is_scan' => 'Y',
                ]],
            ],
            ['Idempotency-Key' => 'offline-weights-'.self::CLIENT_TXN_ID],
        );

        $weights->assertOk()
            ->assertJsonPath('fnsuccess', 'true')
            ->assertJsonPath('data.lines_count', 1);

        $this->assertDatabaseHas('tb_transaction_dtl', [
            'transaction_id' => $txnId,
            'qrcode' => '01-0000123',
            'inactive' => 0,
        ]);
    }

    public function test_create_is_idempotent_with_header_and_service_layer(): void
    {
        $user = $this->driverUser();
        Sanctum::actingAs($user);

        $payload = [
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => $user->id,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'Y',
        ];
        $headers = ['Idempotency-Key' => 'idem-'.self::CLIENT_TXN_ID];

        $first = $this->postJson('/api/mobile/offline-transactions', $payload, $headers);
        $second = $this->postJson('/api/mobile/offline-transactions', $payload, $headers);

        $first->assertOk()->assertJsonPath('fnsuccess', 'true');
        $second->assertOk()->assertJsonPath('fnsuccess', 'true');
        $this->assertSame(
            $first->json('data.server_transaction_id'),
            $second->json('data.server_transaction_id'),
        );
        $this->assertSame(1, Transaction::query()->count());
    }

    private function driverUser(): User
    {
        return User::query()->create([
            'email' => 'offline-http@test.local',
            'password' => 'secret',
            'uname' => 'offlinehttp',
            'full_name' => 'Offline HTTP Driver',
            'inactive' => 0,
        ]);
    }

    private function seedMasters(): void
    {
        $now = now();

        DB::table('tb_car')->insert([
            'id' => 1,
            'car_no' => '1กก-9999',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'HTTP Hospital',
            'parent_zone_id' => 99,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 1,
            'full_name' => 'HTTP Factory',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            [
                'id' => 100,
                'qrcode' => '01-0000123',
                'tank_weight' => 12.5,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 900,
                'qrcode' => TransactionCollectionMode::BAG_VIRTUAL_QRCODE,
                'tank_weight' => 0,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
