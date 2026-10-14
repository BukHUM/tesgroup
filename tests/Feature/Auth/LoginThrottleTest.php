<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class LoginThrottleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('login');

        Schema::dropIfExists('tb_user');
        Schema::create('tb_user', function (Blueprint $table): void {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_web_login_route_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'throttle@example.test',
                'password' => 'wrong-password',
            ]);
        }

        $this->from('/login')->post('/login', [
            'email' => 'throttle@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_web_login_uses_generic_error_message(): void
    {
        RateLimiter::clear('login');

        $this->from('/login')->post('/login', [
            'email' => 'nobody@example.test',
            'password' => 'wrong-password-123',
        ])->assertSessionHasErrors([
            'email' => 'รหัสพนักงานหรือรหัสผ่านไม่ถูกต้อง',
        ]);
    }
}
