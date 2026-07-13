<?php

namespace Tests\Unit;

use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FactoryVisitListBacklogScopeTest extends TestCase
{
    public function test_ops_approval_queue_excludes_driver_arrived_stages(): void
    {
        $statuses = FactoryVisitStatus::opsApprovalQueueStatuses();

        $this->assertSame(
            [
                FactoryVisitStatus::TARE_WEIGHED,
                FactoryVisitStatus::PENDING_APPROVAL,
            ],
            $statuses,
        );
        $this->assertNotContains(FactoryVisitStatus::ARRIVED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::GROSS_WEIGHED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::UNLOADED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::APPROVED, $statuses);
        $this->assertNotContains(FactoryVisitStatus::CLOSED, $statuses);
    }

    public function test_constrain_list_is_ops_queue_through_today(): void
    {
        /** @var Builder $query */
        $query = DB::table('tb_factory_visit')->where('inactive', 0);
        app(FactoryVisitService::class)->constrainListToDateOrBacklog($query, '2026-07-13');

        $bindings = $query->getBindings();

        $this->assertContains('2026-07-13', $bindings);
        $this->assertContains(FactoryVisitStatus::PENDING_APPROVAL, $bindings);
        $this->assertContains(FactoryVisitStatus::TARE_WEIGHED, $bindings);
        $this->assertNotContains(FactoryVisitStatus::ARRIVED, $bindings);
    }
}
