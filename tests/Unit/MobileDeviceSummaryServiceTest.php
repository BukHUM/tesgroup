<?php

namespace Tests\Unit;

use App\Models\MyUser;
use App\Models\User;
use App\Services\MobileDeviceSummaryService;
use App\Support\OnlineUserStats;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDeviceSummaryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_user_mobile_device_last');
        Schema::dropIfExists('tb_mobile_device_registration_requests');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->string('user_code')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile_device_id', 32)->nullable();
            $table->string('mobile_device_note', 255)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tokenable_type');
            $table->unsignedBigInteger('tokenable_id');
            $table->string('name');
            $table->string('token', 64)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('login_method', 16)->nullable();
            $table->string('device_platform', 16)->nullable();
            $table->string('os_version', 32)->nullable();
            $table->unsignedSmallInteger('os_sdk')->nullable();
            $table->string('device_model', 96)->nullable();
            $table->string('device_brand', 48)->nullable();
            $table->string('app_version', 64)->nullable();
            $table->string('device_id', 32)->nullable();
            $table->timestamps();
        });
        Schema::create('tb_user_mobile_device_last', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('device_id', 32)->nullable();
            $table->string('brand', 48)->nullable();
            $table->string('model', 96)->nullable();
            $table->string('platform', 16)->nullable();
            $table->string('os_version', 32)->nullable();
            $table->unsignedSmallInteger('os_sdk')->nullable();
            $table->string('app_version', 64)->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_mobile_device_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('device_id', 32);
            $table->string('status', 16)->default('pending');
            $table->timestamps();
        });

        SchemaCache::reset();
    }

    public function test_lists_registered_imei_with_token_meta(): void
    {
        DB::table('tb_user')->insert([
            'id' => 11,
            'uname' => 'somchai',
            'full_name' => 'สมชาย ใจดี',
            'user_code' => '20339',
            'mobile_device_id' => 'BE4B.251210.005',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => MyUser::class,
            'tokenable_id' => 11,
            'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
            'token' => 'abc',
            'device_platform' => 'android',
            'os_version' => '16',
            'os_sdk' => 36,
            'device_model' => 'CPH2725',
            'device_brand' => 'OPPO',
            'app_version' => '1.0.1',
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = app(MobileDeviceSummaryService::class)->summarize();
        $row = $summary['rows']->first();

        $this->assertNotNull($row);
        $this->assertSame('สมชาย ใจดี', $row['employee_name']);
        $this->assertSame('BE4B.251210.005', $row['imei']);
        $this->assertSame('OPPO', $row['brand']);
        $this->assertSame('CPH2725', $row['model']);
        $this->assertSame('Android 16 (API 36)', $row['os_label']);
        $this->assertSame('1.0.1 (2)', $row['app_version']);
        $this->assertTrue($row['is_online']);
        $this->assertSame(1, $summary['stats']['total']);
        $this->assertSame(1, $summary['stats']['online']);
    }

    public function test_infers_brand_when_token_brand_missing(): void
    {
        DB::table('tb_user')->insert([
            'id' => 12,
            'uname' => 'pixel',
            'full_name' => 'พนักงานทดสอบ',
            'user_code' => '10001',
            'mobile_device_id' => 'A1B2C3D4E5F67890',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => 12,
            'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
            'token' => 'def',
            'device_platform' => 'android',
            'os_version' => '8.1.0',
            'device_model' => 'Pixel 2',
            'last_used_at' => now()->subHours(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = app(MobileDeviceSummaryService::class)->summarize()['rows']->first();

        $this->assertSame('Google', $row['brand']);
        $this->assertFalse($row['is_online']);
    }

    public function test_includes_logged_in_user_without_imei(): void
    {
        DB::table('tb_user')->insert([
            'id' => 13,
            'uname' => 'noimei',
            'full_name' => 'ยังไม่ผูกเครื่อง',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => MyUser::class,
            'tokenable_id' => 13,
            'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
            'token' => 'ghi',
            'device_model' => 'SM-A546E',
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = app(MobileDeviceSummaryService::class)->summarize(null, 'no_imei');
        $row = $summary['rows']->first();

        $this->assertNotNull($row);
        $this->assertNull($row['imei']);
        $this->assertSame('Samsung', $row['brand']);
    }

    public function test_fills_imei_from_last_seen_and_brand_from_older_token(): void
    {
        DB::table('tb_user')->insert([
            'id' => 14,
            'uname' => 'merge',
            'full_name' => 'รวมข้อมูลเก่า',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('personal_access_tokens')->insert([
            [
                'tokenable_type' => MyUser::class,
                'tokenable_id' => 14,
                'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
                'token' => 'new',
                'os_version' => '16',
                'device_model' => null,
                'last_used_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tokenable_type' => MyUser::class,
                'tokenable_id' => 14,
                'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
                'token' => 'old',
                'os_version' => null,
                'device_model' => '23127PN0CG',
                'last_used_at' => now()->subDay(),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
        ]);
        DB::table('tb_user_mobile_device_last')->insert([
            'user_id' => 14,
            'device_id' => 'A1B2C3D4E5F67890',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = app(MobileDeviceSummaryService::class)->summarize()['rows']->first();

        $this->assertSame('A1B2C3D4E5F67890', $row['imei']);
        $this->assertFalse($row['imei_bound']);
        $this->assertSame('23127PN0CG', $row['model']);
        $this->assertSame('Xiaomi', $row['brand']);
        $this->assertSame('Android 16', $row['os_label']);
    }

    public function test_fills_imei_from_registration_request(): void
    {
        DB::table('tb_user')->insert([
            'id' => 15,
            'uname' => 'reg',
            'full_name' => 'มีคำขอลงทะเบียน',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_mobile_device_registration_requests')->insert([
            'user_id' => 15,
            'device_id' => 'BE4B.251210.005',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => MyUser::class,
            'tokenable_id' => 15,
            'name' => OnlineUserStats::MOBILE_TOKEN_NAME,
            'token' => 'tok',
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = app(MobileDeviceSummaryService::class)->summarize()['rows']->first();

        $this->assertSame('BE4B.251210.005', $row['imei']);
        $this->assertFalse($row['imei_bound']);
    }

    public function test_password_login_last_seen_without_bound_imei_shows_model(): void
    {
        DB::table('tb_user')->insert([
            'id' => 16,
            'uname' => 'passwordonly',
            'full_name' => 'เข้าด้วยรหัสผ่าน',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_user_mobile_device_last')->insert([
            'user_id' => 16,
            'device_id' => 'A1B2C3D4E5F67890',
            'brand' => 'vivo',
            'model' => 'V2302A',
            'platform' => 'android',
            'os_version' => '14',
            'os_sdk' => 34,
            'seen_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = app(MobileDeviceSummaryService::class)->summarize(null, 'unbound');
        $row = $summary['rows']->first();

        $this->assertNotNull($row);
        $this->assertFalse($row['imei_bound']);
        $this->assertSame('A1B2C3D4E5F67890', $row['imei']);
        $this->assertSame('vivo', $row['brand']);
        $this->assertSame('V2302A', $row['model']);
        $this->assertSame(1, $summary['stats']['unbound']);
        $this->assertSame(0, $summary['stats']['bound']);
        $this->assertSame('vivo', $summary['model_usage']->first()['brand']);
        $this->assertSame('V2302A', $summary['model_usage']->first()['model']);
        $this->assertSame(1, $summary['model_usage']->first()['count']);
    }
}
