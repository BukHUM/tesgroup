<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Portal\CustomerPortalQueryService;
use App\Support\PortalListFilters;
use App\Support\PortalTransactionTab;
use App\Support\QueryMonitor;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\AssertsQueries;
use Tests\TestCase;

/**
 * Locks the customer-portal transaction list hot path to a bounded query budget.
 * Full HTTP portal auth needs MySQL + LINE/portal fixtures; this covers the service path.
 */
final class PortalListQueryBudgetTest extends TestCase
{
    use AssertsQueries;

    private int $hospitalId;

    protected function setUp(): void
    {
        parent::setUp();

        SchemaCache::reset();
        Cache::flush();
        Config::set('portal.cache_seconds', 0);

        foreach (['tb_transaction', 'tb_waste_type', 'tb_hospital'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_hospital', function (Blueprint $table): void {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_waste_type', function (Blueprint $table): void {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('ref_no')->nullable();
            $table->date('doc_date');
            $table->string('time_in')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('backlog_resolved_at')->nullable();
            $table->timestamps();
        });

        $this->hospitalId = (int) DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'รพ. ทดสอบพอร์ทัล',
            'inactive' => 0,
        ]);

        $wasteId = (int) DB::table('tb_waste_type')->insertGetId([
            'waste_name' => 'ติดเชื้อ',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $today = now()->toDateString();
        for ($i = 1; $i <= 20; $i++) {
            DB::table('tb_transaction')->insert([
                'hospital_id' => $this->hospitalId,
                'waste_type_id' => $wasteId,
                'ref_no' => 'PT-'.$i,
                'doc_date' => $today,
                'time_in' => '08:00',
                'inactive' => 0,
                'departure_started_at' => null,
                'checked_in_at' => null,
                'hospital_checked_out_at' => null,
                'customer_confirmed_at' => null,
                'backlog_resolved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    #[Test]
    public function portal_list_hot_path_uses_bounded_queries(): void
    {
        $service = app(CustomerPortalQueryService::class);
        $filters = new PortalListFilters(null, null, null, null);
        $hospitalId = $this->hospitalId;

        $this->trackQueries(function () use ($service, $hospitalId, $filters): void {
            $service->tabCounts($hospitalId);
            $service->paginatedForTab($hospitalId, PortalTransactionTab::PENDING, $filters, 20);
            $service->wasteTypesForHospital($hospitalId);
        });

        // tabCounts (1) + paginate count/select + wasteType eager + wasteTypes pluck/get + SchemaCache listing
        $this->assertQueryCountAtMost(12);
        $this->assertSame(
            [],
            $this->app->make(QueryMonitor::class)->duplicates(3),
            'Reportable duplicates (count ≥ 3) indicate N+1 on the portal list path.'
        );
    }
}
