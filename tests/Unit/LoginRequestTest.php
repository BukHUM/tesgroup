<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class LoginRequestTest extends TestCase
{
    public function test_rejects_short_password(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'emp001',
            'password' => '123',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_accepts_valid_payload_and_trims_identifier(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => '  emp001  ',
            'password' => 'secret1',
            'remember' => '1',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
        $this->assertSame('emp001', $request->loginIdentifier());
        $this->assertTrue($request->remember());
    }
}
