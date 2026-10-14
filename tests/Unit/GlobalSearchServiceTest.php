<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\GlobalSearchService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GlobalSearchServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->createSearchTables();
        $this->seedSearchData();
    }

    #[Test]
    public function cache_key_differs_by_user_and_route_scope(): void
    {
        $service = app(GlobalSearchService::class);

        $adminKey = $service->cacheKey(1, 'eqm', 10, null);
        $staffKey = $service->cacheKey(2, 'eqm', 10, [10]);
        $otherStaffKey = $service->cacheKey(3, 'eqm', 10, [20]);
        $sameStaffKey = $service->cacheKey(2, 'eqm', 10, [10]);

        $this->assertNotSame($adminKey, $staffKey);
        $this->assertNotSame($staffKey, $otherStaffKey);
        $this->assertSame($staffKey, $sameStaffKey);
    }

    #[Test]
    public function admin_sees_hospitals_across_routes(): void
    {
        $admin = $this->mockUser(isAdmin: true, routeIds: [], permissions: ['hospitals']);
        $results = app(GlobalSearchService::class)->searchUncached($admin, 'รพ', 20);
        $ids = collect($results)->where('type', 'hospital')->pluck('id')->all();

        $this->assertEqualsCanonicalizing([1, 2], $ids);
    }

    #[Test]
    public function staff_sees_only_owned_route_hospitals(): void
    {
        $staff = $this->mockUser(isAdmin: false, routeIds: [10], permissions: ['hospitals']);
        $results = app(GlobalSearchService::class)->searchUncached($staff, 'รพ', 20);
        $ids = collect($results)->where('type', 'hospital')->pluck('id')->all();

        $this->assertSame([1], $ids);
    }

    #[Test]
    public function staff_without_routes_gets_empty_scoped_types(): void
    {
        $staff = $this->mockUser(isAdmin: false, routeIds: [], permissions: ['hospitals', 'transactions', 'cars', 'users']);
        $results = app(GlobalSearchService::class)->searchUncached($staff, 'รพ', 20);

        $this->assertSame([], $results);
    }

    #[Test]
    public function master_data_still_visible_without_routes(): void
    {
        $staff = $this->mockUser(isAdmin: false, routeIds: [], permissions: ['waste_types']);
        $results = app(GlobalSearchService::class)->searchUncached($staff, 'ติดเชื้อ', 20);

        $this->assertCount(1, $results);
        $this->assertSame('waste_type', $results[0]['type']);
    }

    #[Test]
    public function transaction_search_matches_hospital_name_within_route(): void
    {
        $staff = $this->mockUser(isAdmin: false, routeIds: [10], permissions: ['transactions']);
        $results = app(GlobalSearchService::class)->searchUncached($staff, 'กาฬสินธุ์', 20);
        $tx = collect($results)->where('type', 'transaction');

        $this->assertCount(1, $tx);
        $this->assertSame(100, $tx->first()['id']);
    }

    #[Test]
    public function resolve_route_scope_null_for_admin(): void
    {
        $admin = $this->mockUser(isAdmin: true, routeIds: [10], permissions: []);
        $this->assertNull(app(GlobalSearchService::class)->resolveRouteScope($admin));
    }

    /**
     * @param  list<int>  $routeIds
     * @param  list<string>  $permissions
     */
    private function mockUser(bool $isAdmin, array $routeIds, array $permissions): User
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn($isAdmin);
        $user->method('workRouteIds')->willReturn($routeIds);
        $user->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => in_array($key, $permissions, true)
        );
        $user->id = 99;

        return $user;
    }

    private function createSearchTables(): void
    {
        foreach ([
            'tb_user', 'tb_user_parent_zone', 'tb_hospital', 'tb_factory', 'tb_factory_parent_zone',
            'tb_supplier', 'tb_car', 'tb_car_parent_zone', 'tb_transaction', 'tb_waste_type',
            'tb_transaction_worker',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('user_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
        });
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->string('hospital_code')->nullable();
            $table->string('tel')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('shot_name')->nullable();
            $table->string('full_name')->nullable();
            $table->string('factory_code')->nullable();
            $table->string('address')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_factory_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('parent_zone_id');
        });
        Schema::create('tb_supplier', function (Blueprint $table) {
            $table->id();
            $table->string('sup_name')->nullable();
            $table->string('sup_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_car_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('parent_zone_id');
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->text('note')->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        SchemaCache::reset();
        // Reset TransactionTables static cache between tests if needed via reflection
        $ref = new \ReflectionClass(\App\Support\TransactionTables::class);
        foreach (['resolvedAllTransactions', 'resolvedAllTransactionDtl', 'resolvedAllTransactionSign'] as $prop) {
            if ($ref->hasProperty($prop)) {
                $p = $ref->getProperty($prop);
                $p->setAccessible(true);
                $p->setValue(null, null);
            }
        }
    }

    private function seedSearchData(): void
    {
        DB::table('tb_hospital')->insert([
            ['id' => 1, 'hospital_name' => 'รพ.กาฬสินธุ์', 'hospital_code' => 'H1', 'tel' => '01', 'parent_zone_id' => 10, 'inactive' => 0],
            ['id' => 2, 'hospital_name' => 'รพ.ขอนแก่น', 'hospital_code' => 'H2', 'tel' => '02', 'parent_zone_id' => 20, 'inactive' => 0],
        ]);
        DB::table('tb_transaction')->insert([
            [
                'id' => 100,
                'ref_no' => 'TN-2601010001',
                'note' => null,
                'doc_date' => now()->format('Y-m-d'),
                'hospital_id' => 1,
                'driver_id' => null,
                'car_id' => null,
                'route_parent_zone_id' => 10,
                'inactive' => 0,
            ],
            [
                'id' => 200,
                'ref_no' => 'TN-2601010002',
                'note' => null,
                'doc_date' => now()->format('Y-m-d'),
                'hospital_id' => 2,
                'driver_id' => null,
                'car_id' => null,
                'route_parent_zone_id' => 20,
                'inactive' => 0,
            ],
        ]);
        DB::table('tb_waste_type')->insert([
            ['id' => 1, 'waste_name' => 'ขยะติดเชื้อ', 'inactive' => 0],
        ]);
    }
}
