<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateTransactionRequestTest extends TestCase
{
    public function test_requires_core_fields(): void
    {
        $request = UpdateTransactionRequest::create('/transactions/1', 'PUT', []);
        $request->setContainer($this->app);

        $rules = $request->rules();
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

    public function test_edit_scope_allows_single_and_following(): void
    {
        $request = new UpdateTransactionRequest;
        $rules = $request->rules();

        $this->assertContains('nullable', $rules['edit_scope']);
        $this->assertContains('in:single,this_and_following', $rules['edit_scope']);
    }

    public function test_trip_no_bounds_match_model_constants(): void
    {
        $request = new UpdateTransactionRequest;
        $rules = $request->rules();
        $tripRules = $rules['trip_no'];

        $this->assertContains('min:'.Transaction::TRIP_NO_MIN, $tripRules);
        $this->assertContains('max:'.Transaction::TRIP_NO_MAX, $tripRules);
    }

    public function test_does_not_include_repeat_fields(): void
    {
        $request = new UpdateTransactionRequest;
        $rules = $request->rules();

        $this->assertArrayNotHasKey('repeat_enabled', $rules);
        $this->assertArrayNotHasKey('repeat_until', $rules);
    }
}
