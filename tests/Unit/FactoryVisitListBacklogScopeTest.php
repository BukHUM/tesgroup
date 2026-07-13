<?php

namespace Tests\Unit;

use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FactoryVisitListBacklogScopeTest extends TestCase
{
    public function test_actionable_statuses_exclude_approved_and_closed(): void
    {
        $statuses = FactoryVisitStatus::actionableStatuses();

        $this->assertContains(FactoryVisitStatus::PENDING_APPROVAL, $statuses);
        $this->assertContains(FactoryVisitStatus::TARE_WEIGHED, $statuses);
        $this->assertContains(FactoryVisitStatus::ARRIVED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::APPROVED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::CLOSED, $statuses);
    }

    public function test_constrain_list_includes_today_or_older_actionable(): void
    {
        /** @var Builder $query */
        $query = DB::table('tb_factory_visit')->where('inactive', 0);
        app(FactoryVisitService::class)->constrainListToDateOrBacklog($query, '2026-07-13');

        $sql = $query->toSql();
        $bindings = $query->getBindings();

        $this->assertStringContainsString('visit_date', $sql);
        $this->assertContains('2026-07-13', $bindings);
        $this->assertContains(FactoryVisitStatus::PENDING_APPROVAL, $bindings);
        $this->assertContains(FactoryVisitStatus::TARE_WEIGHED, $bindings);
        $this->assertContains(FactoryVisitStatus::ARRIVED, $bindings);
    }
}
