<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryVisitMarkUnloadedTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as protected runRefreshDatabase;
    }

    protected function refreshDatabase(): void
    {
        if (! in_array((string) config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Factory visit mark-unloaded tests require MySQL.');
        }

        $this->runRefreshDatabase();
    }

    public function test_mark_unloaded_from_gross_weighed_sets_unloaded(): void
    {
        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => '2026-07-05',
            'factory_id' => 1,
            'car_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 5200,
            'gross_weighed_at' => now(),
            'arrived_at' => now(),
            'created_by' => 1,
        ]);

        $updated = app(FactoryVisitService::class)->markUnloaded($visit, 99);

        $this->assertSame(FactoryVisitStatus::UNLOADED, $updated->status);
    }

    public function test_mark_unloaded_is_idempotent_when_already_unloaded(): void
    {
        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => '2026-07-05',
            'factory_id' => 1,
            'car_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 5200,
            'gross_weighed_at' => now(),
            'arrived_at' => now(),
            'created_by' => 1,
        ]);

        $updated = app(FactoryVisitService::class)->markUnloaded($visit, 99);

        $this->assertSame(FactoryVisitStatus::UNLOADED, $updated->status);
    }
}
