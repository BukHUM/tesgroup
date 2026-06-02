<?php

namespace Database\Seeders;

use App\Models\ThailandProvince;
use App\Services\ThailandProvinceCatalog;
use Illuminate\Database\Seeder;

class ThailandProvinceSeeder extends Seeder
{
    /**
     * โหลดจาก config/thailand_provinces.php — รัน: php artisan db:seed --class=ThailandProvinceSeeder
     */
    public function run(): void
    {
        $map = config('thailand_provinces.province_to_region', []);
        $globalAliases = config('thailand_provinces.aliases', []);
        $aliasesByProvince = [];

        foreach ($globalAliases as $alias => $canonical) {
            $canonical = (string) $canonical;
            $aliasesByProvince[$canonical] ??= [];
            $aliasesByProvince[$canonical][] = (string) $alias;
        }

        $canonicalNames = array_map('strval', array_keys($map));

        $order = 0;
        foreach ($map as $nameTh => $regionCode) {
            $order++;
            ThailandProvince::updateOrCreate(
                ['name_th' => $nameTh],
                [
                    'region_code' => $regionCode,
                    'aliases' => $aliasesByProvince[$nameTh] ?? null,
                    'sort_order' => $order,
                    'inactive' => false,
                ]
            );
        }

        // ปิดรายการที่ไม่อยู่ใน config แล้ว (เช่น ชื่อสะกดเก่าหลังแก้ config)
        ThailandProvince::query()
            ->active()
            ->whereNotIn('name_th', $canonicalNames)
            ->update(['inactive' => true]);

        app(ThailandProvinceCatalog::class)->clearCache();
    }
}
