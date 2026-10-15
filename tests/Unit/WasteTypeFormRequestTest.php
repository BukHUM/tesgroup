<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreWasteTypeRequest;
use App\Http\Requests\UpdateWasteTypeRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class WasteTypeFormRequestTest extends TestCase
{
    public function test_store_rejects_missing_waste_name(): void
    {
        $request = StoreWasteTypeRequest::create('/waste-types', 'POST', [
            'note' => 'x',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('waste_name', $validator->errors()->toArray());
    }

    public function test_store_accepts_valid_payload(): void
    {
        $request = StoreWasteTypeRequest::create('/waste-types', 'POST', [
            'waste_name' => 'ขยะติดเชื้อ',
            'note' => null,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }

    public function test_update_requires_inactive_flag(): void
    {
        $request = UpdateWasteTypeRequest::create('/waste-types/1', 'PUT', [
            'waste_name' => 'ขยะทั่วไป',
            'note' => null,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('inactive', $validator->errors()->toArray());
    }
}
