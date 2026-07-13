<?php

namespace Database\Seeders;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Scale;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * สร้างเครื่องชั่งน้ำหนักตัวอย่าง 50 รายการ — สุ่มยี่ห้อ สายงาน และโรงพยาบาลในสายงาน
 *
 * php artisan db:seed --class=ScaleRandomByRouteSeeder
 */
class ScaleRandomByRouteSeeder extends Seeder
{
    private const SCALE_COUNT = 50;

    private const QR_PREFIX = 'SCA-SEED';

    private const SERIAL_PREFIX = 'SCA-SN-SEED';

    private const NOTE_MARKER = '[SEED:route-demo]';

    /** @var list<string> */
    private const BRANDS = ['tanita', 'omron', 'seca', 'kern', 'avery', 'mettler'];

    /** @var list<string> */
    private const SCALE_TYPES = ['digital', 'analog', 'body_weight', 'floor_scale', 'bench_scale'];

    /** @var list<string> */
    private const DISPLAY_TYPES = ['lcd', 'led', 'oled', 'analog'];

    /** @var list<string> */
    private const POWER_SOURCES = ['battery', 'ac_adapter', 'both'];

    /** @var array<string, list<string>> */
    private const MODELS_BY_BRAND = [
        'tanita' => ['HD-351', 'BC-543', 'DC-430MA', 'TBF-410'],
        'omron' => ['HBF-375', 'HN-286', 'KRD-203', 'VIVA'],
        'seca' => ['874', '877', '635', '769'],
        'kern' => ['MBC 150K100', 'PCB 250-3', 'EG 420-3N', 'DE 120K2A'],
        'avery' => ['ZP900', 'EB3', 'FX-120', 'HC-200i'],
        'mettler' => ['PS 60/3', 'ICS425', 'IND780', 'PM2000'],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('tb_scales')) {
            $this->command?->warn('ตาราง tb_scales ไม่พบ — ข้าม ScaleRandomByRouteSeeder');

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
            $this->command?->warn('ไม่พบสายงานในระบบ — ข้าม ScaleRandomByRouteSeeder');

            return;
        }

        $hospitalsByRoute = $this->buildHospitalsByRouteMap($routes);
        $eligibleRouteIds = array_keys(array_filter(
            $hospitalsByRoute,
            static fn (array $ids) => $ids !== []
        ));

        if ($eligibleRouteIds === []) {
            $this->command?->warn('ไม่พบโรงพยาบาลที่ผูกกับสายงานใดเลย — ข้าม ScaleRandomByRouteSeeder');

            return;
        }

        $routeAssignments = $this->buildRouteAssignments(self::SCALE_COUNT, $eligibleRouteIds);

        $departments = [
            'ห้องตรวจสุขภาพ',
            'ห้องชั่งน้ำหนัก',
            'ห้องผู้ป่วยนอก',
            'ห้องผู้ป่วยใน',
            'ห้องแล็บ',
            'ห้องเภสัช',
            'ห้องฉุกเฉิน',
            'ห้องบริหาร',
            'ห้องพยาบาล',
            'ห้องเก็บอุปกรณ์',
        ];

        $locationDetails = [
            'อาคาร A ชั้น 1 — ห้องชั่งน้ำหนัก',
            'อาคาร B ชั้น 2 — จุดตรวจสุขภาพ',
            'ห้องตรวจผู้ป่วยนอก — โต๊ะชั่ง',
            'ทางเดินหน้าห้องฉุกเฉิน',
            'ห้องแล็บ — จุดชั่งตัวอย่าง',
            'ห้องผู้ป่วยใน — เวรพยาบาล',
            'โต๊ะบริการผู้ป่วยนอก',
        ];

        $accuracies = ['±0.1', '±0.2', '±0.5', '±1.0', '±0.05'];
        $maxCapacities = [150, 200, 250, 300, 350, 400, 500];

        $created = 0;
        $updated = 0;

        foreach ($routeAssignments as $index => $routeId) {
            $seq = $index + 1;
            $serialNumber = self::SERIAL_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $qrCode = self::QR_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $brand = self::BRANDS[array_rand(self::BRANDS)];
            $models = self::MODELS_BY_BRAND[$brand];
            $model = $models[array_rand($models)];
            $scaleType = self::SCALE_TYPES[array_rand(self::SCALE_TYPES)];

            $hospitalId = $this->pickHospitalId($hospitalsByRoute, (int) $routeId);
            $route = $routes->firstWhere('id', $routeId);
            $routeName = $route?->parent_zone_name ?? 'สายงาน';

            $daysAgo = random_int(0, 120);
            $timestamp = Carbon::now()->subDays($daysAgo)->subMinutes(random_int(0, 1440));

            $payload = [
                'brand' => $brand,
                'model' => $model,
                'serial_number' => $serialNumber,
                'scale_type' => $scaleType,
                'max_capacity' => $maxCapacities[array_rand($maxCapacities)],
                'accuracy' => $accuracies[array_rand($accuracies)],
                'display_type' => self::DISPLAY_TYPES[array_rand(self::DISPLAY_TYPES)],
                'power_source' => self::POWER_SOURCES[array_rand(self::POWER_SOURCES)],
                'hospital_id' => $hospitalId,
                'department' => $departments[array_rand($departments)],
                'location_detail' => $locationDetails[array_rand($locationDetails)].' · '.$routeName,
                'status' => $this->randomStatus(),
                'qr_code' => $qrCode,
                'notes' => self::NOTE_MARKER.' · '.$routeName.' · สุ่มสำหรับทดสอบ',
                'photo_path' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            $scale = Scale::query()->updateOrCreate(
                ['serial_number' => $serialNumber],
                $payload
            );

            $scale->parentZones()->sync([(int) $routeId]);

            if ($scale->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        $routesCovered = collect($routeAssignments)->unique()->count();

        $this->command?->info(sprintf(
            'ScaleRandomByRouteSeeder: สร้างใหม่ %d · อัปเดต %d',
            $created,
            $updated
        ));
        $this->command?->info(sprintf(
            'กระจาย %d เครื่อง ใน %d สายงานที่มีโรงพยาบาล (จาก %d สายงานทั้งหมด)',
            $created + $updated,
            $routesCovered,
            $routes->count()
        ));
        $this->command?->info('รหัส QR: '.self::QR_PREFIX.'0001 — '.self::QR_PREFIX.str_pad((string) self::SCALE_COUNT, 4, '0', STR_PAD_LEFT));
        $this->command?->info('ซีเรียล: '.self::SERIAL_PREFIX.'0001 — '.self::SERIAL_PREFIX.str_pad((string) self::SCALE_COUNT, 4, '0', STR_PAD_LEFT));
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

    private function randomStatus(): string
    {
        $roll = random_int(1, 100);

        return match (true) {
            $roll <= 85 => 'active',
            $roll <= 93 => 'maintenance',
            default => 'inactive',
        };
    }
}
