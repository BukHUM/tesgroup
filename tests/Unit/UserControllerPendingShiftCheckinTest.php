<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Support\CheckinTimeColumns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserControllerPendingShiftCheckinTest extends TestCase
{
    public function test_pending_shift_lists_active_car_without_factory_filter(): void
    {
        if (! Schema::hasTable('tb_checkin') || ! Schema::hasColumn('tb_checkin', 'factory_id')) {
            $this->markTestSkipped('tb_checkin.factory_id not available');
        }

        $driverId = 91001;
        $carId = 91002;
        $now = now();

        if (Schema::hasTable('tb_car')) {
            DB::table('tb_car')->updateOrInsert(
                ['id' => $carId],
                [
                    'inactive' => 0,
                    'car_no' => '84-5893',
                    'qrcode' => 'CAR-QR-845893',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $carId,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'factory_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now));

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin/pending-shift', 'POST');
        $request->setUserResolver(fn () => (object) ['id' => $driverId]);

        $payload = $controller->listPendingShiftCheckins($request)->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertNotEmpty($payload['checkin']);
        $carRows = array_values(array_filter(
            $payload['checkin'],
            fn (array $row) => ($row['data_type'] ?? '') === 'car',
        ));
        $this->assertCount(1, $carRows);
        $this->assertSame((string) $carId, $carRows[0]['user_id']);
        $this->assertSame('84-5893', $carRows[0]['full_name']);
    }
}
