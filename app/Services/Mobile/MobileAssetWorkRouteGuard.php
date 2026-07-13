<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * บังคับใช้อุปกรณ์/รถ/ถังตามสายงานที่ผูกไว้
 *
 * ค่าเริ่มต้น: ถ้าสินทรัพย์ผูกสายงานไว้ ต้องทับซ้อนกับสายของพนักงาน
 * ถ้าไม่ได้ผูกสายงานเลย → ใช้ได้ทุกคน
 * ถ้า pivot ว่างแต่มีโรงพยาบาลระดับสาย → ถือว่าผูกสายตามโรงพยาบาลนั้น
 * สวิตช์ mobile_allow_cross_route_equipment = เปิด → ข้ามกฎนี้
 */
class MobileAssetWorkRouteGuard
{
    public const KIND_CAR = 'car';

    public const KIND_SCALE = 'scale';

    public const KIND_PRINTER = 'printer';

    public const KIND_INVERTER = 'inverter';

    public const KIND_TANK = 'tank';

    /**
     * @return array<string, array{pivot: string, fk: string, label: string}>
     */
    public static function assetConfigs(): array
    {
        return [
            self::KIND_CAR => [
                'pivot' => 'tb_car_parent_zone',
                'fk' => 'car_id',
                'label' => 'รถเก็บขน',
            ],
            self::KIND_SCALE => [
                'pivot' => 'tb_scale_parent_zone',
                'fk' => 'scale_id',
                'label' => 'เครื่องชั่ง',
            ],
            self::KIND_PRINTER => [
                'pivot' => 'tb_printer_parent_zone',
                'fk' => 'printer_id',
                'label' => 'เครื่องพิมพ์',
            ],
            self::KIND_INVERTER => [
                'pivot' => 'tb_inverter_parent_zone',
                'fk' => 'inverter_id',
                'label' => 'อินเวอร์เตอร์',
            ],
            self::KIND_TANK => [
                'pivot' => 'tb_tank_parent_zone',
                'fk' => 'tank_id',
                'label' => 'ถังขยะ',
            ],
        ];
    }

    public static function kindFromEquipmentTable(?string $table): ?string
    {
        return match ($table) {
            'tb_scales' => self::KIND_SCALE,
            'tb_printers' => self::KIND_PRINTER,
            'tb_inverters' => self::KIND_INVERTER,
            'tb_tank_qrcde', 'tb_tanks' => self::KIND_TANK,
            'tb_car' => self::KIND_CAR,
            default => null,
        };
    }

    /**
     * @return list<int>
     */
    public function assetRouteIds(string $kind, int $assetId): array
    {
        if ($assetId < 1) {
            return [];
        }

        $cfg = self::assetConfigs()[$kind] ?? null;
        if ($cfg === null) {
            return [];
        }

        $fromPivot = [];
        if (SchemaCache::hasTable($cfg['pivot'])) {
            $fromPivot = DB::table($cfg['pivot'])
                ->where($cfg['fk'], $assetId)
                ->pluck('parent_zone_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        if ($fromPivot !== []) {
            return $fromPivot;
        }

        // Seed/รายการเก่ามักผูกผ่านโรงพยาบาลแต่ยังไม่ sync pivot — ใช้สายของรพ. ถ้าเป็นระดับสาย
        return $this->routeIdsFromLinkedHospital($kind, $assetId);
    }

    /**
     * @return list<int>
     */
    private function routeIdsFromLinkedHospital(string $kind, int $assetId): array
    {
        $equipmentTable = match ($kind) {
            self::KIND_SCALE => 'tb_scales',
            self::KIND_PRINTER => 'tb_printers',
            self::KIND_INVERTER => 'tb_inverters',
            self::KIND_TANK => 'tb_tank_qrcde',
            default => null,
        };
        if ($equipmentTable === null
            || ! SchemaCache::hasTable($equipmentTable)
            || ! SchemaCache::hasColumn($equipmentTable, 'hospital_id')
            || ! SchemaCache::hasTable('tb_hospital')
            || ! SchemaCache::hasTable('tb_parent_zone')
        ) {
            return [];
        }

        $hospitalId = (int) (DB::table($equipmentTable)->where('id', $assetId)->value('hospital_id') ?? 0);
        if ($hospitalId < 1) {
            return [];
        }

        $zoneId = (int) (DB::table('tb_hospital')->where('id', $hospitalId)->value('parent_zone_id') ?? 0);
        if ($zoneId < 1) {
            return [];
        }

        $zone = DB::table('tb_parent_zone')->where('id', $zoneId)->first(['id', 'parent_id', 'applies_all_regions', 'inactive']);
        if ($zone === null || (int) ($zone->inactive ?? 0) !== 0) {
            return [];
        }

        $isRoute = ((int) ($zone->parent_id ?? 0) > 0) || (bool) ($zone->applies_all_regions ?? false);
        if (! $isRoute) {
            return [];
        }

        return [(int) $zone->id];
    }

    public function validateUserCanUse(
        ?User $user,
        string $kind,
        int $assetId,
        ?string $assetLabel = null,
    ): ?string {
        if ($assetId < 1 || ! isset(self::assetConfigs()[$kind])) {
            return null;
        }

        $config = app(MobileRemoteConfigService::class);
        if ($config->allowCrossRouteEquipment()) {
            return null;
        }

        if ($user === null) {
            return null;
        }

        try {
            if ($user->bypassesMobileEmployeeScope()) {
                return null;
            }
            if ($config->shouldBypassWorkRouteScopeForUser($user)) {
                return null;
            }
        } catch (\Throwable) {
            // schema ไม่ครบ (เช่น unit test) — ไม่ข้ามกฎสายงาน
        }

        $assetRoutes = $this->assetRouteIds($kind, $assetId);
        if ($assetRoutes === []) {
            // ไม่ได้ผูกสายงาน = ใช้ได้ทุกคน
            return null;
        }

        $userRoutes = $user->workRouteIds();
        if ($userRoutes === []) {
            return $this->noUserRouteMessage($kind, $assetLabel);
        }

        if (array_intersect($assetRoutes, $userRoutes) !== []) {
            return null;
        }

        return $this->crossRouteMessage($kind, $assetLabel, $assetRoutes, $userRoutes);
    }

    /**
     * @param  list<int>  $assetRouteIds
     * @param  list<int>  $userRouteIds
     */
    private function crossRouteMessage(
        string $kind,
        ?string $assetLabel,
        array $assetRouteIds,
        array $userRouteIds,
    ): string {
        $typeLabel = self::assetConfigs()[$kind]['label'] ?? 'รายการนี้';
        $name = trim((string) $assetLabel);
        $subject = $name !== '' ? "{$typeLabel} {$name}" : $typeLabel;

        $assetNames = $this->routeLabels($assetRouteIds);
        $userNames = $this->routeLabels($userRouteIds);

        $assetText = $assetNames !== [] ? implode(', ', $assetNames) : 'สายอื่น';
        $userText = $userNames !== [] ? implode(', ', $userNames) : 'สายของคุณ';

        return "{$subject} ผูกสายงาน {$assetText} — พนักงานอยู่ {$userText} จึงใช้ข้ามสายไม่ได้";
    }

    private function noUserRouteMessage(string $kind, ?string $assetLabel): string
    {
        $typeLabel = self::assetConfigs()[$kind]['label'] ?? 'รายการนี้';
        $name = trim((string) $assetLabel);
        $subject = $name !== '' ? "{$typeLabel} {$name}" : $typeLabel;

        return "{$subject} จำกัดตามสายงาน — พนักงานยังไม่ได้ผูกสายงานในระบบ";
    }

    /**
     * @param  list<int>  $routeIds
     * @return list<string>
     */
    private function routeLabels(array $routeIds): array
    {
        if ($routeIds === [] || ! SchemaCache::hasTable('tb_parent_zone')) {
            return [];
        }

        $rows = DB::table('tb_parent_zone')
            ->whereIn('id', $routeIds)
            ->orderBy('parent_zone_code')
            ->get(['parent_zone_name', 'parent_zone_code']);

        $labels = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row->parent_zone_name ?? ''));
            $code = trim((string) ($row->parent_zone_code ?? ''));
            if ($name !== '' && $code !== '') {
                $labels[] = "{$name} ({$code})";
            } elseif ($name !== '') {
                $labels[] = $name;
            } elseif ($code !== '') {
                $labels[] = $code;
            }
        }

        return $labels;
    }
}
