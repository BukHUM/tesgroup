<?php

namespace Database\Seeders;

use App\Models\TankOption;
use App\Models\TankQrcode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TankOptionSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('tb_tank_option')) {
            return;
        }

        $defaults = [
            TankOption::TYPE_MATERIAL => ['พลาสติก', 'โลหะ', 'สแตนเลส', 'ไฟเบอร์กลาส'],
            TankOption::TYPE_COLOR => ['แดง', 'เหลือง', 'เขียว', 'น้ำเงิน', 'ส้ม', 'ดำ', 'ขาว', 'เทา'],
        ];

        foreach ($defaults as $type => $names) {
            foreach ($names as $name) {
                $this->upsertOption($type, $name);
            }
        }

        if (Schema::hasTable('tb_tank_qrcde')) {
            $materials = TankQrcode::query()->whereNotNull('material')->where('material', '!=', '')->distinct()->pluck('material');
            foreach ($materials as $name) {
                $this->upsertOption(TankOption::TYPE_MATERIAL, (string) $name);
            }

            $colors = TankQrcode::query()->whereNotNull('color')->where('color', '!=', '')->distinct()->pluck('color');
            foreach ($colors as $name) {
                $this->upsertOption(TankOption::TYPE_COLOR, (string) $name);
            }
        }
    }

    private function upsertOption(string $type, string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            return;
        }

        TankOption::query()->updateOrCreate(
            ['option_type' => $type, 'name' => $name],
            ['inactive' => 0]
        );
    }
}
