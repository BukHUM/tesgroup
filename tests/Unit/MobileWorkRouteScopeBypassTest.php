<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileWorkRouteScopeBypassTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_app_settings');
        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_bypass_work_route_skips_employee_personnel_scope(): void
    {
        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_work_route_scope', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 160;
        $user->setRelation('active_roles', new EloquentCollection);

        $this->assertTrue(app(MobileRemoteConfigService::class)->shouldBypassWorkRouteScopeForUser($user));
        $this->assertFalse(MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user));
    }

    public function test_without_bypass_employee_personnel_scope_applies(): void
    {
        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = new User;
        $user->id = 160;
        $user->setRelation('active_roles', new EloquentCollection);

        $this->assertFalse(app(MobileRemoteConfigService::class)->shouldBypassWorkRouteScopeForUser($user));
        $this->assertTrue(MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user));
    }
}
