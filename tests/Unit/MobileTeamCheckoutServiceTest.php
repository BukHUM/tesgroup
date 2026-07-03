<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTeamCheckoutService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTeamCheckoutServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('tb_checkin');
        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });
    }

    public function test_complete_when_all_checked_in_have_checkout(): void
    {
        $now = now();
        DB::table('tb_checkin')->insert([
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 519,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'out',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now->copy()->addHour(),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 519,
                'checkin_type' => 'emp',
                'shift_direction' => 'out',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now->copy()->addHours(2),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $status = app(MobileTeamCheckoutService::class)->statusForDriver(100);

        $this->assertTrue($status['complete']);
        $this->assertSame(0, $status['pending_count']);
        $this->assertSame(2, $status['checked_in_count']);
    }

    public function test_pending_when_some_still_checked_in(): void
    {
        $now = now();
        DB::table('tb_checkin')->insert([
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 519,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'out',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now->copy()->addHour(),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $status = app(MobileTeamCheckoutService::class)->statusForDriver(100);

        $this->assertFalse($status['complete']);
        $this->assertSame(1, $status['pending_count']);
    }

    public function test_pending_employees_for_driver_lists_names(): void
    {
        $now = now();
        DB::table('tb_checkin')->insert([
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 519,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::dropIfExists('tb_user');
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
        });
        DB::table('tb_user')->insert([
            ['id' => 518, 'full_name' => 'นายเอ', 'uname' => 'EMP518'],
            ['id' => 519, 'full_name' => 'นายบี', 'uname' => 'EMP519'],
        ]);

        $rows = app(MobileTeamCheckoutService::class)->pendingEmployeesForDriver(100);

        $this->assertCount(2, $rows);
        $this->assertSame('นายเอ', $rows[0]['name']);
        $this->assertSame('519', $rows[1]['user_id']);
    }
}
