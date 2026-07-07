<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Support\ParentZoneRouteLookup;
use Illuminate\Support\Facades\DB;

class MobileFirstWeightService
{
    /** ค่า onsite เมื่อ mobile ข้ามการผูกสายงาน */
    public const ONSITE_UNBOUND = '0';

    public function __construct(
        private readonly MobileTankQrResolver $tanks,
    ) {}

    /**
     * สายงานสำหรับ mobile picker (รูปแบบ legacy hospital row).
     *
     * @return list<array<string, string>>
     */
    public function listRoutesForPicker(): array
    {
        return ParentZoneRouteLookup::routesForEquipmentIndexSelect()
            ->map(fn (array $route) => [
                'id' => (string) $route['id'],
                'hospital_name' => (string) $route['label'],
                'zone_id' => (string) ($route['parent_id'] ?? ''),
                'onsite_name' => (string) ($route['region_name'] ?? ''),
                'onsite_id' => '',
            ])
            ->values()
            ->all();
    }

    /**
     * โรงพยาบาลในสายงานที่เลือก (รูปแบบ legacy hospital row).
     *
     * @return list<array<string, string>>
     */
    public function listHospitalsForRoute(int $routeId): array
    {
        if ($routeId <= 0) {
            return [];
        }

        $route = ParentZone::query()->active()->with('hospitalTypes')->find($routeId);
        if (! $route instanceof ParentZone) {
            return [];
        }

        return Hospital::active()
            ->select('id', 'hospital_name', 'parent_zone_id', 'hospital_type_id')
            ->orderBy('hospital_name')
            ->get()
            ->filter(fn (Hospital $hospital) => $route->matchesHospital($hospital))
            ->map(fn (Hospital $hospital) => [
                'id' => (string) $hospital->id,
                'hospital_name' => (string) $hospital->hospital_name,
                'zone_id' => (string) ($hospital->parent_zone_id ?? ''),
                'onsite_name' => '',
                'onsite_id' => '',
            ])
            ->values()
            ->all();
    }

    /**
     * โรงพยาบาลทั้งหมด (legacy / ระบุตำแหน่งถัง).
     *
     * @return list<array<string, string>>
     */
    public function listAllHospitalsForPicker(): array
    {
        return Hospital::active()
            ->select('id', 'hospital_name', 'parent_zone_id')
            ->orderBy('hospital_name')
            ->get()
            ->map(fn (Hospital $hospital) => [
                'id' => (string) $hospital->id,
                'hospital_name' => (string) $hospital->hospital_name,
                'zone_id' => (string) ($hospital->parent_zone_id ?? ''),
                'onsite_name' => '',
                'onsite_id' => '',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lookupTank(string $qrcode): ?array
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return null;
        }

        $tank = DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
            })
            ->first();
        if ($tank === null) {
            return null;
        }

        $hospitalName = '';
        $hospitalId = (int) ($tank->hospital_id ?? 0);
        if ($hospitalId > 0) {
            $hospitalName = (string) (DB::table('tb_hospital')
                ->where('id', $hospitalId)
                ->value('hospital_name') ?? '');
        }

        $material = '';
        $color = '';
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'material_option_id') && ! empty($tank->material_option_id)) {
            $material = $this->tankOptionName((int) $tank->material_option_id);
        }
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'color_option_id') && ! empty($tank->color_option_id)) {
            $color = $this->tankOptionName((int) $tank->color_option_id);
        }

        return [
            'qr_id' => (string) $tank->id,
            'qrcode' => (string) ($tank->qrcode ?? $qrcode),
            'tank_code' => (string) ($tank->tank_code ?? ''),
            'tank_name' => (string) ($tank->tank_name ?? ''),
            'tankweight' => (string) ($tank->tank_weight ?? 0),
            'hospital_id' => (string) $hospitalId,
            'hospital_name' => $hospitalName,
            'material' => $material,
            'color' => $color,
            'location_note' => (string) ($tank->location_note ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input, int $updateBy): array
    {
        $hospitalId = (int) ($input['hosid'] ?? $input['hospital_id'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $weight = (float) ($input['tankweight'] ?? $input['tank_weight'] ?? 0);
        $onsite = (string) ($input['onsite'] ?? '');
        $binNumber = trim((string) ($input['number'] ?? ''));

        if ($qrcode === '' || ! $this->isValidOnsite($onsite)) {
            return ['ok' => false, 'err' => '1', 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $tank = $this->tanks->findActiveByQrcode($qrcode);
        if ($tank === null) {
            return ['ok' => false, 'err' => '1', 'msg' => 'ไม่พบถัง #'.$qrcode];
        }

        if ($hospitalId <= 0) {
            $hospitalId = (int) ($tank->hospital_id ?? 0);
        }

        if ($binNumber === '') {
            $binNumber = trim((string) ($tank->tank_code ?? ''));
        }

        $now = now();
        DB::table('tb_first_weight')->insert([
            'inactive' => 0,
            'hospital_id' => max(0, $hospitalId),
            'qr_id' => (int) $tank->id,
            'qrcode' => $qrcode,
            'tank_weight' => $weight,
            'onsite' => $onsite,
            'bin_number' => $binNumber,
            'update_by' => $updateBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->where('id', (int) $tank->id)->update([
            'tank_weight' => $weight,
            'updated_at' => $now,
        ]);

        return ['ok' => true, 'data' => $this->listEntries($hospitalId, $onsite)];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function savePosition(array $input, int $updateBy): array
    {
        $hospitalId = (int) ($input['hosid'] ?? 0);
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $onsite = (string) ($input['onsite'] ?? '');
        $lat = $input['lat'] ?? null;
        $lng = $input['lng'] ?? null;

        if ($hospitalId <= 0 || $qrcode === '') {
            return ['ok' => false, 'err' => '1', 'msg' => 'ข้อมูลไม่ครบ'];
        }

        $tank = $this->tanks->findActiveByQrcode($qrcode);
        if ($tank === null) {
            return ['ok' => false, 'err' => '1', 'msg' => 'ไม่พบถัง #'.$qrcode];
        }

        $now = now();
        $tankUpdate = [
            'latitude' => $lat,
            'longitude' => $lng,
            'hospital_id' => $hospitalId,
            'updated_at' => $now,
        ];
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'update_by')) {
            $tankUpdate['update_by'] = $updateBy;
        }
        DB::table('tb_tank_qrcde')->where('id', (int) $tank->id)->update($tankUpdate);

        $exists = DB::table('tb_first_weight')
            ->where('inactive', 0)
            ->where('hospital_id', $hospitalId)
            ->where('qrcode', $qrcode)
            ->where('onsite', $onsite)
            ->exists();

        if (! $exists) {
            DB::table('tb_first_weight')->insert([
                'inactive' => 0,
                'hospital_id' => $hospitalId,
                'qr_id' => (int) $tank->id,
                'qrcode' => $qrcode,
                'tank_weight' => $this->tanks->tankWeightOf($tank),
                'onsite' => $onsite,
                'latitude' => $lat,
                'longitude' => $lng,
                'update_by' => $updateBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('tb_first_weight')
                ->where('inactive', 0)
                ->where('hospital_id', $hospitalId)
                ->where('qrcode', $qrcode)
                ->where('onsite', $onsite)
                ->update([
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'updated_at' => $now,
                    'update_by' => $updateBy,
                ]);
        }

        return ['ok' => true, 'data' => $this->listEntries($hospitalId, $onsite)];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $qrid, int $hospitalId, string $onsite, int $updateBy): array
    {
        $now = now();
        DB::table('tb_first_weight')
            ->where('id', $qrid)
            ->update(['inactive' => 1, 'updated_at' => $now, 'update_by' => $updateBy]);

        return ['ok' => true, 'data' => $this->listEntries($hospitalId, $onsite)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listEntries(int $hospitalId, string $onsite): array
    {
        return $this->listForHospital($hospitalId, $onsite);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForHospital(int $hospitalId, string $onsite): array
    {
        $q = DB::table('tb_first_weight as fw')
            ->where('fw.inactive', 0)
            ->orderByDesc('fw.id');

        if ($onsite !== '' && $onsite !== 'setposition') {
            $q->where('fw.onsite', $onsite);
        }

        if ($hospitalId > 0) {
            $q->where('fw.hospital_id', $hospitalId);
        }

        return $q->limit(500)->get()->map(fn ($r) => [
            'id' => (string) $r->id,
            'qrcode' => (string) $r->qrcode,
            'tankweight' => (string) $r->tank_weight,
            'tank_code' => (string) ($r->bin_number ?? ''),
            'createdate' => optional($r->created_at)->format('Y-m-d H:i') ?? '',
        ])->all();
    }

    public function isValidOnsite(string $onsite): bool
    {
        return $onsite !== '';
    }

    public function isUnboundOnsite(string $onsite): bool
    {
        return $onsite === self::ONSITE_UNBOUND;
    }

    private function tankOptionName(int $optionId): string
    {
        if ($optionId <= 0
            || ! SchemaCache::hasTable('tb_tank_option')
            || ! SchemaCache::hasColumn('tb_tank_option', 'name')) {
            return '';
        }

        return (string) (DB::table('tb_tank_option')
            ->where('id', $optionId)
            ->value('name') ?? '');
    }
}
