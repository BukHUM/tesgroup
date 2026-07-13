<?php

namespace Database\Seeders;

use App\Models\Hospital;
use App\Models\Inverter;
use App\Models\ParentZone;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * สร้างเครื่องแปลงไฟตัวอย่าง 50 รายการ — สุ่มยี่ห้อ สายงาน และโรงพยาบาลในสายงาน
 *
 * php artisan db:seed --class=InverterRandomByRouteSeeder
 */
class InverterRandomByRouteSeeder extends Seeder
{
    private const COUNT = 50;

    private const QR_PREFIX = 'INV-SEED';

    private const SERIAL_PREFIX = 'INV-SN-SEED';

    private const NOTE_MARKER = '[SEED:route-demo]';

    /** @var list<string> */
    private const BRANDS = ['schneider', 'abb', 'siemens', 'mitsubishi', 'omron', 'delta'];

    /** @var list<string> */
    private const TYPES = ['ac_drive', 'dc_drive', 'servo_drive', 'frequency_converter', 'power_inverter', 'ups_inverter'];

    /** @var array<string, list<string>> */
    private const MODELS_BY_BRAND = [
        'schneider' => ['ATV320U15N4C', 'ATV630U22N4', 'Altivar 312'],
        'abb' => ['ACS550-01-03A3-4', 'ACS880-01-034A-3', 'ACS355-03E-07A2-4'],
        'siemens' => ['G120C', 'SINAMICS G120X', 'MICROMASTER 440'],
        'mitsubishi' => ['FR-D740-080', 'FR-E720-0.75K', 'FR-A840-00600'],
        'omron' => ['3G3MX2-A4015', 'RX200', 'K7M-DR'],
        'delta' => ['VFD007C23A', 'MS300', 'C2000'],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('tb_inverters')) {
            $this->command?->warn('ตาราง tb_inverters ไม่พบ — ข้าม InverterRandomByRouteSeeder');

            return;
        }

        $routes = ParentZone::query()
            ->active()
            ->routes()
            ->orderBy('parent_id')
            ->orderBy('parent_zone_code')
            ->get(['id', 'parent_id', 'parent_zone_name']);

        if ($routes->isEmpty()) {
            $this->command?->warn('ไม่พบสายงาน — ข้าม InverterRandomByRouteSeeder');

            return;
        }

        $hospitalsByRoute = $this->buildHospitalsByRouteMap($routes);
        $eligibleRouteIds = array_keys(array_filter($hospitalsByRoute, static fn (array $ids) => $ids !== []));

        if ($eligibleRouteIds === []) {
            $this->command?->warn('ไม่พบโรงพยาบาลในสายงาน — ข้าม InverterRandomByRouteSeeder');

            return;
        }

        $routeAssignments = $this->buildRouteAssignments(self::COUNT, $eligibleRouteIds);
        $created = 0;
        $updated = 0;

        foreach ($routeAssignments as $index => $routeId) {
            $seq = $index + 1;
            $brand = self::BRANDS[array_rand(self::BRANDS)];
            $route = $routes->firstWhere('id', $routeId);
            $routeName = $route?->parent_zone_name ?? 'สายงาน';

            $payload = [
                'brand' => $brand,
                'model' => self::MODELS_BY_BRAND[$brand][array_rand(self::MODELS_BY_BRAND[$brand])],
                'serial_number' => self::SERIAL_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'inverter_type' => self::TYPES[array_rand(self::TYPES)],
                'power_rating' => random_int(5, 500) / 10,
                'input_voltage' => [220, 380, 400][array_rand([220, 380, 400])],
                'output_voltage' => [220, 380, 400][array_rand([220, 380, 400])],
                'frequency' => [50, 60][array_rand([50, 60])],
                'efficiency' => random_int(850, 980) / 10,
                'hospital_id' => $this->pickHospitalId($hospitalsByRoute, (int) $routeId),
                'parent_zone_id' => null,
                'department' => ['ห้องเครื่องจักร', 'ห้องไฟฟ้า', 'ห้องปั๊ม'][array_rand(['ห้องเครื่องจักร', 'ห้องไฟฟ้า', 'ห้องปั๊ม'])],
                'location_detail' => 'จุดติดตั้งเครื่องแปลงไฟ · '.$routeName,
                'status' => $this->randomStatus(),
                'qr_code' => self::QR_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'notes' => self::NOTE_MARKER.' · '.$routeName,
                'photo_path' => null,
                'created_at' => Carbon::now()->subDays(random_int(0, 120)),
                'updated_at' => Carbon::now(),
            ];

            $inverter = Inverter::query()->updateOrCreate(
                ['serial_number' => $payload['serial_number']],
                $payload
            );

            $inverter->parentZones()->sync([(int) $routeId]);

            $inverter->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->command?->info(sprintf('InverterRandomByRouteSeeder: สร้างใหม่ %d · อัปเดต %d', $created, $updated));
    }

    /** @param  \Illuminate\Support\Collection<int, ParentZone>  $routes */
    private function buildHospitalsByRouteMap($routes): array
    {
        $map = [];
        foreach ($routes as $route) {
            $regionId = (int) $route->parent_id;
            $map[(int) $route->id] = Hospital::query()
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
        }

        return $map;
    }

    /** @param  list<int>  $routeIds */
    private function buildRouteAssignments(int $count, array $routeIds): array
    {
        $routeIds = array_values($routeIds);
        shuffle($routeIds);
        $assignments = [];
        foreach ($routeIds as $routeId) {
            $assignments[] = $routeId;
        }
        $i = 0;
        while (count($assignments) < $count) {
            $assignments[] = $routeIds[$i % count($routeIds)];
            $i++;
        }
        shuffle($assignments);

        return array_slice($assignments, 0, $count);
    }

    /** @param  array<int, list<int>>  $map */
    private function pickHospitalId(array $map, int $routeId): ?int
    {
        $ids = $map[$routeId] ?? [];

        return $ids === [] ? null : $ids[array_rand($ids)];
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
