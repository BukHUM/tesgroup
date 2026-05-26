<?php

namespace Tests\Unit;

use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Services\TankOptionSyncService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TankOptionSyncServiceTest extends TestCase
{
    #[Test]
    public function resolve_material_from_legacy_column(): void
    {
        $tank = new TankQrcode();
        $tank->setRelation('materialOption', new TankOption([
            'option_type' => TankOption::TYPE_MATERIAL,
            'name' => 'พลาสติก',
        ]));

        $this->assertSame('พลาสติก', app(TankOptionSyncService::class)->resolveMaterial($tank));
    }

    #[Test]
    public function resolve_color_prefers_loaded_relation(): void
    {
        $tank = new TankQrcode(['color' => 'เก่า']);
        $tank->setRelation('colorOption', new TankOption([
            'option_type' => TankOption::TYPE_COLOR,
            'name' => 'แดง',
        ]));

        $this->assertSame('แดง', app(TankOptionSyncService::class)->resolveColor($tank));
    }
}
