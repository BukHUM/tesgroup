<?php

namespace Tests\Unit;

use App\Services\Mobile\MobilePrepareScanRemoveService;
use App\Support\CheckinTimeColumns;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobilePrepareScanRemoveServiceTest extends TestCase
{
    public function test_remove_checkin_marks_inactive(): void
    {
        if (! Schema::hasTable('tb_checkin')) {
            $this->markTestSkipped('tb_checkin not available');
        }

        $driverId = 91001;
        $empId = 91002;
        $now = now();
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

        if (Schema::hasColumn('tb_checkin', 'shift_direction')) {
            $base['shift_direction'] = 'in';
        }

        $id = DB::table('tb_checkin')->insertGetId($base);

        $service = app(MobilePrepareScanRemoveService::class);
        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => $empId,
        ]);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame(1, (int) DB::table('tb_checkin')->where('id', $id)->value('inactive'));
    }

    public function test_remove_blocked_when_collection_started(): void
    {
        if (! Schema::hasTable('tb_transaction') || ! Schema::hasColumn('tb_transaction', 'departure_started_at')) {
            $this->markTestSkipped('tb_transaction.departure_started_at not available');
        }

        $driverId = 91011;
        $now = now();

        // Minimal transaction row — skip if required columns missing.
        if (! Schema::hasColumn('tb_transaction', 'driver_id')) {
            $this->markTestSkipped('tb_transaction.driver_id not available');
        }

        $insert = [
            'inactive' => 0,
            'driver_id' => $driverId,
            'departure_started_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('tb_transaction', 'doc_date')) {
            $insert['doc_date'] = $now->toDateString();
        }

        try {
            DB::table('tb_transaction')->insert($insert);
        } catch (\Throwable $e) {
            $this->markTestSkipped('Cannot insert test transaction: '.$e->getMessage());
        }

        $service = app(MobilePrepareScanRemoveService::class);
        $this->assertTrue($service->driverHasStartedCollection($driverId));

        $result = $service->remove($driverId, 'checkin', [
            'data_type' => 'emp',
            'user_id' => 1,
        ]);
        $this->assertFalse($result['ok']);
        $this->assertTrue($result['collection_locked'] ?? false);
    }
}
