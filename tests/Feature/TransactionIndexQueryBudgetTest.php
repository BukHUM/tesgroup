<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\TransactionIndexRowHydrator;
use App\Support\QueryMonitor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\AssertsQueries;
use Tests\TestCase;

/**
 * Locks the transactions index hydrate path to a bounded query budget (no N+1).
 * Full HTTP /transactions needs MySQL + permissions; this covers the hydrator hot path.
 */
final class TransactionIndexQueryBudgetTest extends TestCase
{
    use AssertsQueries;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'tb_parent_zone_thailand_province',
            'tb_thailand_province',
            'tb_factory_visit_transaction',
            'tb_factory_visit',
            'tb_collection_cancel_requests',
            'tb_collection_satisfaction',
            'tb_transaction_worker',
            'tb_parent_zone',
            'tb_car',
            'tb_waste_type',
            'tb_transaction',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_waste_type', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car', function (Blueprint $table): void {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_parent_zone', function (Blueprint $table): void {
            $table->id();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction', function (Blueprint $table): void {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('hospital_parent_zone_id')->nullable();
            $table->string('hospital_name')->nullable();
            $table->string('factory_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role')->nullable();
            $table->unsignedInteger('seq')->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_collection_satisfaction', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->unique();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        $wasteId = DB::table('tb_waste_type')->insertGetId(['name' => 'ติดเชื้อ', 'inactive' => 0]);
        $driverId = DB::table('tb_user')->insertGetId(['full_name' => 'คนขับ', 'uname' => 'drv', 'inactive' => 0]);
        $carId = DB::table('tb_car')->insertGetId(['car_no' => 'กข-1', 'inactive' => 0]);
        $routeId = DB::table('tb_parent_zone')->insertGetId([
            'parent_zone_code' => 'R1',
            'parent_zone_name' => 'สาย 1',
            'parent_id' => null,
            'inactive' => 0,
        ]);

        for ($i = 1; $i <= 20; $i++) {
            DB::table('tb_transaction')->insert([
                'id' => $i,
                'ref_no' => 'TN-'.$i,
                'waste_type_id' => $wasteId,
                'driver_id' => $driverId,
                'car_id' => $carId,
                'route_parent_zone_id' => $routeId,
                'hospital_parent_zone_id' => null,
                'hospital_name' => 'รพ.'.$i,
                'factory_name' => 'โรงงาน',
                'inactive' => 0,
            ]);
        }
    }

    #[Test]
    public function hydrator_uses_bounded_queries_for_twenty_rows(): void
    {
        $rows = DB::table('tb_transaction')->orderBy('id')->limit(20)->get()->all();
        $paginator = new LengthAwarePaginator($rows, 20, 20);

        $this->trackQueries(function () use ($paginator): void {
            app(TransactionIndexRowHydrator::class)->hydrate($paginator, liveOnly: true);
        });

        // Batch loads (waste, workers, satisfaction, users, cars, zones) — not per-row.
        $this->assertQueryCountAtMost(12);
        $this->assertSame(
            [],
            $this->app->make(QueryMonitor::class)->duplicates(3),
            'Reportable duplicates (count ≥ 3) indicate N+1 on the hydrate path.'
        );

        $first = $paginator->items()[0];
        $this->assertSame('คนขับ', $first->driver->full_name ?? null);
        $this->assertSame('กข-1', $first->car->car_no ?? null);
    }
}
