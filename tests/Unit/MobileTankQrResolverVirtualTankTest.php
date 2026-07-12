<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankQrResolver;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankQrResolverVirtualTankTest extends TestCase
{
    public function test_ensure_active_virtual_bag_tank_creates_row_when_missing(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('tb_tank_qrcde not available');
        }

        $qr = TransactionCollectionMode::BAG_VIRTUAL_QRCODE;
        DB::table('tb_tank_qrcde')->where('qrcode', $qr)->orWhere('tank_code', $qr)->delete();

        $tank = app(MobileTankQrResolver::class)->ensureActiveVirtualBagTank();

        $this->assertNotNull($tank);
        $this->assertSame($qr, (string) ($tank->qrcode ?? ''));
        $this->assertGreaterThan(0, (int) ($tank->id ?? 0));
    }
}
