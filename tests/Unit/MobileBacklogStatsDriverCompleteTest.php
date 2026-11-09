<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileHomeCollectionStatsService;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * งานค้างที่คนขับชั่งทั้งคันเสร็จแล้ว (รออนุมัติโรงกำจัด) ต้องหายจากสถิติ
 * 「รายการเก็บขนค้าง」/「ต้องเข้าตามกำหนด」 — ไม่รอ completed_at จากฝ่ายอนุมัติ
 */
class MobileBacklogStatsDriverCompleteTest extends TestCase
{
    private int $routeId;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-07-30 20:00:00'));

        foreach ([
            'tb_factory_visit_transaction',
            'tb_factory_visit',
            'tb_user_department',
            'tb_department',
            'tb_user_parent_zone',
            'tb_parent_zone',
            'tb_transaction',
            'tb_hospital',
            'tb_user_roles',
            'tb_roles',
            'tb_app_settings',
            'tb_appversion',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->string('version_id')->nullable();
        });

        DB::table('tb_appversion')->insert(['version_id' => '1.0.0']);

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('zone_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->text('collection_schedule')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->default(0);
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('backlog_resolved_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->string('time_out', 20)->nullable();
        });

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('visit_date')->nullable();
            $table->string('status', 40)->nullable();
            $table->decimal('tare_weight_kg', 12, 2)->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('approval_status', 20)->nullable();
        });

        SchemaCache::reset();

        DB::table('tb_department')->insert([
            'dep_id' => '201',
            'dep_name' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ EQM',
            'inactive' => 0,
        ]);

        // ตารางเก็บวันพฤหัส (2026-07-30 = isoWeekday 4) → เข้าเงื่อนไข「ต้องเข้าตามกำหนด」
        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'รพ.ทดสอบ',
            'collection_schedule' => json_encode([
                'days' => [
                    '4' => ['enabled' => true, 'slots' => [['start' => '09:00', 'end' => '11:00']]],
                ],
            ]),
            'inactive' => 0,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 2,
            'hospital_name' => 'รพ.ไม่มีตารางวันนี้',
            'collection_schedule' => json_encode([
                'days' => [
                    '4' => ['enabled' => false, 'slots' => []],
                ],
            ]),
            'inactive' => 0,
        ]);

        $this->routeId = DB::table('tb_parent_zone')->insertGetId([
            'zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);

        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'inactive' => 0,
                'doc_date' => '2026-07-28',
                'hospital_id' => 1,
                'route_parent_zone_id' => $this->routeId,
                'driver_id' => 99,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
            [
                'id' => 2,
                'inactive' => 0,
                'doc_date' => '2026-07-29',
                'hospital_id' => 1,
                'route_parent_zone_id' => $this->routeId,
                'driver_id' => 99,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
            [
                'id' => 3,
                'inactive' => 0,
                'doc_date' => '2026-07-27',
                'hospital_id' => 2,
                'route_parent_zone_id' => $this->routeId,
                'driver_id' => 99,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_backlog_count_includes_rows_without_factory_visit(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->assertSame(3, $this->pastPendingCount($user));
    }

    public function test_completing_pending_only_backlog_does_not_change_scheduled_due_sql(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $scheduledSqlBefore = app(MobileOpenTransactionListQuery::class)
            ->hospitalScheduledDueQuery($user)
            ->toSql();

        $this->attachFactoryVisit(3, FactoryVisitStatus::PENDING_APPROVAL);

        $this->assertSame(2, $this->pastPendingCount($user));
        $this->assertSame($scheduledSqlBefore, app(MobileOpenTransactionListQuery::class)
            ->hospitalScheduledDueQuery($user)
            ->toSql());
    }

    public function test_driver_weighed_row_drops_out_of_backlog_count(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->attachFactoryVisit(2, FactoryVisitStatus::PENDING_APPROVAL);

        $this->assertSame(2, $this->pastPendingCount($user));
    }

    public function test_tare_weight_alone_drops_row_out_of_backlog_count(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->attachFactoryVisit(2, FactoryVisitStatus::UNLOADED, tareWeightKg: 5400.5);

        $this->assertSame(2, $this->pastPendingCount($user));
    }

    public function test_visit_before_tare_weigh_still_counts_as_backlog(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->attachFactoryVisit(2, FactoryVisitStatus::GROSS_WEIGHED);

        $this->assertSame(3, $this->pastPendingCount($user));
    }

    public function test_cancelled_visit_does_not_clear_backlog(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->attachFactoryVisit(2, FactoryVisitStatus::APPROVED, inactive: 1);

        $this->assertSame(3, $this->pastPendingCount($user));
    }

    public function test_stats_payload_backlog_matches_driver_completion(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->attachFactoryVisit(1, FactoryVisitStatus::TARE_WEIGHED);
        $this->attachFactoryVisit(2, FactoryVisitStatus::APPROVED);
        $this->attachFactoryVisit(3, FactoryVisitStatus::CLOSED);

        $scopeCount = new \ReflectionMethod(
            MobileHomeCollectionStatsService::class,
            'countPastPendingForScope',
        );
        $scopeCount->setAccessible(true);

        $this->assertSame(0, $scopeCount->invoke(
            app(MobileHomeCollectionStatsService::class),
            $user,
            MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES,
        ));
    }

    /**
     * ต้องเข้าตามกำหนด ใช้ JSON function ของ MySQL — sqlite รันไม่ได้
     * ตรวจที่ SQL ว่ากันงานที่คนขับชั่งทั้งคันเสร็จแล้วออกจริง
     */
    public function test_scheduled_due_query_excludes_driver_completed_rows(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $sql = app(MobileOpenTransactionListQuery::class)
            ->hospitalScheduledDueQuery($user)
            ->toSql();

        $this->assertStringContainsString('NOT (EXISTS', $sql);
        $this->assertStringContainsString('backlog_resolved_at', $sql);
        $this->assertStringContainsString('tb_factory_visit_transaction fvt_stats', $sql);
        $this->assertStringContainsString("fv_stats.status IN ('tare_weighed'", $sql);
    }

    public function test_departed_backlog_row_drops_out_of_backlog_count(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        DB::table('tb_transaction')->where('id', 2)->update([
            'departure_started_at' => '2026-07-30 08:10:00',
        ]);

        $this->assertSame(2, $this->pastPendingCount($user));
    }

    public function test_checked_out_backlog_row_drops_out_of_backlog_count(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        DB::table('tb_transaction')->where('id', 2)->update([
            'departure_started_at' => '2026-07-29 08:10:00',
            'checked_in_at' => '2026-07-29 09:20:00',
            'hospital_checked_out_at' => '2026-07-29 10:05:00',
        ]);

        $this->assertSame(2, $this->pastPendingCount($user));
    }

    /**
     * งานค้างที่เช็คเอาท์แล้วต้องไปโผล่ใน「กำลังดำเนินการ」ไม่ใช่หายไปจากทุกการ์ด
     */
    public function test_checked_out_backlog_row_counts_as_in_progress(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        DB::table('tb_transaction')->where('id', 2)->update([
            'departure_started_at' => '2026-07-29 08:10:00',
            'checked_in_at' => '2026-07-29 09:20:00',
            'hospital_checked_out_at' => '2026-07-29 10:05:00',
        ]);

        $buckets = app(MobileHomeCollectionStatsService::class)
            ->todayBucketCounts($user, MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES);

        $this->assertSame(1, $buckets['in_progress']);
        $this->assertSame(0, $buckets['completed']);
        $this->assertSame(0, $buckets['remaining']);
    }

    public function test_hub_received_open_job_is_not_counted_on_collection_cards(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->timestamp('hub_received_at')->nullable();
        });
        SchemaCache::reset();

        $user = $this->makeFactoryOpsUserWithRoute();
        DB::table('tb_transaction')->where('id', 2)->update([
            'departure_started_at' => '2026-07-29 08:10:00',
            'checked_in_at' => '2026-07-29 09:20:00',
            'hospital_checked_out_at' => '2026-07-29 10:05:00',
            'hub_received_at' => '2026-07-29 11:00:00',
        ]);

        $buckets = app(MobileHomeCollectionStatsService::class)
            ->todayBucketCounts($user, MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES);

        $this->assertSame(0, $buckets['in_progress']);
        $this->assertSame(0, $buckets['remaining']);
        $this->assertSame(0, $buckets['completed']);
    }

    public function test_untouched_backlog_row_is_not_counted_as_in_progress(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $buckets = app(MobileHomeCollectionStatsService::class)
            ->todayBucketCounts($user, MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES);

        $this->assertSame(0, $buckets['in_progress']);
        $this->assertSame(0, $buckets['remaining']);
    }

    /**
     * งานค้างที่ชั่งทั้งคันเสร็จแล้วเป็นงานของฝ่ายอนุมัติ ไม่ใช่งานที่คนขับทำอยู่
     */
    public function test_driver_weighed_backlog_row_is_not_carried_into_in_progress(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        DB::table('tb_transaction')->where('id', 2)->update([
            'departure_started_at' => '2026-07-29 08:10:00',
            'hospital_checked_out_at' => '2026-07-29 10:05:00',
        ]);
        $this->attachFactoryVisit(2, FactoryVisitStatus::PENDING_APPROVAL);

        $buckets = app(MobileHomeCollectionStatsService::class)
            ->todayBucketCounts($user, MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES);

        $this->assertSame(0, $buckets['in_progress']);
        $this->assertSame(0, $buckets['completed']);
    }

    public function test_scoped_backlog_count_also_excludes_started_rows(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        DB::table('tb_transaction')->where('id', 2)->update([
            'checked_in_at' => '2026-07-29 09:20:00',
        ]);

        $scopeCount = new \ReflectionMethod(
            MobileHomeCollectionStatsService::class,
            'countPastPendingForScope',
        );
        $scopeCount->setAccessible(true);

        $this->assertSame(2, $scopeCount->invoke(
            app(MobileHomeCollectionStatsService::class),
            $user,
            MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES,
        ));
    }

    /**
     * ต้องเข้าตามกำหนด ใช้ JSON function ของ MySQL — ตรวจที่ SQL แทน
     */
    public function test_scheduled_due_query_excludes_started_rows(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $sql = app(MobileOpenTransactionListQuery::class)
            ->hospitalScheduledDueQuery($user)
            ->toSql();

        $this->assertStringContainsString('NOT ((', $sql);
        $this->assertStringContainsString('a.departure_started_at IS NOT NULL', $sql);
        $this->assertStringContainsString('a.checked_in_at IS NOT NULL', $sql);
        $this->assertStringContainsString('a.hospital_checked_out_at IS NOT NULL', $sql);
        $this->assertStringContainsString("TRIM(a.departure_started_at) <> ''", $sql);
    }

    private function attachFactoryVisit(
        int $transactionId,
        string $status,
        ?float $tareWeightKg = null,
        int $inactive = 0,
    ): void {
        $visitId = DB::table('tb_factory_visit')->insertGetId([
            'inactive' => $inactive,
            'visit_date' => '2026-07-30',
            'status' => $status,
            'tare_weight_kg' => $tareWeightKg,
            'route_parent_zone_id' => $this->routeId,
        ]);

        DB::table('tb_factory_visit_transaction')->insert([
            'factory_visit_id' => $visitId,
            'transaction_id' => $transactionId,
            'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
        ]);
    }

    private function pastPendingCount(User $user): int
    {
        return app(MobileOpenTransactionListQuery::class)
            ->countHospitalPastPendingForUser($user);
    }

    private function makeFactoryOpsUserWithRoute(): User
    {
        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'พนักงาน EQM',
            'uname' => 'eqm.ops',
            'user_level' => '201',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $userId,
            'parent_zone_id' => $this->routeId,
        ]);

        return User::query()->with(['workRoutes', 'departments'])->findOrFail($userId);
    }
}
