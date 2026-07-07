<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureMobileMenuAccess;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileLocalStorageDeprecatedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(EnsureMobileMenuAccess::class);

        Schema::dropIfExists('tb_local_storage');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_local_storage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->longText('data')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_localstorage_save_rejects_when_legacy_disabled(): void
    {
        Config::set('mobile.offline_emergency.legacy_localstorage_save_enabled', false);

        $user = User::query()->create([
            'email' => 'driver@test.local',
            'password' => 'secret',
            'uname' => 'driver',
            'full_name' => 'Driver',
            'inactive' => 0,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/localstorage/data/save', [
            'data' => json_encode([['id' => '1', 'wg' => '10.00']]),
        ]);

        $response->assertOk()
            ->assertJsonPath('fnsuccess', 'false')
            ->assertJsonPath('deprecated', true);

        $this->assertSame(0, DB::table('tb_local_storage')->count());
    }

    public function test_localstorage_save_writes_when_legacy_enabled(): void
    {
        Config::set('mobile.offline_emergency.legacy_localstorage_save_enabled', true);

        $user = User::query()->create([
            'email' => 'legacy@test.local',
            'password' => 'secret',
            'uname' => 'legacy',
            'full_name' => 'Legacy',
            'inactive' => 0,
        ]);

        Sanctum::actingAs($user);

        $payload = json_encode([['id' => '1', 'wg' => '10.00']]);

        $response = $this->postJson('/api/localstorage/data/save', [
            'data' => $payload,
        ]);

        $response->assertOk()
            ->assertJsonPath('fnsuccess', 'true');

        $this->assertSame(1, DB::table('tb_local_storage')->count());
        $this->assertSame($payload, DB::table('tb_local_storage')->value('data'));
    }
}
