<?php

namespace App\Services;

use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * Soft-reset operational placement/status after test runs so equipment is available again.
 */
class EquipmentStatusResetService
{
    public const TYPE_TANK = 'tank';

    public const TYPE_SCALE = 'scale';

    public const TYPE_PRINTER = 'printer';

    public const TYPE_INVERTER = 'inverter';

    public const TYPE_CAR = 'car';

    /**
     * @return list<string>
     */
    public static function allTypes(): array
    {
        return [
            self::TYPE_TANK,
            self::TYPE_SCALE,
            self::TYPE_PRINTER,
            self::TYPE_INVERTER,
            self::TYPE_CAR,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_TANK => 'ถังขยะ',
            self::TYPE_SCALE => 'เครื่องชั่ง',
            self::TYPE_PRINTER => 'ปริ๊นเตอร์',
            self::TYPE_INVERTER => 'อินเวอร์เตอร์',
            self::TYPE_CAR => 'รถเก็บขน',
        ];
    }

    /**
     * @param  list<string>  $types
     * @return array{
     *     counts: array<string, int>,
     *     preview: array<string, list<array<string, mixed>>>,
     *     applied: array<string, int>
     * }
     */
    public function previewOrExecute(array $types, bool $execute, int $previewLimit = 20): array
    {
        $types = array_values(array_intersect(self::allTypes(), $types));
        if ($types === []) {
            $types = self::allTypes();
        }

        $counts = [];
        $preview = [];
        $applied = [];

        foreach ($types as $type) {
            $plan = $this->planForType($type, $previewLimit);
            $counts[$type] = $plan['count'];
            $preview[$type] = $plan['preview'];
            $applied[$type] = 0;
        }

        if (! $execute) {
            return compact('counts', 'preview', 'applied');
        }

        DB::transaction(function () use ($types, &$applied): void {
            foreach ($types as $type) {
                $applied[$type] = $this->executeForType($type);
            }
        });

        return compact('counts', 'preview', 'applied');
    }

    /**
     * @return array{count: int, preview: list<array<string, mixed>>}
     */
    private function planForType(string $type, int $previewLimit): array
    {
        return match ($type) {
            self::TYPE_TANK => $this->planTanks($previewLimit),
            self::TYPE_SCALE => $this->planHospitalEquipment('tb_scales', $previewLimit),
            self::TYPE_PRINTER => $this->planHospitalEquipment('tb_printers', $previewLimit),
            self::TYPE_INVERTER => $this->planHospitalEquipment('tb_inverters', $previewLimit),
            self::TYPE_CAR => $this->planCars($previewLimit),
            default => ['count' => 0, 'preview' => []],
        };
    }

    private function executeForType(string $type): int
    {
        return match ($type) {
            self::TYPE_TANK => $this->resetTanks(),
            self::TYPE_SCALE => $this->resetHospitalEquipment('tb_scales', 'other'),
            self::TYPE_PRINTER => $this->resetHospitalEquipment('tb_printers', 'other'),
            self::TYPE_INVERTER => $this->resetHospitalEquipment('tb_inverters', 'other'),
            self::TYPE_CAR => $this->resetCars(),
            default => 0,
        };
    }

    /**
     * @return array{count: int, preview: list<array<string, mixed>>}
     */
    private function planTanks(int $previewLimit): array
    {
        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return ['count' => 0, 'preview' => []];
        }

        $assignedIds = $this->tankIdsWithHospital();
        $scanTankIds = $this->tankIdsWithActiveScan();
        $weighTankIds = $this->tankIdsWithOpenWeighLines();
        $affected = array_values(array_unique(array_merge($assignedIds, $scanTankIds, $weighTankIds)));
        sort($affected);

        $preview = [];
        if ($affected !== []) {
            $rows = DB::table('tb_tank_qrcde')
                ->whereIn('id', array_slice($affected, 0, $previewLimit))
                ->orderBy('id')
                ->get(['id', 'qrcode', 'tank_code', 'hospital_id']);

            foreach ($rows as $row) {
                $reasons = [];
                if (in_array((int) $row->id, $assignedIds, true)) {
                    $reasons[] = 'hospital_id='.$row->hospital_id;
                }
                if (in_array((int) $row->id, $scanTankIds, true)) {
                    $reasons[] = 'สแกนค้าง (car/hos/fac)';
                }
                if (in_array((int) $row->id, $weighTankIds, true)) {
                    $reasons[] = 'มีน้ำหนักค้างในรายการเปิด';
                }
                $preview[] = [
                    'id' => (int) $row->id,
                    'code' => (string) ($row->qrcode ?: $row->tank_code ?: ''),
                    'reason' => implode(', ', $reasons),
                ];
            }
        }

        return [
            'count' => count($affected),
            'preview' => $preview,
        ];
    }

    private function resetTanks(): int
    {
        $now = now();
        $affected = 0;

        if (SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            $affected += (int) DB::table('tb_tank_qrcde')
                ->whereNotNull('hospital_id')
                ->where('hospital_id', '>', 0)
                ->update([
                    'hospital_id' => null,
                    'updated_at' => $now,
                ]);
        }

        if (SchemaCache::hasTable('tb_tank_no_scan')) {
            $affected += (int) DB::table('tb_tank_no_scan')
                ->where('inactive', 0)
                ->whereIn('dt_group', ['car', 'hos', 'fac'])
                ->update([
                    'inactive' => 1,
                    'updated_at' => $now,
                ]);
        }

        if (SchemaCache::hasTable('tb_transaction_dtl') && SchemaCache::hasTable('tb_transaction')) {
            $dtlIds = DB::table('tb_transaction_dtl as d')
                ->join('tb_transaction as t', 't.id', '=', 'd.transaction_id')
                ->where('d.inactive', 0)
                ->where('t.inactive', 0)
                ->whereNull('t.completed_at')
                ->pluck('d.id');

            if ($dtlIds->isNotEmpty()) {
                $affected += (int) DB::table('tb_transaction_dtl')
                    ->whereIn('id', $dtlIds)
                    ->update([
                        'inactive' => 1,
                        'updated_at' => $now,
                    ]);
            }
        }

        return $affected;
    }

    /**
     * @return list<int>
     */
    private function tankIdsWithHospital(): array
    {
        if (! SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            return [];
        }

        return DB::table('tb_tank_qrcde')
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    private function tankIdsWithActiveScan(): array
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return [];
        }

        return DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->whereIn('dt_group', ['car', 'hos', 'fac'])
            ->where('qr_id', '>', 0)
            ->distinct()
            ->pluck('qr_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    private function tankIdsWithOpenWeighLines(): array
    {
        if (! SchemaCache::hasTable('tb_transaction_dtl') || ! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        return DB::table('tb_transaction_dtl as d')
            ->join('tb_transaction as t', 't.id', '=', 'd.transaction_id')
            ->where('d.inactive', 0)
            ->where('t.inactive', 0)
            ->whereNull('t.completed_at')
            ->where('d.qr_id', '>', 0)
            ->distinct()
            ->pluck('d.qr_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array{count: int, preview: list<array<string, mixed>>}
     */
    private function planHospitalEquipment(string $table, int $previewLimit): array
    {
        if (! SchemaCache::hasTable($table)) {
            return ['count' => 0, 'preview' => []];
        }

        $assignedIds = [];
        if (SchemaCache::hasColumn($table, 'hospital_id')) {
            $assignedIds = DB::table($table)
                ->whereNotNull('hospital_id')
                ->where('hospital_id', '>', 0)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $heldIds = $this->heldEquipmentIds($table);
        $affected = array_values(array_unique(array_merge($assignedIds, $heldIds)));
        sort($affected);

        $preview = [];
        if ($affected !== []) {
            $select = ['id'];
            foreach (['qr_code', 'hospital_id', 'brand', 'model', 'serial_number'] as $col) {
                if (SchemaCache::hasColumn($table, $col)) {
                    $select[] = $col;
                }
            }

            $rows = DB::table($table)
                ->whereIn('id', array_slice($affected, 0, $previewLimit))
                ->orderBy('id')
                ->get($select);

            foreach ($rows as $row) {
                $reasons = [];
                if (in_array((int) $row->id, $assignedIds, true)) {
                    $reasons[] = 'hospital_id='.$row->hospital_id;
                }
                if (in_array((int) $row->id, $heldIds, true)) {
                    $reasons[] = 'ถูกทีมถืออยู่ (check-in ค้าง)';
                }
                $label = trim(implode(' ', array_filter([
                    (string) ($row->brand ?? ''),
                    (string) ($row->model ?? ''),
                    (string) ($row->qr_code ?? ''),
                ])));
                $preview[] = [
                    'id' => (int) $row->id,
                    'code' => $label !== '' ? $label : '#'.$row->id,
                    'reason' => implode(', ', $reasons),
                ];
            }
        }

        return [
            'count' => count($affected),
            'preview' => $preview,
        ];
    }

    private function resetHospitalEquipment(string $table, string $checkinType): int
    {
        if (! SchemaCache::hasTable($table)) {
            return 0;
        }

        $now = now();
        $affected = 0;

        if (SchemaCache::hasColumn($table, 'hospital_id')) {
            $affected += (int) DB::table($table)
                ->whereNotNull('hospital_id')
                ->where('hospital_id', '>', 0)
                ->update([
                    'hospital_id' => null,
                    'updated_at' => $now,
                ]);
        }

        $ids = DB::table($table)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids !== [] && SchemaCache::hasTable('tb_checkin')) {
            $q = DB::table('tb_checkin')
                ->where('inactive', 0)
                ->where('checkin_type', $checkinType)
                ->whereIn('user_id', $ids);

            $affected += (int) $q->update([
                'inactive' => 1,
                'updated_at' => $now,
            ]);
        }

        foreach (['last_mobile_scan_status', 'last_mobile_location', 'last_mobile_latitude', 'last_mobile_longitude', 'last_mobile_checkin_at', 'last_mobile_checkout_at'] as $col) {
            if (SchemaCache::hasColumn($table, $col)) {
                DB::table($table)->whereNotNull($col)->update([$col => null, 'updated_at' => $now]);
            }
        }

        return $affected;
    }

    /**
     * @return list<int>
     */
    private function heldEquipmentIds(string $table): array
    {
        if (! SchemaCache::hasTable($table) || ! SchemaCache::hasTable('tb_checkin')) {
            return [];
        }

        $ids = DB::table($table)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return [];
        }

        return DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'other')
            ->whereIn('user_id', $ids)
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array{count: int, preview: list<array<string, mixed>>}
     */
    private function planCars(int $previewLimit): array
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return ['count' => 0, 'preview' => []];
        }

        $mobileIds = [];
        if (SchemaCache::hasColumn('tb_car', 'last_mobile_scan_status')) {
            $mobileIds = DB::table('tb_car')
                ->whereNotNull('last_mobile_scan_status')
                ->where('last_mobile_scan_status', '!=', '')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $heldIds = [];
        if (SchemaCache::hasTable('tb_checkin')) {
            $carIds = DB::table('tb_car')->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($carIds !== []) {
                $heldIds = DB::table('tb_checkin')
                    ->where('inactive', 0)
                    ->where('checkin_type', 'car')
                    ->whereIn('user_id', $carIds)
                    ->distinct()
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        $affected = array_values(array_unique(array_merge($mobileIds, $heldIds)));
        sort($affected);

        $preview = [];
        if ($affected !== []) {
            $rows = DB::table('tb_car')
                ->whereIn('id', array_slice($affected, 0, $previewLimit))
                ->orderBy('id')
                ->get(['id', 'car_no', 'qrcode']);

            foreach ($rows as $row) {
                $reasons = [];
                if (in_array((int) $row->id, $mobileIds, true)) {
                    $reasons[] = 'มีสถานะมือถือค้าง';
                }
                if (in_array((int) $row->id, $heldIds, true)) {
                    $reasons[] = 'check-in รถค้าง';
                }
                $preview[] = [
                    'id' => (int) $row->id,
                    'code' => (string) ($row->car_no ?: $row->qrcode ?: ''),
                    'reason' => implode(', ', $reasons),
                ];
            }
        }

        return [
            'count' => count($affected),
            'preview' => $preview,
        ];
    }

    private function resetCars(): int
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return 0;
        }

        $now = now();
        $affected = 0;
        $carIds = DB::table('tb_car')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $heldIds = [];
        if ($carIds !== [] && SchemaCache::hasTable('tb_checkin')) {
            $heldIds = DB::table('tb_checkin')
                ->where('inactive', 0)
                ->where('checkin_type', 'car')
                ->whereIn('user_id', $carIds)
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($heldIds !== []) {
                $affected += (int) DB::table('tb_checkin')
                    ->where('inactive', 0)
                    ->where('checkin_type', 'car')
                    ->whereIn('user_id', $heldIds)
                    ->update([
                        'inactive' => 1,
                        'updated_at' => $now,
                    ]);
            }
        }

        $mobileIds = [];
        if (SchemaCache::hasColumn('tb_car', 'last_mobile_scan_status')) {
            $mobileIds = DB::table('tb_car')
                ->whereNotNull('last_mobile_scan_status')
                ->where('last_mobile_scan_status', '!=', '')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $targetIds = array_values(array_unique(array_merge($heldIds, $mobileIds)));
        if ($targetIds === []) {
            return $affected;
        }

        $clear = [];
        foreach (['last_mobile_scan_status', 'last_mobile_location', 'last_mobile_latitude', 'last_mobile_longitude', 'last_mobile_checkin_at', 'last_mobile_checkout_at'] as $col) {
            if (SchemaCache::hasColumn('tb_car', $col)) {
                $clear[$col] = null;
            }
        }
        if ($clear !== []) {
            $clear['updated_at'] = $now;
            $affected += (int) DB::table('tb_car')->whereIn('id', $targetIds)->update($clear);
        }

        return $affected;
    }
}
