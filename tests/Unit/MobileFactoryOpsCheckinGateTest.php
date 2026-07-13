<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileFactoryOpsUserPolicy;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFactoryOpsCheckinGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_user_department');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_appversion');

        Schema::create('tb_department', function (Blueprint $table) {
            $table->string('dep_id', 10)->primary();
            $table->string('dep_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 10);
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('user_level', 10)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_dashboards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->integer('inactive')->default(0);
            $table->json('mobile_layout_json')->nullable();
        });

        Schema::create('tb_role_dashboard', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('dashboard_id');
            $table->boolean('is_default')->default(false);
            $table->json('mobile_layout_json')->nullable();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->string('version_id')->nullable();
        });

        DB::table('tb_appversion')->insert(['version_id' => '1.0.0']);
    }

    public function test_factory_ops_user_exempt_when_setting_off_by_default(): void
    {
        $user = $this->makeFactoryOpsUser();

        $policy = app(MobileFactoryOpsUserPolicy::class);

        $this->assertTrue($policy->isFactoryOpsUser($user));
        $this->assertTrue($policy->shouldExemptFromEmployeeCheckinGate($user));
        $this->assertTrue(app(MobileRemoteConfigService::class)->shouldBypassCheckinGateForUser($user));
    }

    public function test_factory_ops_user_requires_checkin_when_setting_on(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_factory_ops_require_employee_checkin',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = $this->makeFactoryOpsUser();
        $policy = app(MobileFactoryOpsUserPolicy::class);

        $this->assertTrue($policy->isFactoryOpsUser($user));
        $this->assertFalse($policy->shouldExemptFromEmployeeCheckinGate($user));
    }

    public function test_driver_user_not_treated_as_factory_ops(): void
    {
        DB::table('tb_department')->insert([
            'dep_id' => '101',
            'dep_name' => 'พนักงานเก็บขน',
            'inactive' => 0,
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'พนักงาน EQM',
            'uname' => 'eqm.test',
            'user_level' => '101',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->findOrFail($userId);

        $policy = app(MobileFactoryOpsUserPolicy::class);

        $this->assertFalse($policy->isFactoryOpsUser($user));
        $this->assertFalse($policy->shouldExemptFromEmployeeCheckinGate($user));
    }

    public function test_api_payload_includes_factory_ops_require_flag(): void
    {
        $user = $this->makeFactoryOpsUser();

        $payload = app(MobileRemoteConfigService::class)->apiPayload($user, false);

        $this->assertArrayHasKey('factory_ops_require_employee_checkin', $payload['flags']);
        $this->assertFalse($payload['flags']['factory_ops_require_employee_checkin']);
    }

    public function test_factory_ops_api_payload_bypasses_departure_and_can_resolve_backlog(): void
    {
        $user = $this->makeFactoryOpsUser();

        $payload = app(MobileRemoteConfigService::class)->apiPayload($user, false);

        $this->assertTrue($payload['flags']['bypass_departure_prereqs']);
        $this->assertTrue($payload['departure_prerequisites']['can_depart']);
        $this->assertSame([], $payload['departure_prerequisites']['missing']);
        $this->assertTrue($payload['user_overrides']['can_resolve_backlog']);
    }

    public function test_factory_ops_collection_field_action_blocked_by_mutation_guard(): void
    {
        $user = $this->makeFactoryOpsUser();

        $violation = app(\App\Services\Mobile\MobileMutationGuard::class)
            ->validateCollectionFieldAction($user);

        $this->assertNotNull($violation);
        $this->assertSame('false', $violation['fnsuccess']);
    }

    private function makeFactoryOpsUser(): User
    {
        DB::table('tb_department')->insert([
            'dep_id' => '201',
            'dep_name' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ EQM',
            'inactive' => 0,
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'พนักงาน EQM',
            'uname' => 'eqm.ops',
            'user_level' => '201',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }
}
