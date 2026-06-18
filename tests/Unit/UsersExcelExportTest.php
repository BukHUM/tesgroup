<?php

namespace Tests\Unit;

use App\Exports\UsersExcelExport;
use App\Models\ParentZone;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class UsersExcelExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        ParentZone::query()->insert([
            'id' => 11,
            'parent_id' => 10,
            'parent_zone_code' => 'สาย 01',
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->create([
            'uname' => 'TESM563',
            'user_code' => 'TESM563',
            'full_name' => 'Test Driver',
            'inactive' => 0,
        ]);

        $user->workRoutes()->attach(11);
    }

    public function test_format_work_routes_includes_route_codes(): void
    {
        $user = User::query()->with('workRoutes')->first();
        $export = new UsersExcelExport;
        $method = new ReflectionMethod(UsersExcelExport::class, 'formatWorkRoutes');
        $method->setAccessible(true);

        $this->assertSame('สาย 01', $method->invoke($export, $user));
    }
}
