<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Car;
use App\Models\Role;
use App\Models\User;
use App\Policies\CarPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class CarPolicyTest extends TestCase
{
    public function test_cars_or_car_permission_allows_access(): void
    {
        $policy = new CarPolicy;
        $car = $this->carStub();

        $withCars = $this->userWithPermissions(['cars' => true]);
        $withCar = $this->userWithPermissions(['car' => true]);
        $denied = $this->userWithPermissions(['hospitals' => true]);

        $this->assertTrue($policy->viewAny($withCars));
        $this->assertTrue($policy->viewAny($withCar));
        $this->assertTrue($policy->update($withCars, $car));
        $this->assertTrue($policy->bulkUpdate($withCars));
        $this->assertFalse($policy->viewAny($denied));
        $this->assertFalse($policy->bulkUpdate($denied));
    }

    private function carStub(): Car
    {
        $car = new Car;
        $car->id = 1;

        return $car;
    }

    /**
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithPermissions(array $webPermissions): User
    {
        $user = new User;
        $user->setRelation('activeRoles', new Collection([
            new Role([
                'name' => 'Staff',
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => 1000,
            ]),
        ]));

        return $user;
    }
}
