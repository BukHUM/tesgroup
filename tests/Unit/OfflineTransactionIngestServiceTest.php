<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\Mobile\OfflineTransactionIngestService;
use App\Services\TransactionRefNoService;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\TransactionCollectionMode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OfflineTransactionIngestServiceTest extends TestCase
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const CLIENT_TXN_ID = '550e8400-e29b-41d4-a716-446655440000';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Schema::dropIfExists('tb_transaction_collection_photo');
        Schema::dropIfExists('tb_transaction_sign');
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_transaction_ref_daily_seq');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_ref_daily_seq', function (Blueprint $table) {
            $table->date('doc_date')->primary();
            $table->unsignedInteger('last_seq')->default(0);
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
            $table->unsignedBigInteger('merged_into_transaction_id')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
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
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('chk_address')->nullable();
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
                $transaction->forceFill(['ref_no' => 'TN-TEST00001'])->saveQuietly();

                return 'TN-TEST00001';
            });
        });
    }

    public function test_create_offline_transaction_is_idempotent_by_client_txn_id(): void
    {
        $service = app(OfflineTransactionIngestService::class);

        $payload = [
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => 10,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'Y',
            'qty' => 0,
            'is_emergency_origin' => true,
            'workers' => ['1' => 20],
        ];

        $first = $service->create($payload, 10);
        $second = $service->create($payload, 10);

        $this->assertTrue($first['ok']);
        $this->assertTrue($second['ok']);
        $this->assertSame($first['data']['server_transaction_id'], $second['data']['server_transaction_id']);
        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(OfflineTransactionSyncStatus::PENDING, $first['data']['sync_status']);
        $this->assertDatabaseHas('tb_transaction_worker', [
            'transaction_id' => $first['data']['server_transaction_id'],
            'user_id' => 20,
            'role' => 'worker',
            'seq' => 1,
        ]);
    }

    public function test_save_weights_lines_replaces_detail_rows(): void
    {
        $service = app(OfflineTransactionIngestService::class);
        $create = $service->create([
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => 10,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'Y',
        ], 10);
        $this->assertTrue($create['ok']);

        $result = $service->saveWeights(self::CLIENT_TXN_ID, [
            'lines' => [[
                'qrcode' => '01-0000123',
                'tank_weight' => '12.50',
                'waste_weight' => '88.00',
                'tank_waste_weight' => '100.50',
                'is_scan' => 'Y',
            ]],
        ], 10);

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['data']['lines_count']);
        $this->assertDatabaseHas('tb_transaction_dtl', [
            'transaction_id' => $create['data']['server_transaction_id'],
            'qrcode' => '01-0000123',
            'inactive' => 0,
            'tank_waste_weight' => 100.50,
        ]);
    }

    public function test_save_bag_mode_weights(): void
    {
        $service = app(OfflineTransactionIngestService::class);
        $create = $service->create([
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => 10,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'N',
        ], 10);
        $this->assertTrue($create['ok']);

        $result = $service->saveWeights(self::CLIENT_TXN_ID, [
            'bag_mode' => true,
            'bag_count' => 2,
            'total_weight_kg' => 18.5,
        ], 10);

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['data']['lines_count']);
        $this->assertDatabaseHas('tb_transaction', [
            'id' => $create['data']['server_transaction_id'],
            'qty' => 2,
        ]);
    }

    public function test_marks_synced_after_weights_photo_and_tes_signature(): void
    {
        $service = app(OfflineTransactionIngestService::class);
        $create = $service->create([
            'client_txn_id' => self::CLIENT_TXN_ID,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => 10,
            'car_id' => 1,
            'doc_date' => '2026-07-07',
            'waste_type_id' => 3,
            'tankcar' => 'Y',
        ], 10);
        $this->assertTrue($create['ok']);

        $service->saveWeights(self::CLIENT_TXN_ID, [
            'lines' => [[
                'qrcode' => '01-0000123',
                'tank_weight' => '12.50',
                'waste_weight' => '88.00',
                'tank_waste_weight' => '100.50',
                'is_scan' => 'Y',
            ]],
        ], 10);

        $photo = $service->savePhoto(self::CLIENT_TXN_ID, ['base64' => self::PNG_BASE64], 10);
        $this->assertTrue($photo['ok']);

        $sign = $service->saveSignature(self::CLIENT_TXN_ID, [
            'sign_type' => 'tes',
            'sign_name' => 'Driver',
            'base64' => self::PNG_BASE64,
        ], 10);
        $this->assertTrue($sign['ok']);
        $this->assertSame(OfflineTransactionSyncStatus::SYNCED, $sign['data']['sync_status']);

        $transaction = Transaction::query()->find($create['data']['server_transaction_id']);
        $this->assertNotNull($transaction?->offline_synced_at);
        $this->assertSame(OfflineTransactionSyncStatus::SYNCED, $transaction?->sync_status);
    }

    private function seedMasters(): void
    {
        $now = now();

        DB::table('tb_user')->insert([
            ['id' => 10, 'uname' => 'drv', 'full_name' => 'Driver', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'uname' => 'wrk', 'full_name' => 'Worker', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_car')->insert([
            'id' => 1,
            'car_no' => '1กก-1234',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'Test Hospital',
            'parent_zone_id' => 99,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 1,
            'full_name' => 'Test Factory',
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
