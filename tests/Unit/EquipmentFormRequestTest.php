<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreInverterRequest;
use App\Http\Requests\StorePrinterRequest;
use App\Http\Requests\StoreScaleRequest;
use App\Support\EquipmentFormRules;
use App\Support\EquipmentInventoryStatus;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class EquipmentFormRequestTest extends TestCase
{
    public function test_shared_equipment_form_rules_include_photo_and_routes(): void
    {
        $this->assertArrayHasKey('photo', EquipmentFormRules::photo());
        $this->assertArrayHasKey('route_zone_ids', EquipmentFormRules::routeZones());
    }

    public function test_store_printer_rules_include_assignment_fields(): void
    {
        $request = StorePrinterRequest::create('/printers', 'POST', []);
        $request->setContainer($this->app);

        $rules = $request->rules();

        $this->assertArrayHasKey('serial_number', $rules);
        $this->assertArrayHasKey('photo', $rules);
        $this->assertArrayHasKey('route_zone_ids', $rules);
    }

    public function test_store_scale_rejects_low_capacity_without_hitting_unique(): void
    {
        $request = StoreScaleRequest::create('/scales', 'POST', [
            'brand' => 'X',
            'model' => 'Y',
            'scale_type' => 'digital',
            'max_capacity' => 0,
            'status' => EquipmentInventoryStatus::ACTIVE,
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset($rules['serial_number'], $rules['hospital_id']);

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('max_capacity', $validator->errors()->toArray());
    }

    public function test_store_inverter_rejects_invalid_status_without_hitting_unique(): void
    {
        $request = StoreInverterRequest::create('/inverters', 'POST', [
            'brand' => 'X',
            'model' => 'Y',
            'inverter_type' => 'ac',
            'power_rating' => 1,
            'input_voltage' => 220,
            'output_voltage' => 220,
            'status' => 'broken',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset($rules['serial_number'], $rules['hospital_id']);

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }
}
