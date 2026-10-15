<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateLineChannelSettingsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateLineChannelSettingsRequestTest extends TestCase
{
    public function test_rejects_out_of_range_near_distance(): void
    {
        $request = UpdateLineChannelSettingsRequest::create('/settings/notifications/line', 'POST', [
            'near_distance_km' => 500,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('near_distance_km', $validator->errors()->toArray());
    }

    public function test_accepts_valid_line_payload(): void
    {
        $request = UpdateLineChannelSettingsRequest::create('/settings/notifications/line', 'POST', [
            'enabled' => '1',
            'near_distance_km' => 2.5,
            'webhook_enabled' => '0',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }
}
