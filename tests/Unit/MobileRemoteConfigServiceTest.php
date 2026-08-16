<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileRemoteConfigServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Schema::dropIfExists('tb_user_department');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_appversion');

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
            $table->string('description')->nullable();
            $table->json('mobile_layout_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->smallInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_role_dashboard', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('dashboard_id');
            $table->boolean('is_default')->default(false);
            $table->json('mobile_layout_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->string('version_id', 50)->nullable();
        });

        Schema::create('tb_department', function (Blueprint $table) {
            $table->string('dep_id', 8)->primary();
            $table->string('dep_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->boolean('mobile_training_mode')->nullable();
            $table->boolean('mobile_allow_outside_factory_checkin')->nullable();
            $table->boolean('mobile_show_all_start_work_factories')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 8);
            $table->timestamps();
        });

        \DB::table('tb_appversion')->insert([
            'version_id' => '1.0.0',
        ]);
    }

    public function test_demo_bypass_flags_apply_when_global_demo_enabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_gps', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_proximity', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertTrue($service->shouldBypassGps(false, true));
        $this->assertFalse($service->shouldBypassProximity(false, true));
    }

    public function test_admin_profile_super_bypasses_gps_and_checkin_not_proximity_or_scope(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            'key' => 'mobile_demo_mode_enabled',
            'value' => '0',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($service->shouldBypassGps(true, false));
        $this->assertTrue($service->shouldBypassCheckinGate(true, false));
        $this->assertFalse($service->shouldBypassProximity(true, false));
        $this->assertFalse($service->shouldBypassWorkRouteScope(true, false));
    }

    public function test_api_payload_includes_flags_and_effective_demo(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_hospital_checkin_radius_km', 'value' => '2.5', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_checkin_stale_hours', 'value' => '20', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 5;

        $payload = $service->apiPayload($user, false);

        $this->assertTrue($payload['fnsuccess']);
        $this->assertTrue($payload['flags']['demo_mode_active']);
        $this->assertSame(2.5, $payload['flags']['hospital_checkin_radius_km']);
        $this->assertSame(20, $payload['flags']['checkin_stale_hours']);
        $this->assertSame('last_active_hours', $payload['flags']['checkin_gate_mode']);
        $this->assertTrue($payload['user_overrides']['effective_demo']);
    }

    public function test_api_payload_includes_environment_banner_when_enabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_show_environment_banner', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_environment_banner_text', 'value' => 'โหมดทดสอบ', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 6;

        $payload = $service->apiPayload($user, false);

        $this->assertTrue($payload['flags']['show_environment_banner']);
        $this->assertSame('โหมดทดสอบ', $payload['messages']['environment_banner']);
    }

    public function test_banner_not_exposed_when_demo_mode_disabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_show_environment_banner', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 6;

        $payload = $service->apiPayload($user, false);

        $this->assertFalse($payload['flags']['show_environment_banner']);
    }

    public function test_demo_bypass_backlog_flags_in_api_payload(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_backlog_gate', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_scheduled_due_gate', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_block_today_when_backlog_pending', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 160;

        $payload = $service->apiPayload($user, false);

        $this->assertTrue($payload['flags']['bypass_backlog_gate']);
        $this->assertTrue($payload['flags']['bypass_scheduled_due_gate']);
        $this->assertTrue($payload['flags']['block_today_when_backlog_pending']);
    }

    public function test_advanced_demo_bypass_flags_in_api_payload(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_hardware_scan', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_manual_weight', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_departure_prereqs', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_tank_qr', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_force_sign_modes_none', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_end_day_equipment', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_skip_hospital_tank_qr_check', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_require_equipment_return_before_end_day', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_sign_mode_tes', 'value' => 'signature', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 161;

        $payload = $service->apiPayload($user, false);

        $this->assertTrue($payload['flags']['bypass_hardware_scan']);
        $this->assertTrue($payload['flags']['bypass_manual_weight']);
        $this->assertTrue($payload['flags']['bypass_departure_prereqs']);
        $this->assertTrue($payload['flags']['bypass_tank_qr']);
        $this->assertTrue($payload['flags']['force_sign_modes_none']);
        $this->assertTrue($payload['flags']['bypass_end_day_equipment']);
        $this->assertTrue($payload['flags']['skip_hospital_tank_qr_check']);
        $this->assertFalse($payload['flags']['require_equipment_return_before_end_day']);
        $this->assertTrue($payload['departure_prerequisites']['can_depart']);
        $this->assertSame('none', $payload['sign_modes']['tes']);
        $this->assertSame('none', $payload['sign_modes']['customer']);
        $this->assertSame('none', $payload['sign_modes']['fac']);
    }

    public function test_save_demo_tab_persists_advanced_bypass_flags(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $service->saveFromFormTab([
            'mobile_demo_mode_enabled' => '1',
            'mobile_demo_bypass_hardware_scan' => '1',
            'mobile_demo_bypass_departure_prereqs' => '1',
            'mobile_demo_bypass_end_day_equipment' => '1',
        ], 'demo');

        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_demo_bypass_hardware_scan')->value('value'));
        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_demo_bypass_departure_prereqs')->value('value'));
        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_demo_bypass_end_day_equipment')->value('value'));
    }

    public function test_save_demo_tab_persists_backlog_bypass_flags(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $service->saveFromFormTab([
            'mobile_demo_mode_enabled' => '1',
            'mobile_demo_bypass_backlog_gate' => '1',
            'mobile_demo_bypass_scheduled_due_gate' => '1',
        ], 'demo');

        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_demo_bypass_backlog_gate')->value('value'));
        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_demo_bypass_scheduled_due_gate')->value('value'));
    }

    public function test_save_rules_tab_persists_field_and_maintenance(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $service->saveFromFormTab([
            'mobile_require_gps' => '0',
            'mobile_maintenance_enabled' => '1',
            'mobile_maintenance_message' => 'ปิดชั่วคราว',
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '12',
        ], 'rules');

        $this->assertSame('0', \DB::table('tb_app_settings')->where('key', 'mobile_require_gps')->value('value'));
        $this->assertSame('1', \DB::table('tb_app_settings')->where('key', 'mobile_maintenance_enabled')->value('value'));
        $this->assertSame('ปิดชั่วคราว', \DB::table('tb_app_settings')->where('key', 'mobile_maintenance_message')->value('value'));
        $this->assertSame('first_checkin_today', \DB::table('tb_app_settings')->where('key', 'mobile_checkin_gate_mode')->value('value'));
    }

    public function test_api_payload_includes_show_line_customer_notices_flag(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $user = new User;
        $user->id = 61;

        $payload = $service->apiPayload($user, false);
        $this->assertFalse($payload['flags']['show_line_customer_notices']);

        $service->saveFromFormTab([
            'mobile_show_line_customer_notices' => '1',
        ], 'rules');

        $payload = $service->apiPayload($user, false);
        $this->assertTrue($payload['flags']['show_line_customer_notices']);
    }

    public function test_save_rules_tab_persists_show_line_customer_notices(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $service->saveFromFormTab([
            'mobile_show_line_customer_notices' => '1',
        ], 'rules');

        $this->assertTrue($service->showLineCustomerNotices());
        $this->assertSame(
            '1',
            \DB::table('tb_app_settings')->where('key', 'mobile_show_line_customer_notices')->value('value'),
        );

        $service->saveFromFormTab([], 'rules');
        $this->assertFalse($service->showLineCustomerNotices());
    }

    public function test_save_rules_tab_persists_skip_hospital_tank_qr_check(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $service->saveFromFormTab([
            'mobile_skip_hospital_tank_qr_check' => '1',
        ], 'rules');

        $this->assertTrue($service->skipHospitalTankQrCheck());
        $this->assertSame(
            '1',
            \DB::table('tb_app_settings')->where('key', 'mobile_skip_hospital_tank_qr_check')->value('value'),
        );
    }

    public function test_save_demo_tab_clears_banner_when_demo_disabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_show_environment_banner', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $service->saveFromFormTab([
            'mobile_demo_mode_enabled' => '0',
            'mobile_show_environment_banner' => '1',
            'mobile_environment_banner_text' => 'โหมดทดสอบ',
        ], 'demo');

        $this->assertSame('0', \DB::table('tb_app_settings')->where('key', 'mobile_demo_mode_enabled')->value('value'));
        $this->assertSame('0', \DB::table('tb_app_settings')->where('key', 'mobile_show_environment_banner')->value('value'));
    }

    public function test_training_mode_bypasses_without_global_demo(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            'key' => 'mobile_demo_mode_enabled',
            'value' => '0',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = new User;
        $user->id = 7;
        $user->mobile_training_mode = true;

        $this->assertTrue($service->shouldBypassGpsForUser($user));
        $this->assertTrue($service->effectiveDemoForUser($user));
    }

    public function test_user_override_outside_factory_checkin_overrides_global(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_allow_outside_factory_checkin', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_show_all_start_work_factories', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 9;
        $user->mobile_allow_outside_factory_checkin = true;
        $user->mobile_show_all_start_work_factories = true;

        $this->assertTrue($service->allowOutsideFactoryCheckinForUser($user));
        $this->assertTrue($service->shouldShowAllStartWorkFactoriesForUser($user));

        $user->mobile_allow_outside_factory_checkin = false;
        $this->assertFalse($service->allowOutsideFactoryCheckinForUser($user));
    }

    public function test_allow_outside_factory_does_not_bypass_hospital_proximity(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_proximity', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_allow_outside_factory_checkin', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_hospital_checkin_radius_km', 'value' => '0.2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 42;
        $user->mobile_training_mode = false;
        $user->mobile_allow_outside_factory_checkin = null;

        $this->assertTrue($service->allowOutsideFactoryCheckinForUser($user));
        $this->assertFalse($service->shouldBypassProximityForUser($user));
        $this->assertSame(0.2, $service->hospitalCheckinRadiusKm());

        $payload = $service->apiPayload($user, false);
        $this->assertFalse($payload['flags']['bypass_proximity']);
        $this->assertTrue($payload['flags']['allow_outside_factory_checkin']);
        $this->assertSame(0.2, $payload['flags']['hospital_checkin_radius_km']);
        $this->assertArrayHasKey('allow_outside_hospital_checkin', $payload['flags']);
        $this->assertFalse($payload['flags']['allow_outside_hospital_checkin']);
    }

    public function test_allow_outside_hospital_checkin_flag_in_payload(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_allow_outside_hospital_checkin', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 43;
        $user->mobile_training_mode = false;
        $user->setRelation('roles', new \Illuminate\Database\Eloquent\Collection);

        $this->assertTrue($service->allowOutsideHospitalCheckin());
        $payload = $service->apiPayload($user, false);
        $this->assertTrue($payload['flags']['allow_outside_hospital_checkin']);
        $this->assertFalse($payload['flags']['bypass_proximity']);
    }

    public function test_global_allow_outside_factory_when_user_inherits(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_allow_outside_factory_checkin', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 10;
        $user->mobile_allow_outside_factory_checkin = null;

        $this->assertTrue($service->allowOutsideFactoryCheckinForUser($user));
    }

    public function test_work_route_allow_outside_factory_when_user_inherits_global_off(): void
    {
        Schema::dropIfExists('tb_user_parent_zone');
        Schema::dropIfExists('tb_parent_zone');
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->boolean('mobile_allow_outside_factory_checkin')->default(false);
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_allow_outside_factory_checkin', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $routeOff = new ParentZone;
        $routeOff->id = 1;
        $routeOff->mobile_allow_outside_factory_checkin = false;

        $routeOn = new ParentZone;
        $routeOn->id = 2;
        $routeOn->mobile_allow_outside_factory_checkin = true;

        $user = new User;
        $user->id = 11;
        $user->mobile_allow_outside_factory_checkin = null;
        $user->setRelation('workRoutes', collect([$routeOff, $routeOn]));

        $this->assertTrue($service->allowOutsideFactoryCheckinForUser($user));
        $this->assertTrue($service->userWorkRouteAllowsOutsideFactoryCheckin($user));

        $user->setRelation('workRoutes', collect([$routeOff]));
        $this->assertFalse($service->userWorkRouteAllowsOutsideFactoryCheckin($user));
        $this->assertFalse($service->allowOutsideFactoryCheckinForUser($user));
    }

    public function test_work_route_skip_tank_on_truck_disables_requirement_for_driver(): void
    {
        Schema::dropIfExists('tb_user_parent_zone');
        Schema::dropIfExists('tb_parent_zone');
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->boolean('mobile_skip_tank_on_truck')->default(false);
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $routeOff = new ParentZone;
        $routeOff->id = 1;
        $routeOff->mobile_skip_tank_on_truck = false;

        $routeOn = new ParentZone;
        $routeOn->id = 2;
        $routeOn->mobile_skip_tank_on_truck = true;

        $user = new User;
        $user->id = 12;
        $user->setRelation('workRoutes', collect([$routeOff, $routeOn]));

        $this->assertTrue($service->requireTankOnTruckBeforeDeparture());
        $this->assertTrue($service->userWorkRouteSkipsTankOnTruck($user));
        $this->assertFalse($service->requireTankOnTruckBeforeDepartureForUser($user));

        $user->setRelation('workRoutes', collect([$routeOff]));
        $this->assertFalse($service->userWorkRouteSkipsTankOnTruck($user));
        $this->assertTrue($service->requireTankOnTruckBeforeDepartureForUser($user));
    }

    public function test_today_bag_only_jobs_skip_tank_on_truck_requirement(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('worker_id1')->nullable();
            $table->string('tankcar', 1)->default('N');
            $table->date('doc_date')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 21;
        $user->setRelation('workRoutes', collect());

        \DB::table('tb_transaction')->insert([
            [
                'driver_id' => 21,
                'tankcar' => 'N',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'driver_id' => 21,
                'tankcar' => 'N',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertFalse($service->todayJobsRequireTankOnTruck($user));
        $this->assertFalse($service->requireTankOnTruckBeforeDepartureForUser($user));
    }

    public function test_today_tank_jobs_require_tank_on_truck_even_on_bag_route(): void
    {
        Schema::dropIfExists('tb_user_parent_zone');
        Schema::dropIfExists('tb_parent_zone');
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->boolean('mobile_skip_tank_on_truck')->default(false);
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('tankcar', 1)->default('N');
            $table->date('doc_date')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $routeOn = new ParentZone;
        $routeOn->id = 9;
        $routeOn->mobile_skip_tank_on_truck = true;

        $user = new User;
        $user->id = 22;
        $user->setRelation('workRoutes', collect([$routeOn]));

        \DB::table('tb_transaction')->insert([
            'driver_id' => 22,
            'tankcar' => 'Y',
            'doc_date' => now()->toDateString(),
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($service->userWorkRouteSkipsTankOnTruck($user));
        $this->assertTrue($service->todayJobsRequireTankOnTruck($user));
        $this->assertTrue($service->requireTankOnTruckBeforeDepartureForUser($user));
    }

    public function test_today_partial_and_bag_jobs_skip_tank_on_truck_requirement(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('tankcar', 1)->default('N');
            $table->date('doc_date')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 23;
        $user->setRelation('workRoutes', collect());

        \DB::table('tb_transaction')->insert([
            [
                'driver_id' => 23,
                'tankcar' => 'N',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'driver_id' => 23,
                'tankcar' => 'X',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertFalse($service->todayJobsRequireTankOnTruck($user));
        $this->assertFalse($service->requireTankOnTruckBeforeDepartureForUser($user));
    }

    public function test_mixed_today_jobs_require_tank_when_any_full_load(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('tankcar', 1)->default('N');
            $table->date('doc_date')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 24;
        $user->setRelation('workRoutes', collect());

        \DB::table('tb_transaction')->insert([
            [
                'driver_id' => 24,
                'tankcar' => 'X',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'driver_id' => 24,
                'tankcar' => 'Y',
                'doc_date' => now()->toDateString(),
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertTrue($service->todayJobsRequireTankOnTruck($user));
        $this->assertTrue($service->requireTankOnTruckBeforeDepartureForUser($user));
    }

    public function test_api_payload_includes_features_and_maintenance(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_maintenance_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_menu_factory_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_config_version', 'value' => '2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 8;

        $payload = $service->apiPayload($user, false);
        $public = $service->publicApiPayload();

        $this->assertTrue($payload['flags']['maintenance_enabled']);
        $this->assertFalse($payload['features']['menu_factory']);
        $this->assertTrue($payload['features']['home_employee_profile']);
        $this->assertTrue($public['maintenance']['enabled']);
        $this->assertTrue($public['login']['emergency_manual_enabled']);
    }

    public function test_login_emergency_manual_can_be_disabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $defaults = (array) config('mobile.defaults', []);
        $service->saveFromFormTab(array_merge($defaults, [
            'mobile_login_emergency_enabled' => '0',
        ]), 'rules');

        $public = $service->publicApiPayload();

        $this->assertFalse($public['login']['emergency_manual_enabled']);
        $this->assertFalse($service->loginEmergencyManualEnabled());
    }

    public function test_factory_selector_flag_can_be_disabled(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $this->assertTrue($service->showCheckinPrepareFactorySelector());

        $defaults = (array) config('mobile.defaults', []);
        $service->saveFromFormTab(array_merge($defaults, [
            'mobile_checkin_prepare_factory_selector_enabled' => '0',
        ]), 'field');

        $this->assertFalse($service->showCheckinPrepareFactorySelector());
    }

    public function test_allow_cross_route_equipment_defaults_off(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $this->assertFalse($service->allowCrossRouteEquipment());

        $defaults = (array) config('mobile.defaults', []);
        $service->saveFromFormTab(array_merge($defaults, [
            'mobile_allow_cross_route_equipment' => '1',
        ]), 'field');

        $this->assertTrue($service->allowCrossRouteEquipment());
    }

    public function test_public_payload_is_cached_until_settings_save(): void
    {
        $service = app(MobileRemoteConfigService::class);

        $first = $service->publicApiPayload();
        $this->assertFalse($first['maintenance']['enabled']);
        $this->assertSame('1.0.0', $first['appver']);

        \DB::table('tb_app_settings')->updateOrInsert(
            ['key' => 'mobile_maintenance_enabled'],
            ['value' => '1', 'created_at' => now(), 'updated_at' => now()],
        );
        Cache::forget('app_setting:mobile_maintenance_enabled');

        $this->assertFalse($service->publicApiPayload()['maintenance']['enabled']);

        $defaults = (array) config('mobile.defaults', []);
        $service->saveFromFormTab(array_merge($defaults, [
            'mobile_maintenance_enabled' => '1',
        ]), 'maintenance');

        $this->assertTrue($service->publicApiPayload()['maintenance']['enabled']);
    }

    public function test_auth_payload_is_cached_per_user_until_settings_save(): void
    {
        $service = app(MobileRemoteConfigService::class);
        $user = new User;
        $user->id = 9;

        $first = $service->apiPayload($user, false);
        $this->assertFalse($first['flags']['maintenance_enabled']);

        \DB::table('tb_app_settings')->updateOrInsert(
            ['key' => 'mobile_maintenance_enabled'],
            ['value' => '1', 'created_at' => now(), 'updated_at' => now()],
        );
        Cache::forget('app_setting:mobile_maintenance_enabled');
        Cache::forget('mobile_maintenance_mode_v1');

        $this->assertFalse($service->apiPayload($user, false)['flags']['maintenance_enabled']);

        $defaults = (array) config('mobile.defaults', []);
        $service->saveFromFormTab(array_merge($defaults, [
            'mobile_maintenance_enabled' => '1',
        ]), 'maintenance');

        $this->assertTrue($service->apiPayload($user, false)['flags']['maintenance_enabled']);
    }

    public function test_auth_payload_departure_prerequisites_ignore_stale_cache(): void
    {
        $service = app(MobileRemoteConfigService::class);

        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_require_employee_before_departure', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_require_car_before_departure', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_require_equipment_before_departure', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_require_tank_on_truck_before_departure', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::dropIfExists('tb_checkin');
        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });
        SchemaCache::reset();

        $user = new User;
        $user->id = 42;

        $first = $service->apiPayload($user, false);
        $this->assertFalse($first['departure_prerequisites']['can_depart']);
        $this->assertSame('car', $first['departure_prerequisites']['missing'][0]['code'] ?? null);

        $now = now();
        \DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => 88,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => 42,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $second = $service->apiPayload($user, false);
        $this->assertTrue($second['departure_prerequisites']['can_depart']);
        $this->assertSame([], $second['departure_prerequisites']['missing']);
    }
}
