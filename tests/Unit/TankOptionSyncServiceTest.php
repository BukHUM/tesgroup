<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Services\TankOptionSyncService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TankOptionSyncServiceTest extends TestCase
{
    #[Test]
    public function resolve_material_from_loaded_relation(): void
    {
        $tank = new TankQrcode;
        $tank->setRelation('materialOption', new TankOption([
            'option_type' => TankOption::TYPE_MATERIAL,
            'name' => 'พลาสติก',
        ]));

        $this->assertSame('พลาสติก', app(TankOptionSyncService::class)->resolveMaterial($tank));
    }

    #[Test]
    public function resolve_color_prefers_loaded_relation(): void
    {
        $tank = (new TankQrcode)->newFromBuilder([
            'id' => 1,
            'color' => 'เก่า',
            'color_option_id' => 5,
        ]);
        $tank->exists = true;
        $tank->setRelation('colorOption', new TankOption([
            'option_type' => TankOption::TYPE_COLOR,
            'name' => 'แดง',
        ]));

        $this->assertSame('แดง', app(TankOptionSyncService::class)->resolveColor($tank));
    }

    #[Test]
    public function resolve_does_not_touch_missing_legacy_material_attribute(): void
    {
        $tank = (new TankQrcode)->newFromBuilder([
            'id' => 2,
            'material_option_id' => null,
            'color_option_id' => null,
        ]);
        $tank->exists = true;
        $tank->setRelation('materialOption', null);
        $tank->setRelation('colorOption', null);

        $this->assertArrayNotHasKey('material', $tank->getAttributes());

        $service = app(TankOptionSyncService::class);

        $this->assertNull($service->resolveMaterial($tank));
        $this->assertNull($service->resolveColor($tank));
    }
}
