<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Inverter;
use App\Models\ParentZone;
use App\Models\Printer;
use App\Models\Role;
use App\Models\Scale;
use App\Models\TankQrcode;
use App\Models\User;
use App\Models\WasteType;
use App\Policies\InverterPolicy;
use App\Policies\ParentZonePolicy;
use App\Policies\PrinterPolicy;
use App\Policies\ScalePolicy;
use App\Policies\TankQrcodePolicy;
use App\Policies\WasteTypePolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class ChecksWebPermissionPolicyTest extends TestCase
{
    public function test_matching_permission_allows_and_mismatch_denies(): void
    {
        $cases = [
            [new WasteTypePolicy, 'waste_types', new WasteType],
            [new ParentZonePolicy, 'parent_zones', new ParentZone],
            [new TankQrcodePolicy, 'tanks', new TankQrcode],
            [new PrinterPolicy, 'printers', new Printer],
            [new ScalePolicy, 'scales', new Scale],
            [new InverterPolicy, 'inverters', new Inverter],
        ];

        foreach ($cases as [$policy, $permission, $model]) {
            $model->id = 1;
            $allowed = $this->userWithPermissions([$permission => true]);
            $denied = $this->userWithPermissions(['hospitals' => true]);

            $this->assertTrue($policy->viewAny($allowed), $permission.' should allow');
            $this->assertTrue($policy->view($allowed, $model), $permission.' view');
            $this->assertTrue($policy->create($allowed), $permission.' create');
            $this->assertTrue($policy->update($allowed, $model), $permission.' update');
            $this->assertTrue($policy->delete($allowed, $model), $permission.' delete');

            $this->assertFalse($policy->viewAny($denied), $permission.' should deny');
            $this->assertFalse($policy->update($denied, $model), $permission.' update deny');
        }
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
