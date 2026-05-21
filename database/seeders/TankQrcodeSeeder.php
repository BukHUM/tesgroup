<?php

namespace Database\Seeders;

use App\Models\Hospital;
use App\Models\TankQrcode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TankQrcodeSeeder extends Seeder
{
    /**
     * จำนวนถังที่ seed — ออกแบบให้ครอบคลุมฟีเจอร์แอป:
     * - รายการเว็บ (paginate 20/หน้า) ~4 หน้า
     * - สถิติสถานะ / กรองขนาดเล็ก-กลาง-ใหญ่
     * - ผูกโรงพยาบาล (mobile + รายงาน)
     * - QR Code สำหรับสแกนและ bulk QR list
     */
    private const TANK_COUNT = 72;

    /** จำนวนโรงพยาบาลที่กระจายถัง (จาก tb_hospital ที่ active) */
    private const HOSPITAL_SAMPLE = 18;

    public function run(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            $this->command?->warn('ตาราง tb_tank_qrcde ไม่พบ — ข้าม TankQrcodeSeeder');

            return;
        }

        $updateBy = (int) (User::query()->orderBy('id')->value('id') ?? 1);

        $hospitalIds = Hospital::query()
            ->where('inactive', 0)
            ->orderBy('id')
            ->limit(self::HOSPITAL_SAMPLE)
            ->pluck('id')
            ->all();

        if ($hospitalIds === []) {
            $hospitalIds = Hospital::query()->orderBy('id')->limit(self::HOSPITAL_SAMPLE)->pluck('id')->all();
        }

        if ($hospitalIds === []) {
            $this->command?->warn('ไม่พบโรงพยาบาลในระบบ — จะ seed ถังโดยไม่ผูก hospital_id');
            $hospitalIds = [null];
        }

        $categories = [
            [
                'prefix' => 'INF',
                'label' => 'ถังขยะติดเชื้อ',
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'ขยะติดเชื้อ — แยกทิ้งตามมาตรฐานโรงพยาบาล',
                'capacities' => [50, 120, 240],
                'weights' => [9.5, 14.0, 28.0],
            ],
            [
                'prefix' => 'HAZ',
                'label' => 'ถังขยะอันตราย',
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'ขยะอันตราย — ของเสียจากห้องปฏิบัติการ/เภสัช',
                'capacities' => [30, 100, 200],
                'weights' => [12.0, 22.5, 38.0],
            ],
            [
                'prefix' => 'GEN',
                'label' => 'ถังขยะทั่วไป',
                'material' => 'พลาสติก',
                'color' => 'เขียว',
                'note' => 'ขยะทั่วไป — พื้นที่สาธารณะในโรงพยาบาล',
                'capacities' => [60, 120, 180],
                'weights' => [8.0, 13.5, 20.0],
            ],
            [
                'prefix' => 'REC',
                'label' => 'ถังขยะรีไซเคิล',
                'material' => 'พลาสติก',
                'color' => 'น้ำเงิน',
                'note' => 'ขยะรีไซเคิล — กระดาษ/พลาสติกแยกทิ้ง',
                'capacities' => [80, 120, 150],
                'weights' => [7.5, 12.0, 16.5],
            ],
        ];

        $locationNotes = [
            'อาคาร A ชั้น 1 หน้าห้องฉุกเฉิน',
            'อาคาร B ชั้น 2 ทางเดินหลัก',
            'ห้องผ่าตัด — จุดคัดแยกขยะ',
            'ห้องเก็บขยะกลาง',
            'ลานจอดรถด้านหลัง — จุดรวบรวม',
            'ห้องแล็บ — ทางเข้าหลัก',
            'ห้องเภสัช — มุมทิ้งขยะ',
            'โรงอาหาร — ด้านหลังครัว',
            'ห้องตรวจผู้ป่วยนอก',
            'ห้องผู้ป่วยใน — สถานีพยาบาล',
        ];

        $baseLat = 13.7563;
        $baseLng = 100.5018;

        $created = 0;
        $updated = 0;

        for ($i = 1; $i <= self::TANK_COUNT; $i++) {
            $cat = $categories[($i - 1) % count($categories)];
            $sizeIdx = (int) floor(($i - 1) / count($categories)) % count($cat['capacities']);
            $capacity = $cat['capacities'][$sizeIdx];
            $tankWeight = $cat['weights'][$sizeIdx];

            $hospitalId = $hospitalIds[($i - 1) % count($hospitalIds)];
            $hospitalIndex = array_search($hospitalId, $hospitalIds, true);

            $tankCode = sprintf('TES-T%05d', $i);
            $qrcode = 'QR-'.$tankCode;

            $inactive = match (true) {
                $i > self::TANK_COUNT - 2 => 3, // เสียหาย 2 รายการ
                $i > self::TANK_COUNT - 5 => 2, // ซ่อมบำรุง 3 รายการ
                $i > self::TANK_COUNT - 10 => 1, // หยุดใช้งาน 5 รายการ
                default => 0,
            };

            $sizeLabel = $capacity <= 60 ? 'ขนาดเล็ก' : ($capacity <= 150 ? 'ขนาดกลาง' : 'ขนาดใหญ่');
            $locationNote = $locationNotes[($i - 1) % count($locationNotes)];

            $daysAgo = self::TANK_COUNT - $i;
            $timestamp = Carbon::now()->subDays(max(0, $daysAgo))->subHours($i % 12);

            $latOffset = (($hospitalIndex !== false ? $hospitalIndex : 0) * 0.002) + ($i * 0.0001);
            $lngOffset = (($hospitalIndex !== false ? $hospitalIndex : 0) * 0.002) + ($i * 0.00015);

            $hospital = $hospitalId ? Hospital::query()->find($hospitalId, ['id', 'latitude', 'longitude', 'hospital_name']) : null;
            $latitude = $hospital?->latitude && is_numeric($hospital->latitude)
                ? round((float) $hospital->latitude + $latOffset, 7)
                : round($baseLat + $latOffset, 7);
            $longitude = $hospital?->longitude && is_numeric($hospital->longitude)
                ? round((float) $hospital->longitude + $lngOffset, 7)
                : round($baseLng + $lngOffset, 7);

            $payload = [
                'tank_name' => $cat['label'].$sizeLabel,
                'qrcode' => $qrcode,
                'capacity' => $capacity,
                'tank_weight' => $tankWeight,
                'material' => $cat['material'],
                'color' => $cat['color'],
                'note' => $cat['note'].' · '.$sizeLabel,
                'location_note' => $locationNote,
                'latitude' => $latitude,
                'longitude' => $longitude,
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

            if ($tank->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        $total = TankQrcode::query()->count();
        $active = TankQrcode::query()->where('inactive', 0)->count();

        $this->command?->info(sprintf(
            'TankQrcodeSeeder: สร้างใหม่ %d · อัปเดต %d · รวมในระบบ %d ถัง (ใช้งาน %d)',
            $created,
            $updated,
            $total,
            $active
        ));
        $this->command?->info(sprintf(
            'กระจาย %d ถัง ใน %d โรงพยาบาล (ประมาณ %d ถัง/รพ.)',
            self::TANK_COUNT,
            count(array_filter($hospitalIds)),
            (int) ceil(self::TANK_COUNT / max(1, count(array_filter($hospitalIds, fn ($id) => $id !== null))))
        ));
    }
}
