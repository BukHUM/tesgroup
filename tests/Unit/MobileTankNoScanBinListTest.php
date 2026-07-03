<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankNoScanService;
use App\Services\Mobile\MobileTankQrResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankNoScanBinListTest extends TestCase
{
    public function test_save_returns_fac_bins_using_fac_id_not_car_id(): void
    {
        if (! Schema::hasTable('tb_tank_no_scan') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tank scan tables not available');
        }

        $tankId = $this->seedTank('BIN-LIST-FAC-001');
        $now = now();
        $facId = 501;
        $carId = 502;

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'BIN-LIST-FAC-001',
            'tn_id' => -1,
            'dt_group' => 'fac',
            'group_id' => $facId,
            'tank_weight' => 10,
            'newscan' => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'BIN-LIST-FAC-001',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => $carId,
            'fac_id' => $facId,
        ], 1);

        $this->assertTrue($result['ok'] ?? false);
        $this->assertNotEmpty($result['bin_fac']);
        $this->assertNotEmpty($result['bin_car']);
        $this->assertSame('BIN-LIST-FAC-001', $result['bin_fac'][0]['qr'] ?? null);
        $this->assertSame('BIN-LIST-FAC-001', $result['bin_car'][0]['qr'] ?? null);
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
            'tank_code' => $qrcode,
            'qrcode' => $qrcode,
            'tank_weight' => 12.5,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
