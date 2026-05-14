<?php

namespace Database\Seeders;

use App\Models\ParentZone;
use Illuminate\Database\Seeder;

/**
 * สร้างสายงานตัวอย่างให้ครบทุกภาค (7 ภูมิภาคมาตรฐาน) โดยสุ่มจำนวนต่อภาคตามความเหมาะสม
 * รหัสสายขึ้นต้น SEED-RTE- เพื่อแยกจากข้อมูลจริง — เติมเฉพาะเมื่อจำนวนสายปัจจุบันต่ำกว่าเป้าที่สุ่ม
 *
 * รัน: php artisan db:seed --class=ParentZoneSampleRoutesSeeder
 */
class ParentZoneSampleRoutesSeeder extends Seeder
{
    private const CODE_PREFIX = 'SEED-RTE';

    /**
     * ช่วงจำนวนสายต่อภาค [min, max] — เขตกรุง/อีสาน/ภาคใหญ่มีโอกาสมีสายมากกว่าภาคเล็ก
     *
     * @var array<string, array{0: int, 1: int}>
     */
    private const ROUTE_COUNT_RANGE_BY_REGION = [
        'BANGKOK' => [10, 18],
        'CENTRAL' => [6, 12],
        'NORTH' => [7, 13],
        'EAST' => [3, 7],
        'WEST' => [3, 7],
        'SOUTH' => [6, 11],
        'NORTHEAST' => [9, 15],
    ];

    public function run(): void
    {
        $this->call(ParentZoneSeeder::class);

        foreach (ParentZone::STANDARD_REGION_CODES as $regionCode) {
            $region = ParentZone::regions()
                ->where('parent_zone_code', $regionCode)
                ->first();

            if (! $region) {
                $this->command?->warn("ไม่พบภูมิภาครหัส {$regionCode} — ข้าม");

                continue;
            }

            [$min, $max] = self::ROUTE_COUNT_RANGE_BY_REGION[$regionCode] ?? [4, 8];
            $target = random_int($min, $max);

            $current = ParentZone::where('parent_id', $region->id)->count();
            $toCreate = max(0, $target - $current);

            if ($toCreate === 0) {
                $this->command?->info("{$regionCode}: มีสาย {$current} สายแล้ว (เป้า {$target}) — ไม่เพิ่ม");

                continue;
            }

            $nextNo = $this->nextSeedSequenceNumber($region->id, $regionCode);

            for ($i = 0; $i < $toCreate; $i++) {
                $seq = $nextNo + $i;
                $code = self::CODE_PREFIX.'-'.$regionCode.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $name = $this->randomRouteName($region->parent_zone_name, $regionCode, $seq);

                ParentZone::updateOrCreate(
                    ['parent_zone_code' => $code],
                    [
                        'parent_id' => $region->id,
                        'parent_zone_name' => $name,
                        'inactive' => 0,
                        'update_by' => 0,
                    ]
                );
            }

            $totalAfter = $current + $toCreate;
            $this->command?->info("{$regionCode}: เพิ่มสายตัวอย่าง {$toCreate} สาย (รวมเป็น {$totalAfter} สาย, เป้า {$target})");
        }
    }

    private function nextSeedSequenceNumber(int $regionId, string $regionCode): int
    {
        $prefix = self::CODE_PREFIX.'-'.$regionCode.'-';
        $max = 0;

        ParentZone::where('parent_id', $regionId)
            ->where('parent_zone_code', 'like', $prefix.'%')
            ->pluck('parent_zone_code')
            ->each(function (string $code) use ($prefix, &$max) {
                $suffix = substr($code, strlen($prefix));
                if (preg_match('/^(\d+)$/', $suffix, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            });

        return $max + 1;
    }

    private function randomRouteName(string $regionThaiName, string $regionCode, int $seq): string
    {
        $suffixes = [
            'เขตบริการ '.$this->thaiLetterIndex($seq),
            'สายรวบรวม '.$this->thaiLetterIndex($seq),
            'พื้นที่บริการ '.$this->thaiLetterIndex($seq),
            'กลุ่มงาน '.$this->thaiLetterIndex($seq),
            'โซนบริการ '.$this->thaiLetterIndex($seq),
        ];

        return trim($regionThaiName).' — '.$suffixes[array_rand($suffixes)];
    }

    private function thaiLetterIndex(int $n): string
    {
        $letters = ['ก', 'ข', 'ค', 'ง', 'จ', 'ฉ', 'ช', 'ซ', 'ฌ', 'ญ', 'ฎ', 'ฏ', 'ฐ', 'ฑ', 'ฒ', 'ณ', 'ด', 'ต', 'ถ', 'ท'];

        return $letters[($n - 1) % count($letters)];
    }
}
