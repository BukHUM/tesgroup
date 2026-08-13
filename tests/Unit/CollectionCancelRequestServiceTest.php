<?php

namespace Tests\Unit;

use App\Models\CollectionCancelRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CollectionCancelRequestService;
use App\Support\CollectionCancelReason;
use App\Support\CollectionCancelStatus;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectionCancelRequestServiceTest extends TestCase
{
    private CollectionCancelRequestService $service;

    private int $routeA = 1;

    private int $routeB = 2;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-08-13 10:00:00'));
        SchemaCache::reset();

        foreach ([
            'tb_collection_cancel_requests',
            'tb_audit_logs',
            'tb_user_department',
            'tb_user_parent_zone',
            'tb_user_roles',
            'tb_roles',
            'tb_department',
            'tb_transaction',
            'tb_hospital',
            'tb_parent_zone',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('user_level', 10)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_department', function (Blueprint $table) {
            $table->string('dep_id', 10)->primary();
            $table->string('dep_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 10);
            $table->timestamps();
        });

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->string('ref_no')->nullable();
            $table->unsignedBigInteger('hospital_id')->default(0);
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('tankcar', 8)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_collection_cancel_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->string('reason_code', 32);
            $table->string('reason_note', 500)->nullable();
            $table->string('status', 16)->default('pending');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        DB::table('tb_department')->insert([
            ['dep_id' => '101', 'dep_name' => 'เก็บขน', 'inactive' => 0],
            ['dep_id' => '201', 'dep_name' => 'ฝ่ายปฏิบัติการโรง', 'inactive' => 0],
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_parent_zone')->insert([
            ['id' => 1, 'parent_zone_code' => 'R1', 'parent_zone_name' => 'สาย A', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'parent_zone_code' => 'R2', 'parent_zone_name' => 'สาย B', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        SchemaCache::reset();
        $this->service = app(CollectionCancelRequestService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_submit_before_checkin_is_rejected(): void
    {
        $driver = $this->makeFieldUser(10);
        $txId = $this->insertTransaction(['checked_in_at' => null]);

        $result = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $driver);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['http']);
        $this->assertStringContainsString('เช็คอิน', $result['message']);
        $this->assertSame(0, CollectionCancelRequest::query()->count());
    }

    public function test_submit_after_checkin_creates_pending(): void
    {
        $driver = $this->makeFieldUser(10);
        $txId = $this->insertTransaction(['tankcar' => 'N']);

        $result = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
            'latitude' => 13.75,
            'longitude' => 100.5,
        ], $driver);

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertSame(CollectionCancelStatus::PENDING, $result['request']['status']);
        $this->assertSame(1, CollectionCancelRequest::query()->count());
        $this->assertSame(0, (int) Transaction::query()->find($txId)->inactive);
    }

    public function test_second_pending_is_rejected(): void
    {
        $driver = $this->makeFieldUser(10);
        $txId = $this->insertTransaction();

        $first = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CANNOT_COLLECT,
        ], $driver);
        $this->assertTrue($first['ok']);

        $second = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::OTHER,
            'reason_note' => 'ลองอีกครั้ง',
        ], $driver);

        $this->assertFalse($second['ok']);
        $this->assertSame(422, $second['http']);
        $this->assertSame(1, CollectionCancelRequest::query()->count());
    }

    public function test_other_reason_requires_note(): void
    {
        $driver = $this->makeFieldUser(10);
        $txId = $this->insertTransaction();

        $result = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::OTHER,
        ], $driver);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['http']);
    }

    public function test_approve_sets_transaction_inactive(): void
    {
        $driver = $this->makeFieldUser(10);
        $ops = $this->makeOpsUser(20, $this->routeA);
        $txId = $this->insertTransaction();

        $submit = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $driver);
        $this->assertTrue($submit['ok']);
        $requestId = (int) $submit['request']['id'];

        $approve = $this->service->approve($requestId, $ops);
        $this->assertTrue($approve['ok'], $approve['message'] ?? '');
        $this->assertSame(1, (int) Transaction::query()->find($txId)->inactive);
        $this->assertSame(CollectionCancelStatus::APPROVED, CollectionCancelRequest::query()->find($requestId)->status);
    }

    public function test_ops_from_other_route_cannot_approve(): void
    {
        $driver = $this->makeFieldUser(10);
        $opsOther = $this->makeOpsUser(21, $this->routeB);
        $txId = $this->insertTransaction(['route_parent_zone_id' => $this->routeA]);

        $submit = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $driver);
        $this->assertTrue($submit['ok']);

        $approve = $this->service->approve((int) $submit['request']['id'], $opsOther);
        $this->assertFalse($approve['ok']);
        $this->assertSame(403, $approve['http']);
        $this->assertSame(0, (int) Transaction::query()->find($txId)->inactive);
    }

    public function test_reject_leaves_transaction_active_and_allows_resubmit(): void
    {
        $driver = $this->makeFieldUser(10);
        $ops = $this->makeOpsUser(20, $this->routeA);
        $txId = $this->insertTransaction();

        $submit = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $driver);
        $this->assertTrue($submit['ok']);

        $reject = $this->service->reject((int) $submit['request']['id'], $ops, 'ยังต้องเก็บ');
        $this->assertTrue($reject['ok']);
        $this->assertSame(0, (int) Transaction::query()->find($txId)->inactive);

        $again = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CANNOT_COLLECT,
        ], $driver);
        $this->assertTrue($again['ok'], $again['message'] ?? '');
    }

    public function test_pending_count_is_scoped_to_ops_route(): void
    {
        $driver = $this->makeFieldUser(10);
        $opsA = $this->makeOpsUser(20, $this->routeA);
        $opsB = $this->makeOpsUser(21, $this->routeB);

        $this->service->submit([
            'transaction_id' => $this->insertTransaction(['route_parent_zone_id' => $this->routeA]),
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $driver);

        $this->assertSame(1, $this->service->pendingCountForUser($opsA));
        $this->assertSame(0, $this->service->pendingCountForUser($opsB));
        $this->assertSame(0, $this->service->pendingCountForUser($driver));
    }

    public function test_factory_ops_cannot_submit(): void
    {
        $ops = $this->makeOpsUser(20, $this->routeA);
        $txId = $this->insertTransaction(['driver_id' => 20]);

        $result = $this->service->submit([
            'transaction_id' => $txId,
            'reason_code' => CollectionCancelReason::CUSTOMER_ABSENT,
        ], $ops);

        $this->assertFalse($result['ok']);
        $this->assertSame(403, $result['http']);
    }

    private function makeFieldUser(int $id): User
    {
        DB::table('tb_user')->insert([
            'id' => $id,
            'full_name' => 'พนักงานเก็บขน',
            'uname' => 'field'.$id,
            'user_level' => '101',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_user_department')->insert([
            'user_id' => $id,
            'dep_id' => '101',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function makeOpsUser(int $id, int $routeId): User
    {
        DB::table('tb_user')->insert([
            'id' => $id,
            'full_name' => 'ฝ่ายปฏิบัติการ',
            'uname' => 'ops'.$id,
            'user_level' => '201',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_user_department')->insert([
            'user_id' => $id,
            'dep_id' => '201',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $id,
            'parent_zone_id' => $routeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->findOrFail($id);
        $user->unsetRelation('departments');
        $user->unsetRelation('workRoutes');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertTransaction(array $overrides = []): int
    {
        return (int) DB::table('tb_transaction')->insertGetId(array_merge([
            'inactive' => 0,
            'doc_date' => '2026-08-13',
            'ref_no' => 'T-001',
            'hospital_id' => 1,
            'route_parent_zone_id' => $this->routeA,
            'driver_id' => 10,
            'tankcar' => 'Y',
            'checked_in_at' => '2026-08-13 09:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
