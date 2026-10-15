<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreParentZoneRegionRequest;
use App\Http\Requests\StoreParentZoneRouteRequest;
use App\Http\Requests\StoreTankRequest;
use App\Http\Requests\UpdateParentZoneRequest;
use App\Support\TankFormRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class TankAndParentZoneFormRequestTest extends TestCase
{
    public function test_tank_form_rules_require_color(): void
    {
        $colorRules = TankFormRules::color();

        $this->assertContains('required', $colorRules);
        $this->assertArrayHasKey('color.required', TankFormRules::messages());
    }

    public function test_store_tank_rules_include_code_and_assignment(): void
    {
        $request = StoreTankRequest::create('/tanks', 'POST', []);
        $request->setContainer($this->app);

        $rules = $request->rules();

        $this->assertArrayHasKey('tank_code', $rules);
        $this->assertArrayHasKey('color', $rules);
        $this->assertArrayHasKey('photo', $rules);
        $this->assertArrayHasKey('route_zone_ids', $rules);
    }

    public function test_store_region_rejects_missing_name(): void
    {
        $request = StoreParentZoneRegionRequest::create('/parent-zones/regions', 'POST', [
            'parent_zone_code' => 'N',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset($rules['parent_zone_code']);

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('parent_zone_name', $validator->errors()->toArray());
    }

    public function test_store_route_requires_code_and_name(): void
    {
        $request = StoreParentZoneRouteRequest::create('/parent-zones/routes', 'POST', [
            'apply_all_regions' => '0',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset(
            $rules['parent_ids'],
            $rules['parent_ids.*'],
            $rules['parent_id'],
            $rules['hospital_type_ids'],
            $rules['hospital_type_ids.*'],
            $rules['thailand_province_ids'],
            $rules['thailand_province_ids.*'],
        );

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('parent_zone_code', $errors);
        $this->assertArrayHasKey('parent_zone_name', $errors);
    }

    public function test_update_parent_zone_requires_zone_kind(): void
    {
        $request = UpdateParentZoneRequest::create('/parent-zones/1', 'PUT', [
            'parent_zone_name' => 'ภาคเหนือ',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset(
            $rules['parent_id'],
            $rules['hospital_type_ids'],
            $rules['hospital_type_ids.*'],
            $rules['thailand_province_ids'],
            $rules['thailand_province_ids.*'],
        );

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('zone_kind', $validator->errors()->toArray());
    }
}
