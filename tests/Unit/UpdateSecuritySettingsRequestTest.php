<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateSecuritySettingsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateSecuritySettingsRequestTest extends TestCase
{
    public function test_rejects_session_timeout_out_of_range(): void
    {
        $request = UpdateSecuritySettingsRequest::create('/settings/security', 'POST', [
            'session_timeout' => 5,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('session_timeout', $validator->errors()->toArray());
    }

    public function test_accepts_valid_security_payload(): void
    {
        $request = UpdateSecuritySettingsRequest::create('/settings/security', 'POST', [
            'two_factor_auth' => '1',
            'login_notifications' => '0',
            'session_timeout' => 60,
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }
}
