<?php

namespace Tests\Feature;

use App\Models\MyUser;
use App\Models\Role;
use App\Models\User;
use App\Services\TransactionBacklogResolutionService;
use App\Support\TransactionBacklogScope;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Sanctum tokens are issued on {@see MyUser}; backlog policy requires {@see User}.
 * Without MobileAuthUserResolver, PHP TypeError often surfaces as HTTP 302 to the client.
 */
class MobileBacklogResolutionHttpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureMobileMaintenanceMode::class,
            \App\Http\Middleware\EnsureMobileMenuAccess::class,
        ]);

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('description')->nullable();
            $table->integer('hierarchy_level')->default(0);
            $table->integer('inactive')->default(0);
            $table->json('permissions')->nullable();
            $table->json('web_permissions')->nullable();
            $table->boolean('allow_web_login')->default(true);
            $table->boolean('allow_mobile_login')->default(true);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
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

    public function test_resolve_with_my_user_token_returns_json_success(): void
    {
        $user = $this->createAdminUser();
        $auth = MyUser::query()->findOrFail($user->id);
        Sanctum::actingAs($auth);

        $this->mock(TransactionBacklogResolutionService::class, function ($mock) use ($user) {
            $mock->shouldReceive('apply')
                ->once()
                ->withArgs(function ($ids, $action, $reasonCode, $note, $date, $actor, $source) use ($user) {
                    return $ids === [101]
                        && $action === 'cancel'
                        && $reasonCode === 'customer_cancel'
                        && $actor instanceof User
                        && (int) $actor->id === (int) $user->id
                        && $source === 'mobile';
                })
                ->andReturn([
                    'processed' => 1,
                    'skipped' => [],
                    'batch_id' => 'batch-test',
                    'resolutions' => [],
                ]);
        });

        $response = $this->postJson('/api/mobile/transactions/resolve-backlog', [
            'ids' => [101],
            'action' => 'cancel',
            'reason_code' => 'customer_cancel',
            'reason_note' => 'ทดสอบ',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('processed', 1)
            ->assertJsonPath('message', 'จัดการงานค้างสำเร็จ 1 รายการ');
    }

    public function test_resolve_alias_mobiletransection_path_works(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs(MyUser::query()->findOrFail($user->id));

        $this->mock(TransactionBacklogResolutionService::class, function ($mock) {
            $mock->shouldReceive('apply')
                ->once()
                ->andReturn([
                    'processed' => 1,
                    'skipped' => [],
                    'batch_id' => 'batch-alias',
                    'resolutions' => [],
                ]);
        });

        $response = $this->postJson('/api/mobiletransection/resolve-backlog', [
            'ids' => [202],
            'action' => 'cancel',
            'reason_code' => 'other',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('processed', 1);
    }

    public function test_resolve_returns_422_with_skip_reason_when_none_processed(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs(MyUser::query()->findOrFail($user->id));

        $this->mock(TransactionBacklogResolutionService::class, function ($mock) {
            $mock->shouldReceive('apply')
                ->once()
                ->andReturn([
                    'processed' => 0,
                    'skipped' => [
                        ['id' => 55, 'reason' => 'รายการนี้ไม่ใช่งานค้างแล้ว'],
                    ],
                    'batch_id' => null,
                    'resolutions' => [],
                ]);
        });

        $response = $this->postJson('/api/mobile/transactions/resolve-backlog', [
            'ids' => [55],
            'action' => 'cancel',
            'reason_code' => 'customer_cancel',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('processed', 0)
            ->assertJsonFragment(['message' => 'ไม่สามารถจัดการงานค้างได้ — รายการนี้ไม่ใช่งานค้างแล้ว']);
    }

    public function test_unauthenticated_resolve_is_not_302(): void
    {
        $response = $this->postJson('/api/mobile/transactions/resolve-backlog', [
            'ids' => [1],
            'action' => 'cancel',
            'reason_code' => 'customer_cancel',
        ]);

        $this->assertNotSame(302, $response->status());
        $this->assertTrue(in_array($response->status(), [401, 403], true));
    }

    public function test_resolve_over_max_batch_returns_thai_message(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs(MyUser::query()->findOrFail($user->id));

        $ids = range(1, TransactionBacklogScope::MAX_BATCH + 1);

        $response = $this->postJson('/api/mobile/transactions/resolve-backlog', [
            'ids' => $ids,
            'action' => 'cancel',
            'reason_code' => 'customer_cancel',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['ids']);

        $message = (string) data_get($response->json(), 'errors.ids.0');
        $this->assertStringContainsString(
            (string) TransactionBacklogScope::MAX_BATCH,
            $message,
        );
        $this->assertStringNotContainsString('validation.max.array', $message);
    }

    public function test_reason_options_include_max_batch(): void
    {
        $user = $this->createAdminUser();
        Sanctum::actingAs(MyUser::query()->findOrFail($user->id));

        $response = $this->getJson('/api/mobile/transactions/backlog-reasons');

        $response->assertOk()
            ->assertJsonPath('max_batch', TransactionBacklogScope::MAX_BATCH);
    }

    private function createAdminUser(): User
    {
        $role = Role::query()->create([
            'name' => 'Admin',
            'description' => 'test admin',
            'hierarchy_level' => 1,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode(['transactions', 'backlog_resolve']),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $user = User::query()->create([
            'email' => 'backlog-admin@test.local',
            'password' => 'password',
            'uname' => 'backlog_admin',
            'full_name' => 'Backlog Admin',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        return $user->fresh(['roles']);
    }
}
