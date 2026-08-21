<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileCheckinGateService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileCheckinGateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \App\Support\SchemaCache::reset();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->nullable();
            $table->dateTime('checkin_datetime')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_last_active_hours_mode_locks_when_stale(): void
    {
        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'last_active_hours',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 10,
            'checkin_type' => 'emp',
            'checkin_datetime' => now()->subHours(20),
            'inactive' => 0,
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(10);

        $this->assertTrue($gate['needs_checkin']);
        $this->assertGreaterThanOrEqual(19, $gate['checkin_diff_hh']);
    }

    public function test_last_active_hours_mode_unlocks_when_recent(): void
    {
        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'last_active_hours',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 11,
            'checkin_type' => 'emp',
            'checkin_datetime' => now()->subHours(2),
            'inactive' => 0,
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(11);

        $this->assertFalse($gate['needs_checkin']);
    }

    public function test_first_checkin_today_mode_locks_after_midnight_even_within_stale_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 08:00:00', 'Asia/Bangkok'));

        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 12,
            'checkin_type' => 'emp',
            'checkin_datetime' => Carbon::parse('2026-07-03 23:00:00', 'Asia/Bangkok'),
            'inactive' => 0,
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(12);

        $this->assertTrue($gate['needs_checkin']);
        $this->assertSame('2026-07-03', $gate['last_emp_checkin_date']);

        Carbon::setTestNow();
    }

    public function test_first_checkin_today_mode_unlocks_after_today_emp_checkin(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 10:00:00', 'Asia/Bangkok'));

        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 13,
            'checkin_type' => 'emp',
            'checkin_datetime' => Carbon::parse('2026-07-04 07:30:00', 'Asia/Bangkok'),
            'inactive' => 0,
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(13);

        $this->assertFalse($gate['needs_checkin']);
        $this->assertSame('2026-07-04', $gate['last_emp_checkin_date']);

        Carbon::setTestNow();
    }

    public function test_locks_again_after_emp_checkout_even_same_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 16:00:00', 'Asia/Bangkok'));

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->string('shift_direction', 10)->nullable();
        });
        \App\Support\SchemaCache::reset();

        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            [
                'user_id' => 20,
                'checkin_type' => 'emp',
                'checkin_datetime' => Carbon::parse('2026-07-04 07:30:00', 'Asia/Bangkok'),
                'inactive' => 0,
                'shift_direction' => 'in',
            ],
            [
                'user_id' => 20,
                'checkin_type' => 'emp',
                'checkin_datetime' => Carbon::parse('2026-07-04 15:30:00', 'Asia/Bangkok'),
                'inactive' => 0,
                'shift_direction' => 'out',
            ],
        ]);

        // พนักงานขับรถ/เก็บขน — บังคับล็อกหลังเช็คเอาท์
        $gate = app(MobileCheckinGateService::class)->evaluateForUser(20, true);

        $this->assertTrue($gate['needs_checkin']);
        $this->assertFalse(app(MobileCheckinGateService::class)->hasOpenEmpShift(20));

        // ตำแหน่งอื่น — ไม่บังคับล็อกทุกเที่ยว (โหมด first_checkin_today ยังปลดล็อกถ้ารายการเช็คอินวันนี้มีอยู่)
        $adminGate = app(MobileCheckinGateService::class)->evaluateForUser(20, false);
        $this->assertFalse($adminGate['needs_checkin']);

        Carbon::setTestNow();
    }

    public function test_recheckin_after_checkout_same_day_opens_shift_again(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 17:00:00', 'Asia/Bangkok'));

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->string('shift_direction', 10)->nullable();
        });
        \App\Support\SchemaCache::reset();

        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            [
                'user_id' => 22,
                'checkin_type' => 'emp',
                'checkin_datetime' => Carbon::parse('2026-07-04 07:30:00', 'Asia/Bangkok'),
                'inactive' => 0,
                'shift_direction' => 'in',
            ],
            [
                'user_id' => 22,
                'checkin_type' => 'emp',
                'checkin_datetime' => Carbon::parse('2026-07-04 15:30:00', 'Asia/Bangkok'),
                'inactive' => 0,
                'shift_direction' => 'out',
            ],
            [
                'user_id' => 22,
                'checkin_type' => 'emp',
                'checkin_datetime' => Carbon::parse('2026-07-04 16:45:00', 'Asia/Bangkok'),
                'inactive' => 0,
                'shift_direction' => 'in',
            ],
        ]);

        $this->assertTrue(app(MobileCheckinGateService::class)->hasOpenEmpShift(22));
        $gate = app(MobileCheckinGateService::class)->evaluateForUser(22, true);
        $this->assertFalse($gate['needs_checkin']);

        Carbon::setTestNow();
    }

    public function test_open_emp_shift_keeps_menu_unlocked(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 10:00:00', 'Asia/Bangkok'));

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->string('shift_direction', 10)->nullable();
        });
        \App\Support\SchemaCache::reset();

        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'first_checkin_today',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 21,
            'checkin_type' => 'emp',
            'checkin_datetime' => Carbon::parse('2026-07-04 07:30:00', 'Asia/Bangkok'),
            'inactive' => 0,
            'shift_direction' => 'in',
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(21);

        $this->assertFalse($gate['needs_checkin']);
        $this->assertTrue(app(MobileCheckinGateService::class)->hasOpenEmpShift(21));

        Carbon::setTestNow();
    }

    public function test_car_checkin_does_not_count_for_gate(): void
    {
        $this->seedSettings([
            'mobile_checkin_gate_mode' => 'last_active_hours',
            'mobile_checkin_stale_hours' => '15',
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 14,
            'checkin_type' => 'car',
            'checkin_datetime' => now()->subHour(),
            'inactive' => 0,
        ]);

        $gate = app(MobileCheckinGateService::class)->evaluateForUser(14);

        $this->assertTrue($gate['needs_checkin']);
        $this->assertNull($gate['checkin_diff_hh']);
    }

    /**
     * @param  array<string, string>  $pairs
     */
    private function seedSettings(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
