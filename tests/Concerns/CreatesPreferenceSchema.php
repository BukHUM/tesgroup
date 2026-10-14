<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/**
 * Minimal sqlite-safe schema for preference feature tests (avoids full RefreshDatabase migrations).
 */
trait CreatesPreferenceSchema
{
    protected function setUpPreferenceSchema(): void
    {
        Schema::dropIfExists('tb_user_preferences');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table): void {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code')->nullable();
            $table->string('email')->nullable();
            $table->string('full_name')->nullable();
            $table->string('password')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('user_level')->default(0);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tb_user_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('key', 100);
            $table->json('value');
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });
    }

    protected function makePreferenceUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'uname' => 'pref_'.uniqid(),
            'user_code' => 'U'.random_int(1000, 9999),
            'email' => uniqid('pref_', true).'@example.test',
            'full_name' => 'Preference Tester',
            'password' => Hash::make('password'),
            'inactive' => 0,
            'user_level' => 1,
        ], $overrides));
    }
}
