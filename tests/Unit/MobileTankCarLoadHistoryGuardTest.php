<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankCarLoadHistoryGuard;
use App\Services\Mobile\MobileTankNoScanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankCarLoadHistoryGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_tank_parent_zone');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_car');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_id');
            $table->string('qr');
            $table->integer('tn_id')->default(-1);
            $table->string('dt_group', 10);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->string('newscan', 5)->default('0');
            $table->string('onsite')->nullable();
            $table->unsignedBigInteger('fac_id')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('tb_car')->insert(['id' => 50, 'car_no' => '51-TEST', 'inactive' => 0]);
        DB::table('tb_hospital')->insert(['id' => 1, 'hospital_name' => 'รพ.ทดสอบ', 'inactive' => 0]);
    }

    public function test_cold_start_when_no_prior_day_car_scans(): void
    {
        $guard = app(MobileTankCarLoadHistoryGuard::class);
        $this->assertTrue($guard->isCarInColdStart(50));

        $tankId = $this->seedTank('HIST-COLD-1');
        $today = now();
        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'HIST-COLD-1',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $today,
            'updated_at' => $today,
        ]);

        $this->assertTrue($guard->isCarInColdStart(50, $today));
    }

    public function test_not_cold_start_after_prior_day_car_scan(): void
    {
        $tankId = $this->seedTank('HIST-OLD-1');
        $yesterday = now()->subDay();
        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 1,
            'qr_id' => $tankId,
            'qr' => 'HIST-OLD-1',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $yesterday,
            'updated_at' => $yesterday,
        ]);

        $this->assertFalse(app(MobileTankCarLoadHistoryGuard::class)->isCarInColdStart(50));
    }

    public function test_prev_day_eligibility_allow_and_deny(): void
    {
        $allowedId = $this->seedTank('HIST-OK');
        $deniedId = $this->seedTank('HIST-NO');
        $yesterday = now()->subDay();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 1,
            'qr_id' => $allowedId,
            'qr' => 'HIST-OK',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $yesterday,
            'updated_at' => $yesterday,
        ]);

        $guard = app(MobileTankCarLoadHistoryGuard::class);
        $this->assertNull($guard->assertEligibleFromPreviousWorkday($allowedId, 'HIST-OK', 50));
        $msg = $guard->assertEligibleFromPreviousWorkday($deniedId, 'HIST-NO', 50);
        $this->assertNotNull($msg);
        $this->assertStringContainsString('เมื่อวาน', $msg);
    }

    public function test_save_cold_start_allows_any_tank_when_flag_on(): void
    {
        $this->enablePrevDayFlag();
        $tankId = $this->seedTank('HIST-SAVE-COLD');

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'HIST-SAVE-COLD',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
        ], 1);

        $this->assertTrue($result['ok'] ?? false, (string) ($result['msg'] ?? ''));
        $this->assertSame(1, (int) DB::table('tb_tank_no_scan')
            ->where('qr_id', $tankId)
            ->where('dt_group', 'car')
            ->where('inactive', 0)
            ->count());
    }

    public function test_save_blocks_unknown_tank_after_prior_day(): void
    {
        $this->enablePrevDayFlag();
        $oldTank = $this->seedTank('HIST-SAVE-OLD');
        $newTank = $this->seedTank('HIST-SAVE-NEW');
        $yesterday = now()->subDay();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 1,
            'qr_id' => $oldTank,
            'qr' => 'HIST-SAVE-OLD',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $yesterday,
            'updated_at' => $yesterday,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'HIST-SAVE-NEW',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
        ], 1);

        $this->assertFalse($result['ok'] ?? true);
        $this->assertStringContainsString('เมื่อวาน', (string) ($result['msg'] ?? ''));
        unset($newTank);
    }

    public function test_save_allows_prev_day_tank_and_closes_overnight_hos(): void
    {
        $this->enablePrevDayFlag();
        $tankId = $this->seedTank('HIST-SAVE-HOS');
        $yesterday = now()->subDay();

        DB::table('tb_tank_no_scan')->insert([
            [
                'inactive' => 1,
                'qr_id' => $tankId,
                'qr' => 'HIST-SAVE-HOS',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 50,
                'tank_weight' => 10,
                'newscan' => '1',
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ],
            [
                'inactive' => 0,
                'qr_id' => $tankId,
                'qr' => 'HIST-SAVE-HOS',
                'tn_id' => 9001,
                'dt_group' => 'hos',
                'group_id' => 1,
                'tank_weight' => 10,
                'newscan' => '1',
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ],
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'HIST-SAVE-HOS',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
        ], 1);

        $this->assertTrue($result['ok'] ?? false, (string) ($result['msg'] ?? ''));
        $this->assertSame(0, (int) DB::table('tb_tank_no_scan')
            ->where('qr_id', $tankId)
            ->where('dt_group', 'hos')
            ->where('inactive', 0)
            ->count());
        $this->assertSame(1, (int) DB::table('tb_tank_no_scan')
            ->where('qr_id', $tankId)
            ->where('dt_group', 'car')
            ->where('inactive', 0)
            ->count());
    }

    public function test_flag_off_keeps_legacy_hos_block(): void
    {
        $tankId = $this->seedTank('HIST-FLAG-OFF');
        $yesterday = now()->subDay();

        DB::table('tb_tank_no_scan')->insert([
            [
                'inactive' => 1,
                'qr_id' => $tankId,
                'qr' => 'HIST-FLAG-OFF',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 50,
                'tank_weight' => 10,
                'newscan' => '1',
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ],
            [
                'inactive' => 0,
                'qr_id' => $tankId,
                'qr' => 'HIST-FLAG-OFF',
                'tn_id' => 9002,
                'dt_group' => 'hos',
                'group_id' => 1,
                'tank_weight' => 10,
                'newscan' => '1',
                'created_at' => $yesterday,
                'updated_at' => $yesterday,
            ],
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'HIST-FLAG-OFF',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 50,
        ], 1);

        $this->assertFalse($result['ok'] ?? true);
        $this->assertStringContainsString('สแกนลงแล้ว', (string) ($result['msg'] ?? ''));
    }

    private function enablePrevDayFlag(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_require_prev_day_tank_on_truck',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedTank(string $qr): int
    {
        return (int) DB::table('tb_tank_qrcde')->insertGetId([
            'qrcode' => $qr,
            'tank_code' => $qr,
            'tank_weight' => 10,
            'hospital_id' => null,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
