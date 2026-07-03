<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankDownScanGuard;
use App\Services\Mobile\MobileTankNoScanService;
use App\Services\Mobile\MobileTankQrResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankDownScanGuardTest extends TestCase
{
    public function test_down_scan_guard_blocks_duplicate_hos_scan(): void
    {
        if (! Schema::hasTable('tb_tank_no_scan') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank scan tables not available in test database');
        }

        $tankId = $this->seedTank('GUARD-TEST-001');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-001',
            'tn_id' => 1001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 12.5,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $msg = app(MobileTankDownScanGuard::class)->assertQrAvailableForDownScan(
            $tankId,
            'GUARD-TEST-001',
            2002,
        );

        $this->assertNotNull($msg);
        $this->assertStringContainsString('สแกนลงแล้ว', $msg);
        $this->assertStringContainsString('ไม่สามารถสแกนซ้ำได้', $msg);
    }

    public function test_tank_no_scan_save_rejects_duplicate_down_scan(): void
    {
        if (! Schema::hasTable('tb_tank_no_scan') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank scan tables not available in test database');
        }

        $tankId = $this->seedTank('GUARD-TEST-002');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-002',
            'tn_id' => 3001,
            'dt_group' => 'hos',
            'group_id' => 2,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-002',
            'tn_id' => 3002,
            'dt_group' => 'hos',
            'group_id' => 3,
        ], 1);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('สแกนลงแล้ว', (string) ($result['msg'] ?? ''));
    }

    public function test_down_scan_guard_allows_car_scan_when_already_down_elsewhere(): void
    {
        if (! Schema::hasTable('tb_tank_no_scan') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank scan tables not available in test database');
        }

        $tankId = $this->seedTank('GUARD-TEST-003');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-003',
            'tn_id' => 4001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-003',
            'tn_id' => 4002,
            'dt_group' => 'car',
            'group_id' => 99,
        ], 1);

        $this->assertTrue($result['ok'] ?? false);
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
