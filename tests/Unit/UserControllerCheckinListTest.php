<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Support\CheckinTimeColumns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserControllerCheckinListTest extends TestCase
{
    public function test_today_list_is_scoped_by_factory_and_scanner(): void
    {
        if (! Schema::hasTable('tb_checkin')) {
            $this->markTestSkipped('tb_checkin not available');
        }

        $timeCol = CheckinTimeColumns::primary();
        $now = now();
        $driverId = 90001;
        $otherDriverId = 90002;
        $factoryA = 901;
        $factoryB = 902;
        $empId = 903;

        $base = CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $empId,
            'transaction_id' => null,
            'checkin_type' => 'emp',
            'latitude' => null,
            'longitude' => null,
            'location' => null,
            'note' => null,
            'update_by' => $driverId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now);

        if (Schema::hasColumn('tb_checkin', 'factory_id')) {
            DB::table('tb_checkin')->insert(array_merge($base, [
                'factory_id' => $factoryA,
                'update_by' => $driverId,
            ]));
            DB::table('tb_checkin')->insert(array_merge($base, [
                'factory_id' => $factoryB,
                'update_by' => $driverId,
            ]));
            DB::table('tb_checkin')->insert(array_merge($base, [
                'factory_id' => $factoryA,
                'update_by' => $otherDriverId,
            ]));
        } else {
            $this->markTestSkipped('tb_checkin.factory_id not available');
        }

        if (Schema::hasColumn('tb_checkin', 'shift_direction')) {
            DB::table('tb_checkin')->update(['shift_direction' => 'in']);
        }

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin/today-list', 'POST', [
            'factory_id' => $factoryA,
        ]);
        $request->setUserResolver(fn () => (object) ['id' => $driverId]);

        $response = $controller->listTodayCheckins($request);
        $payload = $response->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertCount(1, $payload['checkin']);
        $this->assertSame((string) $empId, $payload['checkin'][0]['user_id']);
    }

    public function test_today_list_excludes_entities_already_checked_out_today(): void
    {
        if (! Schema::hasTable('tb_checkin') || ! Schema::hasColumn('tb_checkin', 'shift_direction')) {
            $this->markTestSkipped('tb_checkin.shift_direction not available');
        }

        $now = now();
        $driverId = 90011;
        $factoryId = 911;
        $empId = 912;

        $base = CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $empId,
            'transaction_id' => null,
            'checkin_type' => 'emp',
            'shift_direction' => 'in',
            'latitude' => null,
            'longitude' => null,
            'location' => null,
            'note' => null,
            'factory_id' => $factoryId,
            'update_by' => $driverId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now);

        DB::table('tb_checkin')->insert($base);
        DB::table('tb_checkin')->insert(array_merge($base, [
            'shift_direction' => 'out',
        ]));

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin/today-list', 'POST', [
            'factory_id' => $factoryId,
        ]);
        $request->setUserResolver(fn () => (object) ['id' => $driverId]);

        $response = $controller->listTodayCheckins($request);
        $payload = $response->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertCount(0, $payload['checkin']);
    }

    public function test_checkin_mode_rejects_wrong_qr_type(): void
    {
        if (! Schema::hasTable('tb_user') || ! Schema::hasTable('tb_car')) {
            $this->markTestSkipped('checkin tables not available');
        }

        $user = DB::table('tb_user')->where('inactive', 0)->whereNotNull('qrcode')->first();
        if ($user === null) {
            $this->markTestSkipped('no active user with qrcode');
        }

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => (string) $user->qrcode,
            'factory_id' => 1,
            'latitude' => '17.0',
            'longitude' => '102.0',
            'checkin_mode' => 'car',
        ]);
        $request->setUserResolver(fn () => (object) ['id' => (int) $user->id]);

        $response = $controller->checkInQrCode($request);
        $payload = $response->getData(true);

        $this->assertSame('false', $payload['fnsuccess']);
        $this->assertStringContainsString('พนักงาน', (string) ($payload['message'] ?? ''));
    }

    public function test_emp_scan_rejects_other_employee_card_before_driver_checkin(): void
    {
        if (! Schema::hasTable('tb_user') || ! Schema::hasTable('tb_checkin')) {
            $this->markTestSkipped('checkin tables not available');
        }

        $driver = DB::table('tb_user')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->orderBy('id')
            ->first();
        $other = DB::table('tb_user')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->where('id', '!=', $driver->id)
            ->orderBy('id')
            ->first();

        if ($driver === null || $other === null) {
            $this->markTestSkipped('need two users with qrcode');
        }

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => (string) $other->qrcode,
            'factory_id' => 1,
            'latitude' => '17.0',
            'longitude' => '102.0',
            'checkin_mode' => 'emp',
        ]);
        $request->setUserResolver(fn () => (object) ['id' => (int) $driver->id]);

        $response = $controller->checkInQrCode($request);
        $payload = $response->getData(true);

        $this->assertSame('false', $payload['fnsuccess']);
        $this->assertStringContainsString('ไม่ใช่บัตรของคุณ', (string) ($payload['message'] ?? ''));
        $this->assertStringContainsString('ก่อน', (string) ($payload['message'] ?? ''));
    }

    public function test_auto_scan_rejects_other_employee_card_before_driver_checkin(): void
    {
        if (! Schema::hasTable('tb_user') || ! Schema::hasTable('tb_checkin')) {
            $this->markTestSkipped('checkin tables not available');
        }

        $driver = DB::table('tb_user')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->orderBy('id')
            ->first();
        $other = DB::table('tb_user')
            ->where('inactive', 0)
            ->whereNotNull('qrcode')
            ->where('id', '!=', $driver?->id)
            ->orderBy('id')
            ->first();

        if ($driver === null || $other === null) {
            $this->markTestSkipped('need two users with qrcode');
        }

        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => (string) $other->qrcode,
            'factory_id' => 1,
            'latitude' => '17.0',
            'longitude' => '102.0',
            // สแกนรวดไม่ส่ง checkin_mode — API ยังต้องบังคับตรวจทีมพนักงาน
        ]);
        $request->setUserResolver(fn () => (object) ['id' => (int) $driver->id]);

        $payload = app(UserController::class)
            ->checkInQrCode($request)
            ->getData(true);

        $this->assertSame('false', $payload['fnsuccess']);
        $this->assertStringContainsString('ไม่ใช่บัตรของคุณ', (string) ($payload['message'] ?? ''));
    }
}
