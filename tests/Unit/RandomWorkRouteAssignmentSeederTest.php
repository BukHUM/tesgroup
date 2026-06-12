<?php

namespace Tests\Unit;

use Database\Seeders\RandomWorkRouteAssignmentSeeder;
use Tests\TestCase;

class RandomWorkRouteAssignmentSeederTest extends TestCase
{
    public function test_field_staff_get_one_route(): void
    {
        $seeder = new RandomWorkRouteAssignmentSeeder;

        $count = $this->invoke($seeder, 'routeAssignmentCount', [['501'], 17]);

        $this->assertSame(1, $count);
    }

    public function test_office_staff_get_between_one_and_five_routes(): void
    {
        $seeder = new RandomWorkRouteAssignmentSeeder;

        for ($i = 0; $i < 20; $i++) {
            $count = $this->invoke($seeder, 'routeAssignmentCount', [['201'], 17]);
            $this->assertGreaterThanOrEqual(1, $count);
            $this->assertLessThanOrEqual(5, $count);
        }
    }

    public function test_pick_random_routes_returns_unique_ids(): void
    {
        $seeder = new RandomWorkRouteAssignmentSeeder;
        $pool = [10, 20, 30, 40, 50];

        $picked = $this->invoke($seeder, 'pickRandomRoutes', [$pool, 3]);

        $this->assertCount(3, $picked);
        $this->assertCount(3, array_unique($picked));
        foreach ($picked as $id) {
            $this->assertContains($id, $pool);
        }
    }

    private function invoke(object $object, string $method, array $args): mixed
    {
        $ref = new \ReflectionMethod($object, $method);
        $ref->setAccessible(true);

        return $ref->invokeArgs($object, $args);
    }
}
