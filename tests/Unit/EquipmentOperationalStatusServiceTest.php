<?php

namespace Tests\Unit;

use App\Services\Mobile\EquipmentOperationalStatusService;
use App\Services\Mobile\MobileTankQrResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EquipmentOperationalStatusServiceTest extends TestCase
{
    public function test_tank_status_available_when_no_active_scan(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank table not available');
        }

        $tankId = $this->seedTank('OPS-STATUS-001');
        $status = app(EquipmentOperationalStatusService::class)->forTank($tankId, 'OPS-STATUS-001');

        $this->assertSame(EquipmentOperationalStatusService::STATUS_AVAILABLE, $status['status']);
        $this->assertSame('พร้อมใช้งาน', $status['status_label']);
    }

    public function test_tank_status_on_truck_when_car_scan_active(): void
    {
        if (! Schema::hasTable('tb_tank_no_scan') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank scan tables not available');
        }

        $tankId = $this->seedTank('OPS-STATUS-002');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'OPS-STATUS-002',
            'tn_id' => 9001,
            'dt_group' => 'car',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $status = app(EquipmentOperationalStatusService::class)->forTank($tankId, 'OPS-STATUS-002');

        $this->assertSame(EquipmentOperationalStatusService::STATUS_ON_TRUCK, $status['status']);
        $this->assertSame('อยู่บนรถ', $status['status_label']);
    }

    private function seedTank(string $qrcode): int
    {
        $existing = app(MobileTankQrResolver::class)->findActiveByQrcode($qrcode);
        if ($existing !== null) {
            return (int) $existing->id;
        }

        $now = now();

        return (int) DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => $qrcode,
            'tank_code' => $qrcode,
            'tank_weight' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
