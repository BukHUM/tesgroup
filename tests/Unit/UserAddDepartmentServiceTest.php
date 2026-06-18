<?php

namespace Tests\Unit;

use App\Services\UserAddDepartmentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserAddDepartmentServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_department', function (Blueprint $table) {
            $table->string('dep_id', 5)->primary();
            $table->string('dep_name')->nullable();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('full_name')->nullable();
            $table->string('user_level', 5)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 5);
            $table->timestamps();
        });

        DB::table('tb_department')->insert([
            ['dep_id' => '101', 'dep_name' => 'พนักงานเก็บขน'],
            ['dep_id' => '501', 'dep_name' => 'พนักงานขับรถ'],
        ]);

        DB::table('tb_user')->insert([
            [
                'id' => 1,
                'uname' => 'TESD457',
                'user_code' => 'TESD457',
                'full_name' => 'นายอนันต์ มนตรีโพธิ์',
                'user_level' => '101',
                'inactive' => 0,
            ],
            [
                'id' => 2,
                'uname' => 'TESD460',
                'user_code' => 'TESD460',
                'full_name' => 'นายสุระ มูลประดี',
                'user_level' => '501',
                'inactive' => 0,
            ],
        ]);

        DB::table('tb_user_department')->insert([
            'user_id' => 1,
            'dep_id' => '101',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_adds_driver_department_without_removing_existing(): void
    {
        $service = new UserAddDepartmentService;
        $plan = $service->buildPlan('501', 'TESD');

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(1, $plan['planned'][0]['user_id']);
        $this->assertSame(['101', '501'], $plan['planned'][0]['to_departments']);
        $this->assertSame(1, $plan['skipped_already_has']);

        $applied = $service->applyPlan($plan['planned']);
        $this->assertSame(1, $applied);
        $this->assertSame(
            ['101', '501'],
            DB::table('tb_user_department')->where('user_id', 1)->orderBy('dep_id')->pluck('dep_id')->all(),
        );
    }
}
