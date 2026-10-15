<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreHospitalTypeRequest;
use App\Http\Requests\SyncParentZoneFactoriesRequest;
use App\Http\Requests\SyncParentZoneHospitalsRequest;
use App\Http\Requests\SyncParentZoneStaffRequest;
use App\Http\Requests\UpdateHospitalTypeRequest;
use App\Models\HospitalType;
use App\Models\Role;
use App\Models\User;
use App\Policies\HospitalTypePolicy;
use App\Support\HospitalTypeFormRules;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class HospitalTypeAndSyncFormRequestTest extends TestCase
{
    public function test_hospital_type_policy_uses_hospitals_permission(): void
    {
        $policy = new HospitalTypePolicy;
        $allowed = $this->userWithPermissions(['hospitals' => true]);
        $denied = $this->userWithPermissions(['waste_types' => true]);
        $model = new HospitalType;
        $model->id = 1;

        $this->assertTrue($policy->viewAny($allowed));
        $this->assertTrue($policy->update($allowed, $model));
        $this->assertFalse($policy->viewAny($denied));
    }

    public function test_store_hospital_type_requires_name(): void
    {
        $request = StoreHospitalTypeRequest::create('/hospital-types', 'POST', []);
        $request->setContainer($this->app);

        $rules = $request->rules();
        // Avoid unique DB hit
        $rules['type_name'] = ['required', 'string', 'max:50'];

        $validator = Validator::make($request->all(), $rules, HospitalTypeFormRules::messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('type_name', $validator->errors()->toArray());
    }

    public function test_update_hospital_type_rules_include_inactive(): void
    {
        $request = UpdateHospitalTypeRequest::create('/hospital-types/1', 'PUT', [
            'type_name' => 'รพ.ทั่วไป',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        $rules['type_name'] = ['required', 'string', 'max:50'];

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('inactive', $validator->errors()->toArray());
    }

    public function test_sync_requests_expose_id_array_rules(): void
    {
        $this->assertArrayHasKey('user_ids', (new SyncParentZoneStaffRequest)->rules());
        $this->assertArrayHasKey('hospital_ids', (new SyncParentZoneHospitalsRequest)->rules());
        $this->assertArrayHasKey('factory_ids', (new SyncParentZoneFactoriesRequest)->rules());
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
