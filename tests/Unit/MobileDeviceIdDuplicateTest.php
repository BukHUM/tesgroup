<?php

namespace Tests\Unit;

use App\Support\MobileDeviceId;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDeviceIdDuplicateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_user');
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('user_code')->nullable();
            $table->string('mobile_device_id', 32)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_duplicate_message_names_existing_user(): void
    {
        DB::table('tb_user')->insert([
            'id' => 7,
            'full_name' => 'สมชาย ใจดี',
            'uname' => 'somchai',
            'user_code' => '20339',
            'mobile_device_id' => 'BE4B.251210.005',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $message = MobileDeviceId::duplicateAssignmentMessage('be4b.251210.005', 99);

        $this->assertNotNull($message);
        $this->assertStringContainsString('BE4B.251210.005', $message);
        $this->assertStringContainsString('สมชาย ใจดี', $message);
        $this->assertStringContainsString('20339', $message);
    }

    public function test_allows_same_user_to_keep_device(): void
    {
        DB::table('tb_user')->insert([
            'id' => 7,
            'full_name' => 'สมชาย ใจดี',
            'uname' => 'somchai',
            'user_code' => '20339',
            'mobile_device_id' => 'BE4B.251210.005',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNull(MobileDeviceId::duplicateAssignmentMessage('BE4B.251210.005', 7));
    }
}
