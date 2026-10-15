<?php

namespace App\Services;

use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * Pre-migration integrity checks for schema normalization (see docs/PLAN_DATABASE_SCHEMA_MIGRATION.md).
 */
class DatabaseSchemaAuditService
{
    /**
     * @return list<array{key: string, label: string, count: int, severity: string, detail: ?string}>
     */
    public function run(): array
    {
        $checks = [];

        if (SchemaCache::hasTable('tb_transaction_dtl')) {
            $checks[] = $this->orphanDetailRows('tb_transaction', 'tb_transaction_dtl', 'transaction_id');
            if (SchemaCache::hasTable('tb_transaction_archive') && SchemaCache::hasTable('tb_transaction_dtl_archive')) {
                $checks[] = $this->orphanDetailRows(
                    'tb_transaction_archive',
                    'tb_transaction_dtl_archive',
                    'transaction_id',
                    'archive_dtl'
                );
            }
            $checks[] = $this->dtlQrIdTankCoverage('tb_transaction_dtl');
        }

        if (SchemaCache::hasTable('tb_transaction_sign')) {
            $checks[] = $this->orphanDetailRows('tb_transaction', 'tb_transaction_sign', 'transaction_id', 'sign_live');
            if (SchemaCache::hasTable('tb_transaction_archive') && SchemaCache::hasTable('tb_transaction_sign_archive')) {
                $checks[] = $this->orphanDetailRows(
                    'tb_transaction_archive',
                    'tb_transaction_sign_archive',
                    'transaction_id',
                    'sign_archive'
                );
            }
        }

        if (SchemaCache::hasTable('tb_transaction')) {
            $checks[] = $this->orphanFk('tb_transaction', 'hospital_id', 'tb_hospital', 'tx_hospital');
            $checks[] = $this->orphanFk('tb_transaction', 'factory_id', 'tb_factory', 'tx_factory');
            $checks[] = $this->transactionCarIdIssues('tb_transaction');
            $checks[] = $this->orphanFk('tb_transaction', 'waste_type_id', 'tb_waste_type', 'tx_waste_type');
            if (SchemaCache::hasColumn('tb_transaction', 'tank_ids')) {
                $checks[] = $this->invalidTankIdsCsv('tb_transaction', 'tx_tank_ids');
            }
        }

        if (SchemaCache::hasTable('tb_hospital_contract')) {
            $checks[] = $this->orphanFk('tb_hospital_contract', 'hospital_id', 'tb_hospital', 'contract_hospital');
        }

        if (SchemaCache::hasTable('tb_tank_qrcde')) {
            $checks[] = $this->tankCodeQrcodeMismatch();
        }

        if (SchemaCache::hasTable('tb_user_preferences') && SchemaCache::hasTable('tb_user')) {
            $checks[] = $this->orphanFk('tb_user_preferences', 'user_id', 'tb_user', 'prefs_user');
        }

        foreach ($this->phase1ForeignKeyPresence() as $check) {
            $checks[] = $check;
        }

        return $checks;
    }

    /**
     * Confirm Phase 1 FK constraints exist (MariaDB/MySQL). Missing = warning, not orphan-block.
     *
     * @return list<array{key: string, label: string, count: int, severity: string, detail: ?string}>
     */
    private function phase1ForeignKeyPresence(): array
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return [[
                'key' => 'phase1_fk_presence',
                'label' => 'Skip: Phase 1 FK presence (non-MySQL)',
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ]];
        }

        $expected = [
            'fk_tx_dtl_transaction',
            'fk_tx_sign_transaction',
            'fk_tx_hospital',
            'fk_tx_factory',
            'fk_tx_car',
            'fk_tx_waste_type',
        ];

        $database = DB::connection()->getDatabaseName();
        $checks = [];

        foreach ($expected as $name) {
            $row = DB::selectOne(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
                [$database, $name, 'FOREIGN KEY']
            );
            $present = $row !== null;
            $checks[] = [
                'key' => 'fk_present_'.$name,
                'label' => "FK present: {$name}",
                'count' => $present ? 1 : 0,
                'severity' => $present ? 'ok' : 'warning',
                'detail' => $present ? null : 'รัน migration 2026_05_26_200001 / 200002',
            ];
        }

        return $checks;
    }

    /**
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function orphanDetailRows(
        string $parentTable,
        string $childTable,
        string $fkColumn,
        string $key = 'dtl',
    ): array {
        $sql = "
            SELECT COUNT(*) AS c
            FROM {$childTable} c
            LEFT JOIN {$parentTable} p ON p.id = c.{$fkColumn}
            WHERE p.id IS NULL
        ";

        $count = (int) DB::selectOne($sql)->c;

        return [
            'key' => "{$key}_orphan_{$childTable}",
            'label' => "Orphan {$childTable}.{$fkColumn} → {$parentTable}.id",
            'count' => $count,
            'severity' => $count > 0 ? 'error' : 'ok',
            'detail' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function orphanFk(
        string $childTable,
        string $fkColumn,
        string $parentTable,
        string $key,
    ): array {
        if (! SchemaCache::hasTable($parentTable)) {
            return [
                'key' => $key,
                'label' => "Skip: {$parentTable} missing",
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ];
        }

        $sql = "
            SELECT COUNT(*) AS c
            FROM {$childTable} t
            LEFT JOIN {$parentTable} p ON p.id = t.{$fkColumn}
            WHERE t.{$fkColumn} IS NOT NULL AND p.id IS NULL
        ";

        $count = (int) DB::selectOne($sql)->c;

        return [
            'key' => $key,
            'label' => "Orphan {$childTable}.{$fkColumn} → {$parentTable}.id",
            'count' => $count,
            'severity' => $count > 0 ? 'error' : 'ok',
            'detail' => null,
        ];
    }

    /**
     * Legacy data: qr_id มักเป็นรหัสเก่า — ตรวจความครอบคลุมผ่าน qrcode/tank_code แทน (ไม่ block FK transaction_id).
     *
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function dtlQrIdTankCoverage(string $dtlTable): array
    {
        if (! SchemaCache::hasTable('tb_tank_qrcde') || ! SchemaCache::hasColumn($dtlTable, 'qrcode')) {
            return [
                'key' => 'dtl_qr_coverage',
                'label' => 'Skip: dtl qrcode coverage',
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ];
        }

        $sql = "
            SELECT COUNT(*) AS c
            FROM {$dtlTable} d
            LEFT JOIN tb_tank_qrcde t ON t.tank_code = d.qrcode OR t.qrcode = d.qrcode
            WHERE d.qrcode IS NOT NULL AND TRIM(d.qrcode) <> ''
              AND t.id IS NULL
        ";

        $count = (int) DB::selectOne($sql)->c;

        $idMismatch = 0;
        if (SchemaCache::hasColumn($dtlTable, 'qr_id')) {
            $idMismatch = (int) DB::selectOne("
                SELECT COUNT(*) AS c
                FROM {$dtlTable} d
                INNER JOIN tb_tank_qrcde t ON t.tank_code = d.qrcode OR t.qrcode = d.qrcode
                WHERE d.qr_id IS NOT NULL AND d.qr_id <> 0 AND d.qr_id <> t.id
            ")->c;
        }

        $detail = $idMismatch > 0 ? "qr_id≠tank.id แต่ qrcode ตรง: {$idMismatch} แถว (legacy)" : null;

        return [
            'key' => 'dtl_qr_coverage',
            'label' => "{$dtlTable}.qrcode ไม่พบใน tb_tank_qrcde (Phase 3 จะ backfill)",
            'count' => $count,
            'severity' => $count > 0 ? 'warning' : 'ok',
            'detail' => $detail,
        ];
    }

    /**
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function transactionCarIdIssues(string $txTable): array
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return [
                'key' => 'tx_car',
                'label' => 'Skip: tb_car',
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ];
        }

        $zero = (int) DB::table($txTable)->where('car_id', 0)->count();
        $orphanPositive = (int) DB::selectOne("
            SELECT COUNT(*) AS c FROM {$txTable} t
            LEFT JOIN tb_car c ON c.id = t.car_id
            WHERE t.car_id > 0 AND c.id IS NULL
        ")->c;

        if ($orphanPositive > 0) {
            return [
                'key' => 'tx_car',
                'label' => "Orphan {$txTable}.car_id (>0) → tb_car.id",
                'count' => $orphanPositive,
                'severity' => 'error',
                'detail' => null,
            ];
        }

        return [
            'key' => 'tx_car',
            'label' => "{$txTable}.car_id = 0 (แก้ก่อน FK ด้วย migration sentinel)",
            'count' => $zero,
            'severity' => $zero > 0 ? 'warning' : 'ok',
            'detail' => $zero > 0 ? 'รัน migration fix car_id zero' : null,
        ];
    }

    /**
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function invalidTankIdsCsv(string $txTable, string $key): array
    {
        if (! SchemaCache::hasColumn($txTable, 'tank_ids') || ! SchemaCache::hasTable('tb_tank_qrcde')) {
            return [
                'key' => $key,
                'label' => 'Skip: tank_ids',
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ];
        }

        $rows = DB::table($txTable)
            ->whereNotNull('tank_ids')
            ->where('tank_ids', '!=', '')
            ->select('id', 'tank_ids')
            ->get();

        $invalid = 0;
        $samples = [];

        $skipTokens = ['null', 'NULL', '.00', ''];

        foreach ($rows as $row) {
            $parts = array_filter(array_map('trim', explode(',', (string) $row->tank_ids)));
            foreach ($parts as $part) {
                if ($part === '' || in_array($part, $skipTokens, true)) {
                    continue;
                }
                $exists = DB::table('tb_tank_qrcde')
                    ->where(function ($q) use ($part) {
                        $q->where('id', $part)
                            ->orWhere('tank_code', $part)
                            ->orWhere('qrcode', $part);
                    })
                    ->exists();
                if (! $exists) {
                    $invalid++;
                    if (count($samples) < 5) {
                        $samples[] = "tx#{$row->id}: {$part}";
                    }
                }
            }
        }

        return [
            'key' => $key,
            'label' => "Invalid token in {$txTable}.tank_ids (not id/code/qrcode)",
            'count' => $invalid,
            'severity' => $invalid > 0 ? 'warning' : 'ok',
            'detail' => $samples !== [] ? implode('; ', $samples) : null,
        ];
    }

    /**
     * @return array{key: string, label: string, count: int, severity: string, detail: ?string}
     */
    private function tankCodeQrcodeMismatch(): array
    {
        if (! SchemaCache::hasColumn('tb_tank_qrcde', 'tank_code') || ! SchemaCache::hasColumn('tb_tank_qrcde', 'qrcode')) {
            return [
                'key' => 'tank_code_qrcode',
                'label' => 'Skip: tank columns',
                'count' => 0,
                'severity' => 'skip',
                'detail' => null,
            ];
        }

        $count = (int) DB::table('tb_tank_qrcde')
            ->whereNotNull('tank_code')
            ->whereNotNull('qrcode')
            ->where('tank_code', '!=', '')
            ->where('qrcode', '!=', '')
            ->whereColumn('tank_code', '!=', 'qrcode')
            ->count();

        return [
            'key' => 'tank_code_qrcode',
            'label' => 'tb_tank_qrcde tank_code ≠ qrcode',
            'count' => $count,
            'severity' => $count > 0 ? 'warning' : 'ok',
            'detail' => null,
        ];
    }

    public function hasBlockingIssues(array $checks): bool
    {
        foreach ($checks as $check) {
            if ($check['severity'] !== 'error' || $check['count'] <= 0) {
                continue;
            }
            // car_id=0 แก้ได้ด้วย migration — ไม่ถือเป็น hard block สำหรับ FK อื่น
            if ($check['key'] === 'tx_car') {
                continue;
            }

            return true;
        }

        return false;
    }
}
