<?php

namespace Database\Seeders;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * สร้างถังขยะตัวอย่าง 100 รายการ กระจายทุกสายงาน (และสุ่มโรงพยาบาลในสายงาน)
 *
 * php artisan db:seed --class=TankRandomByRouteSeeder
 */
class TankRandomByRouteSeeder extends Seeder
{
    private const TANK_COUNT = 100;

    private const CODE_PREFIX = 'BIN-SEED';

    private const NOTE_MARKER = '[SEED:route-demo]';

    public function run(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            $this->command?->warn('ตาราง tb_tank_qrcde ไม่พบ — ข้าม TankRandomByRouteSeeder');

            return;
        }

        $routes = ParentZone::query()
            ->active()
            ->routes()
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name')
            ->get(['id', 'parent_id', 'parent_zone_name']);

        if ($routes->isEmpty()) {
            $this->command?->warn('ไม่พบสายงานในระบบ — ข้าม TankRandomByRouteSeeder');

            return;
        }

        $hospitalsByRoute = $this->buildHospitalsByRouteMap($routes);
        $eligibleRouteIds = array_keys(array_filter(
            $hospitalsByRoute,
            static fn (array $ids) => $ids !== []
        ));

        if ($eligibleRouteIds === []) {
            $this->command?->warn('ไม่พบโรงพยาบาลที่ผูกกับสายงานใดเลย — ข้าม TankRandomByRouteSeeder');

            return;
        }

        $routesWithoutHospital = $routes->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->diff($eligibleRouteIds)
            ->values()
            ->all();

        $routeAssignments = $this->buildRouteAssignments(self::TANK_COUNT, $eligibleRouteIds);
        $updateBy = (int) (User::query()->orderBy('id')->value('id') ?? 1);

        $materials = $this->optionNames(TankOption::TYPE_MATERIAL, ['พลาสติก', 'โลหะ', 'สแตนเลส', 'ไฟเบอร์กลาส']);
        $colors = $this->optionNames(TankOption::TYPE_COLOR, ['แดง', 'เหลือง', 'เขียว', 'น้ำเงิน', 'ส้ม', 'ดำ', 'ขาว', 'เทา']);
        $capacities = [30, 50, 60, 80, 100, 120, 150, 180, 200, 240];
        $locationNotes = [
            'อาคาร A ชั้น 1 หน้าห้องฉุกเฉิน',
            'อาคาร B ชั้น 2 ทางเดินหลัก',
            'ห้องผ่าตัด — จุดคัดแยกขยะ',
            'ห้องเก็บขยะกลาง',
            'ลานจอดรถด้านหลัง',
            'ห้องแล็บ — ทางเข้าหลัก',
            'ห้องเภสัช',
            'โรงอาหาร — ด้านหลังครัว',
            'ห้องตรวจผู้ป่วยนอก',
            'ห้องผู้ป่วยใน — สถานีพยาบาล',
            'ทางเดินหน้าอาคารผู้ป่วยใน',
            'จุดรับ-ส่งขยะชั่วคราว',
        ];
        $namePrefixes = [
            'ถังขยะติดเชื้อ',
            'ถังขยะอันตราย',
            'ถังขยะทั่วไป',
            'ถังขยะรีไซเคิล',
            'ถังขยะติดเชื้อพิเศษ',
            'ถังแยกขยะ',
        ];

        $created = 0;
        $updated = 0;

        foreach ($routeAssignments as $index => $routeId) {
            $seq = $index + 1;
            $tankCode = self::CODE_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $hospitalId = $this->pickHospitalId($hospitalsByRoute, (int) $routeId);

            $capacity = $capacities[array_rand($capacities)];
            $sizeLabel = $capacity <= 60 ? 'ขนาดเล็ก' : ($capacity <= 150 ? 'ขนาดกลาง' : 'ขนาดใหญ่');
            $material = $materials[array_rand($materials)];
            $color = $colors[array_rand($colors)];
            $inactive = $this->randomInactive();

            $daysAgo = random_int(0, 90);
            $timestamp = Carbon::now()->subDays($daysAgo)->subMinutes(random_int(0, 1440));

            $route = $routes->firstWhere('id', $routeId);
            $routeName = $route?->parent_zone_name ?? 'สายงาน';

            $payload = [
                'tank_name' => $namePrefixes[array_rand($namePrefixes)].' '.$sizeLabel,
                'qrcode' => $tankCode,
                'capacity' => $capacity,
                'tank_weight' => round(random_int(70, 450) / 10, 1),
                'material' => $material,
                'color' => $color,
                'note' => self::NOTE_MARKER.' · '.$routeName.' · สุ่มสำหรับทดสอบ',
                'location_note' => $locationNotes[array_rand($locationNotes)],
                'latitude' => null,
                'longitude' => null,
                'photo_path' => null,
                'hospital_id' => $hospitalId,
                'inactive' => $inactive,
                'update_by' => $updateBy,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            $tank = TankQrcode::query()->updateOrCreate(
                ['tank_code' => $tankCode],
                $payload
            );

            $tank->parentZones()->sync([(int) $routeId]);

            if ($tank->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        $routesCovered = collect($routeAssignments)->unique()->count();

        $this->command?->info(sprintf(
            'TankRandomByRouteSeeder: สร้างใหม่ %d · อัปเดต %d',
            $created,
            $updated
        ));
        $this->command?->info(sprintf(
            'กระจาย %d ถัง ใน %d สายงานที่มีโรงพยาบาล (จาก %d สายงานทั้งหมด)',
            $created + $updated,
            $routesCovered,
            $routes->count()
        ));
        if ($routesWithoutHospital !== []) {
            $this->command?->warn(sprintf(
                'สายงานที่ยังไม่มีโรงพยาบาล (%d): %s',
                count($routesWithoutHospital),
                implode(', ', array_slice($routesWithoutHospital, 0, 20)).(count($routesWithoutHospital) > 20 ? ' …' : '')
            ));
        }
        $this->command?->info('รหัสถัง: '.self::CODE_PREFIX.'0001 — '.self::CODE_PREFIX.str_pad((string) self::TANK_COUNT, 4, '0', STR_PAD_LEFT));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ParentZone>  $routes
     * @return array<int, list<int>>
     */
    private function buildHospitalsByRouteMap($routes): array
    {
        $map = [];

        foreach ($routes as $route) {
            $regionId = (int) $route->parent_id;
            $ids = Hospital::query()
                ->active()
                ->where(function ($q) use ($route, $regionId) {
                    $q->where('parent_zone_id', $route->id);
                    if ($regionId > 0) {
                        $q->orWhere('parent_zone_id', $regionId);
                    }
                })
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $map[(int) $route->id] = $ids;
        }

        return $map;
    }

    /**
     * @param  list<int>  $routeIds
     * @return list<int>
     */
    private function buildRouteAssignments(int $count, array $routeIds): array
    {
        if ($routeIds === []) {
            return [];
        }

        $routeIds = array_values($routeIds);
        shuffle($routeIds);

        $assignments = [];

        if (count($routeIds) <= $count) {
            foreach ($routeIds as $routeId) {
                $assignments[] = $routeId;
            }
            $i = 0;
            while (count($assignments) < $count) {
                $assignments[] = $routeIds[$i % count($routeIds)];
                $i++;
            }
        } else {
            $assignments = array_slice($routeIds, 0, $count);
        }

        shuffle($assignments);

        return $assignments;
    }

    /**
     * @param  array<int, list<int>>  $hospitalsByRoute
     */
    private function pickHospitalId(array $hospitalsByRoute, int $routeId): ?int
    {
        $ids = $hospitalsByRoute[$routeId] ?? [];
        if ($ids === []) {
            return null;
        }

        return $ids[array_rand($ids)];
    }

    private function randomInactive(): int
    {
        $roll = random_int(1, 100);

        return match (true) {
            $roll <= 82 => 0,
            $roll <= 90 => 1,
            $roll <= 96 => 2,
            default => 3,
        };
    }

    /**
     * @param  list<string>  $fallback
     * @return list<string>
     */
    private function optionNames(string $type, array $fallback): array
    {
        if (! Schema::hasTable('tb_tank_option')) {
            return $fallback;
        }

        $names = TankOption::query()
            ->where('option_type', $type)
            ->where('inactive', 0)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->values()
            ->all();

        return $names !== [] ? $names : $fallback;
    }
}
