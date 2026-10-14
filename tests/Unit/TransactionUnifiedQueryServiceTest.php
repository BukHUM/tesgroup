<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\TransactionUnifiedQueryService;
use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionUnifiedQueryServiceTest extends TestCase
{
    #[Test]
    public function resolve_index_table_uses_live_for_recent_date_range(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $request = Request::create('/transactions', 'GET', ['status' => 'pending']);
        $start = now()->subDays(7)->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::liveTransactions(), $table);
    }

    #[Test]
    public function resolve_index_table_uses_unified_for_overdue_status(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);

        $request = Request::create('/transactions', 'GET', ['status' => 'overdue']);
        $start = now()->subDays(7)->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::allTransactions(), $table);
    }

    #[Test]
    public function resolve_index_table_uses_unified_when_searching(): void
    {
        config(['transaction.unified_query.prefer_live_table' => true]);

        $request = Request::create('/transactions', 'GET', ['search' => 'TN-0001']);
        $start = now()->format('Y-m-d');
        $end = now()->format('Y-m-d');

        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $start, $end);

        $this->assertSame(TransactionTables::allTransactions(), $table);
    }

    #[Test]
    public function index_stats_aggregates_card_counts_in_one_query(): void
    {
        $this->createTransactionTableForStats();

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'doc_date' => $tomorrow,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => now(),
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => now(),
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'doc_date' => $yesterday,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $request = Request::create('/transactions', 'GET');
        $stats = app(TransactionUnifiedQueryService::class)->indexStats($request, $today, $tomorrow);
        $cards = collect($stats['cards'])->keyBy('filter_value');

        $this->assertSame(4, $stats['total_for_percent']);
        $this->assertSame(4, $cards['']['value']);
        $this->assertSame(1, $cards['scheduled']['value']);
        $this->assertSame(1, $cards['pending']['value']);
        $this->assertSame(1, $cards['in_progress']['value']);
        $this->assertSame(1, $cards['completed']['value']);
        $this->assertSame(1, $cards['overdue']['value']);
    }

    #[Test]
    public function index_stats_scopes_counts_to_user_work_routes(): void
    {
        $this->createTransactionTableForStats();
        $this->seedMultiRouteTransactions();

        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $today = now()->format('Y-m-d');
        $request = Request::create('/transactions', 'GET');

        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('workRouteIds')->willReturn([10]);

        $stats = app(TransactionUnifiedQueryService::class)->indexStats($request, $today, $today, $user);
        $cards = collect($stats['cards'])->keyBy('filter_value');

        $this->assertSame(1, $stats['total_for_percent']);
        $this->assertSame(1, $cards['pending']['value']);
        $this->assertSame(1, $cards['overdue']['value']);
        $this->assertSame(0, $cards['completed']['value']);
    }

    #[Test]
    public function index_stats_admin_sees_all_routes(): void
    {
        $this->createTransactionTableForStats();
        $this->seedMultiRouteTransactions();

        config(['transaction.unified_query.prefer_live_table' => true]);
        config(['transaction.unified_query.live_only_within_days' => 120]);

        $today = now()->format('Y-m-d');
        $request = Request::create('/transactions', 'GET');

        $admin = $this->createMock(User::class);
        $admin->method('isAdmin')->willReturn(true);
        $admin->method('workRouteIds')->willReturn([10]);

        $stats = app(TransactionUnifiedQueryService::class)->indexStats($request, $today, $today, $admin);
        $cards = collect($stats['cards'])->keyBy('filter_value');

        $this->assertSame(3, $stats['total_for_percent']);
        $this->assertSame(2, $cards['pending']['value']);
        $this->assertSame(2, $cards['overdue']['value']);
        $this->assertSame(1, $cards['completed']['value']);
    }

    #[Test]
    public function apply_work_route_scope_filters_non_admin_with_routes(): void
    {
        $this->createTransactionTableForStats();
        $this->seedMultiRouteTransactions();

        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('workRouteIds')->willReturn([10]);

        $query = DB::table('tb_transaction as t');
        app(TransactionUnifiedQueryService::class)->applyWorkRouteScope($query, $user);

        $ids = $query->orderBy('t.id')->pluck('t.id')->all();
        $this->assertSame([1, 3], array_map('intval', $ids));
    }

    #[Test]
    public function search_matches_driver_name_and_car_plate(): void
    {
        $this->createTransactionTableForStats();
        $this->createUserAndCarTables();

        $today = now()->format('Y-m-d');
        DB::table('tb_user')->insert([
            ['id' => 1, 'full_name' => 'สมชาย คนขับ', 'user_code' => 'D001', 'uname' => 'somchai', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'full_name' => 'วิชัย อื่น', 'user_code' => 'D002', 'uname' => 'wichai', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tb_car')->insert([
            ['id' => 1, 'car_no' => 'กข-1234', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'car_no' => 'คง-9999', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'driver_id' => 1,
                'car_id' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'driver_id' => 2,
                'car_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $service = app(TransactionUnifiedQueryService::class);

        $byDriver = DB::table('tb_transaction as t');
        $service->applyIndexFilters(
            $byDriver,
            Request::create('/transactions', 'GET', ['search' => 'สมชาย']),
            $today,
            $today,
        );
        $this->assertSame([1], $byDriver->orderBy('t.id')->pluck('t.id')->map(fn ($id) => (int) $id)->all());

        $byPlate = DB::table('tb_transaction as t');
        $service->applyIndexFilters(
            $byPlate,
            Request::create('/transactions', 'GET', ['search' => 'กข-1234']),
            $today,
            $today,
        );
        $this->assertSame([2], $byPlate->orderBy('t.id')->pluck('t.id')->map(fn ($id) => (int) $id)->all());
    }

    #[Test]
    public function filter_route_options_limits_non_admin_to_assigned_routes(): void
    {
        Schema::dropIfExists('tb_parent_zone');
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->boolean('applies_all_regions')->default(false);
            $table->timestamps();
        });
        SchemaCache::reset();

        DB::table('tb_parent_zone')->insert([
            ['id' => 1, 'parent_id' => null, 'parent_zone_code' => 'R1', 'parent_zone_name' => 'ภาค', 'inactive' => 0, 'applies_all_regions' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 10, 'parent_id' => 1, 'parent_zone_code' => '05', 'parent_zone_name' => 'สาย 05', 'inactive' => 0, 'applies_all_regions' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 20, 'parent_id' => 1, 'parent_zone_code' => '06', 'parent_zone_name' => 'สาย 06', 'inactive' => 0, 'applies_all_regions' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $staff = $this->createMock(User::class);
        $staff->method('isAdmin')->willReturn(false);
        $staff->method('workRouteIds')->willReturn([10]);

        $admin = $this->createMock(User::class);
        $admin->method('isAdmin')->willReturn(true);
        $admin->method('workRouteIds')->willReturn([10]);

        $service = app(TransactionUnifiedQueryService::class);
        $staffOptions = collect($service->filterRouteOptions($staff))->pluck('id')->all();
        $adminOptions = collect($service->filterRouteOptions($admin))->pluck('id')->all();

        $this->assertSame([10], $staffOptions);
        $this->assertSame([10, 20], $adminOptions);
    }

    #[Test]
    public function autocomplete_suggestions_include_personnel_and_cars(): void
    {
        $this->createUserAndCarTables();
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
        SchemaCache::reset();

        DB::table('tb_user')->insert([
            ['id' => 1, 'full_name' => 'PAITOON PAIROR', 'user_code' => 'ADM01', 'uname' => 'paitoon', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'full_name' => 'Other User', 'user_code' => 'U002', 'uname' => 'other', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tb_car')->insert([
            ['id' => 1, 'car_no' => 'กข-1234', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'car_no' => 'คง-9999', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('tb_transaction')->insert([
            ['id' => 10, 'ref_no' => 'TN-00000010', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $suggestions = app(TransactionUnifiedQueryService::class)->autocompleteSuggestions('paitoon', 20);
        $types = collect($suggestions)->pluck('type')->all();
        $this->assertContains('personnel', $types);
        $this->assertTrue(
            collect($suggestions)->contains(fn ($row) => $row['type'] === 'personnel' && str_contains(strtolower($row['searchValue']), 'paitoon'))
        );

        $carSuggestions = app(TransactionUnifiedQueryService::class)->autocompleteSuggestions('กข-1234', 20);
        $this->assertTrue(
            collect($carSuggestions)->contains(fn ($row) => $row['type'] === 'car' && $row['searchValue'] === 'กข-1234')
        );
    }

    #[Test]
    public function sanitize_route_filter_clears_unauthorized_route(): void
    {
        Schema::dropIfExists('tb_parent_zone');
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->boolean('applies_all_regions')->default(false);
            $table->timestamps();
        });
        SchemaCache::reset();

        DB::table('tb_parent_zone')->insert([
            ['id' => 1, 'parent_id' => null, 'parent_zone_code' => 'R1', 'parent_zone_name' => 'ภาค', 'inactive' => 0, 'applies_all_regions' => false, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 10, 'parent_id' => 1, 'parent_zone_code' => '05', 'parent_zone_name' => 'สาย 05', 'inactive' => 0, 'applies_all_regions' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('workRouteIds')->willReturn([10]);

        $request = Request::create('/transactions', 'GET', ['route_parent_zone_id' => 99]);
        app(TransactionUnifiedQueryService::class)->sanitizeRouteFilter($request, $user);

        $this->assertNull($request->input('route_parent_zone_id'));
    }

    private function seedMultiRouteTransactions(): void
    {
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'driver_id' => null,
                'car_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 20,
                'driver_id' => null,
                'car_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'doc_date' => $yesterday,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 10,
                'driver_id' => null,
                'car_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'doc_date' => $yesterday,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => null,
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 20,
                'driver_id' => null,
                'car_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'doc_date' => $today,
                'inactive' => 0,
                'checked_in_at' => null,
                'departure_started_at' => null,
                'completed_at' => now(),
                'backlog_resolved_at' => null,
                'route_parent_zone_id' => 20,
                'driver_id' => null,
                'car_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function createTransactionTableForStats(): void
    {
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->text('note')->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('backlog_resolved_at')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->timestamps();
        });
        SchemaCache::reset();
    }

    private function createUserAndCarTables(): void
    {
        Schema::dropIfExists('tb_user');
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('user_code')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('tb_car');
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        foreach (['tb_hospital', 'tb_factory', 'tb_waste_type'] as $table) {
            Schema::dropIfExists($table);
            Schema::create($table, function (Blueprint $blueprint) {
                $blueprint->id();
                $blueprint->string('hospital_name')->nullable();
                $blueprint->string('full_name')->nullable();
                $blueprint->string('waste_name')->nullable();
            });
        }

        SchemaCache::reset();
    }
}
