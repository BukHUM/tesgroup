<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\UserMfaService;
use App\Support\SchemaCache;
use App\Support\Totp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class UserMfaServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->id();
                $table->string('uname', 50)->nullable();
                $table->string('email', 50)->nullable();
                $table->string('password', 255)->nullable();
                $table->text('mfa_secret')->nullable();
                $table->timestamp('mfa_confirmed_at')->nullable();
                $table->text('mfa_recovery_codes')->nullable();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('tb_user', 'mfa_secret')) {
            Schema::table('tb_user', function (Blueprint $table) {
                $table->text('mfa_secret')->nullable();
                $table->timestamp('mfa_confirmed_at')->nullable();
                $table->text('mfa_recovery_codes')->nullable();
            });
        }
        SchemaCache::reset();
    }

    public function test_confirm_enrollment_and_verify_totp(): void
    {
        $user = User::query()->create([
            'uname' => 'mfa_tester',
            'email' => 'mfa@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $mfa = app(UserMfaService::class);
        $started = $mfa->beginEnrollment($user);
        $code = Totp::codeAt($started['secret']);
        $recovery = $mfa->confirmEnrollment($user->fresh(), $code);

        $user->refresh();
        $this->assertTrue($user->hasMfaEnabled());
        $this->assertCount(8, $recovery);
        $this->assertTrue($mfa->verifyLoginCode($user, Totp::codeAt((string) $user->mfa_secret)));
        $this->assertTrue($mfa->verifyLoginCode($user, $recovery[0]));
        $this->assertFalse($mfa->verifyLoginCode($user->fresh(), $recovery[0]));
    }
}
