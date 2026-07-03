<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserControllerAppVersionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('tb_appversion');
        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->string('version_id')->nullable();
            $table->string('version')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_get_app_version_returns_fallback_when_table_empty(): void
    {
        $controller = new UserController;

        $this->assertSame('1.0.0', $controller->getAppVersion());
    }

    public function test_get_app_version_reads_version_id_when_present(): void
    {
        \DB::table('tb_appversion')->insert([
            'version_id' => '1.21',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new UserController;

        $this->assertSame('1.21', $controller->getAppVersion());
    }
}
