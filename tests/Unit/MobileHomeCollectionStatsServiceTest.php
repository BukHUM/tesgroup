<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Models\Role;
use App\Models\User;
use App\Services\Mobile\MobileEmployeeTransactionScope;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileHomeCollectionStatsServiceTest extends TestCase
{
    public function test_employee_scope_personnel_only_not_work_route(): void
    {
        $user = new User;
        $user->id = 42;
        $user->setRelation('active_roles', new EloquentCollection);
        $zone = new ParentZone;
        $zone->id = 132;
        $user->setRelation('workRoutes', collect([$zone]));

        $query = DB::table('tb_transaction')->where('inactive', 0);
        MobileEmployeeTransactionScope::constrainForUser($query, $user);

        $sql = $query->toSql();
        if (Schema::hasColumn('tb_transaction', 'driver_id')
            || Schema::hasTable('tb_transaction_worker')) {
            $usesPersonnelScope = str_contains($sql, 'driver_id')
                || str_contains($sql, 'tb_transaction_worker')
                || str_contains($sql, 'worker_id');
            $this->assertTrue($usesPersonnelScope, 'Expected driver/worker personnel scope in SQL');
        } else {
            $this->assertStringContainsString('0 = 1', $sql);
        }
        $this->assertStringNotContainsString('route_parent_zone_id', $sql);
        $this->assertStringNotContainsString('parent_zone_id', $sql);
    }

    public function test_admin_bypasses_employee_scope(): void
    {
        $user = new User;
        $user->id = 1;
        $role = new Role(['name' => 'System Admin', 'inactive' => 0]);
        $user->setRelation('active_roles', new EloquentCollection([$role]));

        $query = DB::table('tb_transaction')->where('inactive', 0);
        MobileEmployeeTransactionScope::constrainForUser($query, $user);

        $sql = $query->toSql();
        $this->assertStringNotContainsString('driver_id', $sql);
        $this->assertStringNotContainsString('route_parent_zone_id', $sql);
    }

    public function test_employee_scope_zero_user_yields_empty_result(): void
    {
        /** @var \Illuminate\Database\Query\Builder $query */
        $query = DB::table('tb_transaction');
        MobileEmployeeTransactionScope::constrain($query, 0);

        $this->assertStringContainsString('0 = 1', $query->toSql());
    }

    public function test_driver_weigh_complete_sql_mentions_factory_visit_when_tables_exist(): void
    {
        $sql = app(\App\Services\Mobile\MobileHomeCollectionStatsService::class)
            ->driverWeighCompleteSql('tb_transaction');

        if (
            \App\Support\SchemaCache::hasTable('tb_factory_visit')
            && \App\Support\SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            $this->assertStringContainsString('tb_factory_visit', $sql);
            $this->assertStringContainsString('tare_weight_kg', $sql);
        } else {
            $this->assertSame('0', $sql);
        }
    }
}
