<?php

namespace Database\Seeders;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Printer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * สร้างปริ๊นเตอร์ตัวอย่าง 50 รายการ — สุ่มยี่ห้อ สายงาน และโรงพยาบาลในสายงาน
 *
 * php artisan db:seed --class=PrinterRandomByRouteSeeder
 */
class PrinterRandomByRouteSeeder extends Seeder
{
    private const PRINTER_COUNT = 50;

    private const QR_PREFIX = 'PRT-SEED';

    private const SERIAL_PREFIX = 'PRT-SN-SEED';

    private const NOTE_MARKER = '[SEED:route-demo]';

    /** @var list<string> */
    private const BRANDS = ['hp', 'canon', 'epson', 'brother', 'samsung', 'xerox'];

    /** @var list<string> */
    private const PRINTER_TYPES = ['laser', 'inkjet', 'dot_matrix', 'thermal', 'multifunction'];

    /** @var list<string> */
    private const CONNECTIVITY = ['usb', 'wifi', 'ethernet', 'bluetooth', 'multiple'];

    /** @var array<string, list<string>> */
    private const MODELS_BY_BRAND = [
        'hp' => ['LaserJet Pro M404dn', 'LaserJet Pro M428fdw', 'LaserJet Enterprise M507dn'],
        'canon' => ['imageCLASS LBP6230dn', 'PIXMA G3110', 'imageRUNNER ADVANCE C3530i'],
        'epson' => ['EcoTank L3150', 'WorkForce Pro WF-4830', 'SureColor P900'],
        'brother' => ['HL-L2375DW', 'DCP-L2550DW', 'MFC-L2750DW'],
        'samsung' => ['Xpress M2020W', 'ProXpress M4020ND', 'Xpress SL-M2070W'],
        'xerox' => ['Phaser 6510', 'VersaLink C405', 'WorkCentre 6515'],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('tb_printers')) {
            $this->command?->warn('ตาราง tb_printers ไม่พบ — ข้าม PrinterRandomByRouteSeeder');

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
            $this->command?->warn('ไม่พบสายงานในระบบ — ข้าม PrinterRandomByRouteSeeder');

            return;
        }

        $hospitalsByRoute = $this->buildHospitalsByRouteMap($routes);
        $eligibleRouteIds = array_keys(array_filter(
            $hospitalsByRoute,
            static fn (array $ids) => $ids !== []
        ));

        if ($eligibleRouteIds === []) {
            $this->command?->warn('ไม่พบโรงพยาบาลที่ผูกกับสายงานใดเลย — ข้าม PrinterRandomByRouteSeeder');

            return;
        }

        $routeAssignments = $this->buildRouteAssignments(self::PRINTER_COUNT, $eligibleRouteIds);

        $departments = [
            'ห้องบริหาร',
            'ห้องพยาบาล',
            'ห้องแพทย์',
            'ห้องเภสัช',
            'ห้องบัญชี',
            'ห้องประชาสัมพันธ์',
            'ห้องเก็บอุปกรณ์',
            'ห้องตรวจผู้ป่วยนอก',
            'ห้องผู้ป่วยใน',
            'ห้องแล็บ',
        ];

        $locationDetails = [
            'อาคาร A ชั้น 1 — จุดบริการเอกสาร',
            'อาคาร B ชั้น 2 — หน้าห้องบริหาร',
            'ห้องเก็บเอกสารกลาง',
            'ทางเดินหน้าห้องฉุกเฉิน',
            'ห้องรับส่งเอกสาร',
            'โต๊ะบริการผู้ป่วยนอก',
            'ห้อง IT — จุดพิมพ์สำรอง',
        ];

        $printSpeeds = ['20 ppm', '30 ppm', '35 ppm', '38 ppm', '45 ppm'];
        $resolutions = ['600 x 600 dpi', '1200 x 1200 dpi', '2400 x 600 dpi', '4800 x 1200 dpi'];
        $paperSizes = ['A4', 'A4, A5', 'A4, A5, Letter', 'A4, A3'];

        $created = 0;
        $updated = 0;

        foreach ($routeAssignments as $index => $routeId) {
            $seq = $index + 1;
            $serialNumber = self::SERIAL_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $qrCode = self::QR_PREFIX.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $brand = self::BRANDS[array_rand(self::BRANDS)];
            $models = self::MODELS_BY_BRAND[$brand];
            $model = $models[array_rand($models)];
            $printerType = self::PRINTER_TYPES[array_rand(self::PRINTER_TYPES)];

            $hospitalId = $this->pickHospitalId($hospitalsByRoute, (int) $routeId);
            $route = $routes->firstWhere('id', $routeId);
            $routeName = $route?->parent_zone_name ?? 'สายงาน';

            $daysAgo = random_int(0, 120);
            $timestamp = Carbon::now()->subDays($daysAgo)->subMinutes(random_int(0, 1440));

            $payload = [
                'brand' => $brand,
                'model' => $model,
                'serial_number' => $serialNumber,
                'printer_type' => $printerType,
                'hospital_id' => $hospitalId,
                'department' => $departments[array_rand($departments)],
                'location_detail' => $locationDetails[array_rand($locationDetails)].' · '.$routeName,
                'print_speed' => $printSpeeds[array_rand($printSpeeds)],
                'resolution' => $resolutions[array_rand($resolutions)],
                'paper_size' => $paperSizes[array_rand($paperSizes)],
                'connectivity' => self::CONNECTIVITY[array_rand(self::CONNECTIVITY)],
                'status' => $this->randomStatus(),
                'qr_code' => $qrCode,
                'notes' => self::NOTE_MARKER.' · '.$routeName.' · สุ่มสำหรับทดสอบ',
                'photo_path' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            $printer = Printer::query()->updateOrCreate(
                ['serial_number' => $serialNumber],
                $payload
            );

            $printer->parentZones()->sync([(int) $routeId]);

            if ($printer->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        $routesCovered = collect($routeAssignments)->unique()->count();

        $this->command?->info(sprintf(
            'PrinterRandomByRouteSeeder: สร้างใหม่ %d · อัปเดต %d',
            $created,
            $updated
        ));
        $this->command?->info(sprintf(
            'กระจาย %d เครื่อง ใน %d สายงานที่มีโรงพยาบาล (จาก %d สายงานทั้งหมด)',
            $created + $updated,
            $routesCovered,
            $routes->count()
        ));
        $this->command?->info('รหัส QR: '.self::QR_PREFIX.'0001 — '.self::QR_PREFIX.str_pad((string) self::PRINTER_COUNT, 4, '0', STR_PAD_LEFT));
        $this->command?->info('ซีเรียล: '.self::SERIAL_PREFIX.'0001 — '.self::SERIAL_PREFIX.str_pad((string) self::PRINTER_COUNT, 4, '0', STR_PAD_LEFT));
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
