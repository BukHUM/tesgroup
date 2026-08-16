<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileMutationGuardHospitalCheckInTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_appversion');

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

        \DB::table('tb_appversion')->insert(['version_id' => '1.0.0']);
    }

    private function makeUser(array $attrs = []): User
    {
        $user = new User;
        $user->id = 7;
        $user->uname = 'driver1';
        $user->mobile_training_mode = false;
        $user->mobile_allow_outside_factory_checkin = true;
        foreach ($attrs as $k => $v) {
            $user->{$k} = $v;
        }
        $user->setRelation('roles', new \Illuminate\Database\Eloquent\Collection);

        return $user;
    }

    private function makeTransaction(): Transaction
    {
        $hospital = new Hospital;
        $hospital->id = 1;
        $hospital->hospital_name = 'ทดสอบ';
        $hospital->latitude = '13.7563';
        $hospital->longitude = '100.5018';

        $tx = new Transaction;
        $tx->id = 100;
        $tx->hospital_id = 1;
        $tx->setRelation('hospital', $hospital);

        return $tx;
    }

    public function test_hospital_checkin_blocked_outside_0_2_km_radius(): void
    {
        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_allow_outside_factory_checkin', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_hospital_checkin_radius_km', 'value' => '0.2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $user = $this->makeUser();
        $tx = $this->makeTransaction();
        $guard = app(MobileMutationGuard::class);

        // ~1.1 km east of hospital — outside 0.2 km
        $violation = $guard->validateHospitalCheckIn($user, $tx, 13.7563, 100.5120);
        $this->assertNotNull($violation);
        $this->assertSame('false', $violation['fnsuccess']);
        $this->assertStringContainsString('0.2', $violation['message']);
        $this->assertStringContainsString('โรงพยาบาล', $violation['message']);

        // Same coordinates as hospital — within radius
        $ok = $guard->validateHospitalCheckIn($user, $tx, 13.7563, 100.5018);
        $this->assertNull($ok);
    }

    public function test_hospital_checkin_allowed_anywhere_when_outside_hospital_setting_on(): void
    {
        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_allow_outside_hospital_checkin', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_hospital_checkin_radius_km', 'value' => '0.2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertTrue(app(MobileRemoteConfigService::class)->allowOutsideHospitalCheckin());

        $user = $this->makeUser(['mobile_allow_outside_factory_checkin' => null]);
        $tx = $this->makeTransaction();
        $guard = app(MobileMutationGuard::class);

        $ok = $guard->validateHospitalCheckIn($user, $tx, 13.0, 100.0);
        $this->assertNull($ok);
    }

    public function test_hospital_checkin_bypassed_only_in_demo_proximity_mode(): void
    {
        \DB::table('tb_app_settings')->insert([
            ['key' => 'mobile_demo_mode_enabled', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_demo_bypass_proximity', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'mobile_hospital_checkin_radius_km', 'value' => '0.2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertTrue(app(MobileRemoteConfigService::class)->isDemoModeEnabled());

        $user = $this->makeUser(['mobile_allow_outside_factory_checkin' => null]);
        $tx = $this->makeTransaction();
        $guard = app(MobileMutationGuard::class);

        $ok = $guard->validateHospitalCheckIn($user, $tx, 13.0, 100.0);
        $this->assertNull($ok);
    }
}
