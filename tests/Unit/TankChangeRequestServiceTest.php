<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\TankChangeRequest;
use App\Models\TankQrcode;
use App\Models\User;
use App\Services\TankChangeRequestService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TankChangeRequestServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();

        foreach ([
            'tb_audit_logs',
            'tb_tank_parent_zone',
            'tb_request_change',
            'tb_tank_qrcde',
            'tb_parent_zone',
            'tb_hospital',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->string('tank_name')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('location_note')->nullable();
            $table->decimal('tank_weight', 10, 2)->nullable();
            $table->decimal('capacity', 10, 2)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tank_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_request_change', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('data_id', 50)->nullable();
            $table->string('data_type', 20)->nullable();
            $table->string('data_name', 255)->nullable();
            $table->string('qrcode', 50)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->unsignedBigInteger('from_hospital_id')->nullable();
            $table->json('from_snapshot')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();
        });
    }

    public function test_lookup_submit_approve_moves_hospital(): void
    {
        $requester = User::query()->create(['full_name' => 'พนักงาน A', 'uname' => 'a1', 'inactive' => 0]);
        $reviewer = User::query()->create(['full_name' => 'แอดมิน', 'uname' => 'admin', 'inactive' => 0]);
        $fromHos = Hospital::query()->create(['hospital_name' => 'รพ.เดิม', 'inactive' => 0]);
        $toHos = Hospital::query()->create(['hospital_name' => 'รพ.ใหม่', 'inactive' => 0]);

        $tank = TankQrcode::query()->create([
            'qrcode' => '01-TEST001',
            'tank_code' => '01-TEST001',
            'tank_name' => 'ถังทดสอบ',
            'hospital_id' => $fromHos->id,
            'inactive' => 0,
        ]);

        $service = app(TankChangeRequestService::class);

        $lookup = $service->lookupTank('01-TEST001');
        $this->assertTrue($lookup['ok']);
        $this->assertSame('รพ.เดิม', $lookup['tank']['hospital_name']);

        $submit = $service->submit([
            'qrcode' => '01-TEST001',
            'data_type' => 'hos',
            'data_id' => (string) $toHos->id,
            'data_name' => 'รพ.ใหม่',
            'note' => 'เจอวางผิดที่',
        ], (int) $requester->id);

        $this->assertTrue($submit['ok']);
        $requestId = (int) $submit['id'];

        $approve = $service->approve($requestId, (int) $reviewer->id);
        $this->assertTrue($approve['ok']);

        $tank->refresh();
        $this->assertSame((int) $toHos->id, (int) $tank->hospital_id);

        $row = TankChangeRequest::query()->findOrFail($requestId);
        $this->assertSame(TankChangeRequest::STATUS_APPROVED, $row->status);
        $this->assertSame((int) $reviewer->id, (int) $row->reviewed_by);
    }

    public function test_reject_keeps_tank_unchanged(): void
    {
        $requester = User::query()->create(['full_name' => 'พนักงาน B', 'uname' => 'b1', 'inactive' => 0]);
        $reviewer = User::query()->create(['full_name' => 'แอดมิน2', 'uname' => 'admin2', 'inactive' => 0]);
        $fromHos = Hospital::query()->create(['hospital_name' => 'รพ.คงที่', 'inactive' => 0]);
        $toHos = Hospital::query()->create(['hospital_name' => 'รพ.เป้า', 'inactive' => 0]);

        TankQrcode::query()->create([
            'qrcode' => '01-TEST002',
            'tank_code' => '01-TEST002',
            'hospital_id' => $fromHos->id,
            'inactive' => 0,
        ]);

        $service = app(TankChangeRequestService::class);
        $submit = $service->submit([
            'qrcode' => '01-TEST002',
            'data_type' => 'hos',
            'data_id' => (string) $toHos->id,
            'data_name' => 'รพ.เป้า',
        ], (int) $requester->id);

        $reject = $service->reject((int) $submit['id'], (int) $reviewer->id, 'ข้อมูลไม่ชัด');
        $this->assertTrue($reject['ok']);

        $tank = TankQrcode::query()->where('qrcode', '01-TEST002')->firstOrFail();
        $this->assertSame((int) $fromHos->id, (int) $tank->hospital_id);

        $row = TankChangeRequest::query()->findOrFail((int) $submit['id']);
        $this->assertSame(TankChangeRequest::STATUS_REJECTED, $row->status);
        $this->assertSame('ข้อมูลไม่ชัด', $row->reject_reason);
    }

    public function test_approve_car_clears_hospital_and_sets_location_note(): void
    {
        $requester = User::query()->create(['full_name' => 'พนักงาน C', 'uname' => 'c1', 'inactive' => 0]);
        $reviewer = User::query()->create(['full_name' => 'แอดมิน3', 'uname' => 'admin3', 'inactive' => 0]);
        $fromHos = Hospital::query()->create(['hospital_name' => 'รพ.ออก', 'inactive' => 0]);

        TankQrcode::query()->create([
            'qrcode' => '01-TEST003',
            'tank_code' => '01-TEST003',
            'hospital_id' => $fromHos->id,
            'inactive' => 0,
        ]);

        $service = app(TankChangeRequestService::class);
        $submit = $service->submit([
            'qrcode' => '01-TEST003',
            'data_type' => 'car',
            'data_id' => '99',
            'data_name' => '1ขธ 1343',
        ], (int) $requester->id);

        $approve = $service->approve((int) $submit['id'], (int) $reviewer->id);
        $this->assertTrue($approve['ok']);

        $tank = TankQrcode::query()->where('qrcode', '01-TEST003')->firstOrFail();
        $this->assertNull($tank->hospital_id);
        $this->assertStringContainsString('1ขธ 1343', (string) $tank->location_note);
    }

    public function test_demo_lookup_falls_back_to_active_tank_when_qr_missing(): void
    {
        $user = User::query()->create(['full_name' => 'Demo', 'uname' => 'demo', 'inactive' => 0]);
        $hos = Hospital::query()->create(['hospital_name' => 'รพ.เดโม', 'inactive' => 0]);
        TankQrcode::query()->create([
            'qrcode' => 'REAL-TANK-99',
            'tank_code' => 'REAL-TANK-99',
            'hospital_id' => $hos->id,
            'inactive' => 0,
        ]);

        Schema::dropIfExists('tb_app_settings');
        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        \Illuminate\Support\Facades\DB::table('tb_app_settings')->insert([
            'key' => 'mobile_demo_mode_enabled',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        SchemaCache::reset();

        $service = app(TankChangeRequestService::class);
        $lookup = $service->lookupTank('01-0000003', $user);

        $this->assertTrue($lookup['ok']);
        $this->assertTrue($lookup['demo_fallback'] ?? false);
        // Known demo QR is created/ensured when missing.
        $this->assertSame('01-0000003', $lookup['tank']['qrcode']);
        $this->assertSame('ถังทดสอบ Demo', $lookup['tank']['tank_name']);
    }
}
