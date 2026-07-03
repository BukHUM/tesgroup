<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileCheckinEmployeeGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileCheckinEmployeeGuardTest extends TestCase
{
    private MobileCheckinEmployeeGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_transaction_worker');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_checkin');

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedSmallInteger('seq')->default(1);
            $table->unsignedSmallInteger('inactive')->default(0);
            $table->timestamps();
        });

        $this->guard = app(MobileCheckinEmployeeGuard::class);
    }

    public function test_rejects_other_employee_before_driver_self_checkin(): void
    {
        $message = $this->guard->validateScan(
            null,
            100,
            200,
            ['type' => 'emp', 'user_id' => 200, 'full_name' => 'คนอื่น', 'user_code' => 'TESM999'],
        );

        $this->assertNotNull($message);
        $this->assertStringContainsString('ไม่ใช่บัตรของคุณ', $message);
        $this->assertStringContainsString('ก่อน', $message);
    }

    public function test_rejects_employee_not_in_driver_team_after_driver_checked_in(): void
    {
        $now = now();
        DB::table('tb_checkin')->insert([
            'user_id' => 100,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'inactive' => 0,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $message = $this->guard->validateScan(
            null,
            100,
            200,
            ['type' => 'emp', 'user_id' => 200, 'full_name' => 'คนอื่น', 'user_code' => 'TESM999'],
        );

        $this->assertNotNull($message);
        $this->assertStringContainsString('ไม่ได้อยู่ในทีมงาน', $message);
    }

    public function test_allows_team_worker_assigned_in_today_transaction(): void
    {
        $today = now()->toDateString();
        $now = now();

        $txId = DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => $txId,
            'user_id' => 201,
            'role' => 'worker',
            'seq' => 1,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_checkin')->insert([
            'user_id' => 100,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'inactive' => 0,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertSame([201], $this->guard->allowedTeamWorkerIds(100, $today));

        $message = $this->guard->validateScan(
            null,
            100,
            201,
            ['type' => 'emp', 'user_id' => 201, 'full_name' => 'ทีมงาน', 'user_code' => 'TESM155'],
        );

        $this->assertNull($message);
    }

    public function test_allows_driver_to_scan_own_card(): void
    {
        $message = $this->guard->validateScan(
            null,
            100,
            100,
            ['type' => 'emp', 'user_id' => 100, 'full_name' => 'คนขับ', 'user_code' => 'TESM518'],
        );

        $this->assertNull($message);
    }
}
