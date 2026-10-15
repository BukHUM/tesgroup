<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class StoreTransactionRequestTest extends TestCase
{
    public function test_requires_core_fields(): void
    {
        $request = StoreTransactionRequest::create('/transactions', 'POST', []);
        $request->setContainer($this->app);

        $rules = $request->rules();
        // Avoid DB-backed exists rules in unit test
        foreach (['route_parent_zone_id', 'hospital_id', 'factory_id', 'driver_id', 'waste_type_id'] as $key) {
            $rules[$key] = ['required'];
        }

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('doc_date', $errors);
        $this->assertArrayHasKey('hospital_id', $errors);
        $this->assertArrayHasKey('driver_id', $errors);
    }

    public function test_repeat_until_required_when_repeat_enabled(): void
    {
        $request = StoreTransactionRequest::create('/transactions', 'POST', [
            'doc_date' => now()->toDateString(),
            'route_parent_zone_id' => 1,
            'hospital_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'waste_type_id' => 1,
            'tankcar' => 'N',
            'time_in' => '08:00',
            'repeat_enabled' => '1',
            'repeat_frequency' => 'weekly',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        foreach (['route_parent_zone_id', 'hospital_id', 'factory_id', 'driver_id', 'waste_type_id'] as $key) {
            $rules[$key] = ['required'];
        }

        $validator = Validator::make($request->all(), $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('repeat_until', $validator->errors()->toArray());
    }

    public function test_trip_no_bounds_match_model_constants(): void
    {
        $request = new StoreTransactionRequest;
        $rules = $request->rules();
        $tripRules = $rules['trip_no'];

        $this->assertContains('min:'.Transaction::TRIP_NO_MIN, $tripRules);
        $this->assertContains('max:'.Transaction::TRIP_NO_MAX, $tripRules);
    }
}
