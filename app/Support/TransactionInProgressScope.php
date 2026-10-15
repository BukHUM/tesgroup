<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * งานที่คนขับเริ่มลงมือแล้ว — ออกเดินทาง / เช็คอินหน้างาน / เช็คเอาท์จาก รพ.
 *
 * งานย้อนหลังที่เริ่มลงมือแล้วไม่ใช่「เก็บขนค้าง」อีก เพราะคนขับกำลังทำอยู่
 * ต้องไปนับใน「กำลังดำเนินการ」แทน — ดู docs/MOBILE_COLLECTION_STATUS.md
 */
final class TransactionInProgressScope
{
    /** @var list<string> */
    private const ACTIVITY_COLUMNS = [
        'departure_started_at',
        'checked_in_at',
        'hospital_checked_out_at',
    ];

    /**
     * SQL fragment — จริงเมื่อมีกิจกรรมของคนขับแล้ว ('0' เมื่อไม่มีคอลัมน์เวลาเลย)
     *
     * ใช้รูป `IS NOT NULL` ทั้งหมดเพื่อให้ผลลัพธ์เป็น TRUE/FALSE เสมอ ไม่มี NULL
     * มิฉะนั้น `NOT (...)` จะกลายเป็น NULL แล้วตัดแถวที่ยังไม่เริ่มออกไปด้วย
     */
    public static function sql(string $transactionAlias = 'tb_transaction'): string
    {
        $checks = [];
        foreach (self::ACTIVITY_COLUMNS as $column) {
            if (SchemaCache::hasColumn('tb_transaction', $column)) {
                $col = $transactionAlias.'.'.$column;
                // กันค่าว่าง / วันที่ศูนย์ ที่ IS NOT NULL แต่ยังไม่ใช่การเริ่มงานจริง
                $checks[] = "({$col} IS NOT NULL AND TRIM({$col}) <> '' AND {$col} <> '0000-00-00 00:00:00')";
            }
        }

        if ($checks === []) {
            return '0';
        }

        return '('.implode(' OR ', $checks).')';
    }

    /**
     * คงเฉพาะงานที่ยังไม่เริ่มลงมือ — ใช้กับสถิติงานค้าง
     */
    public static function excludeStarted(Builder $query, string $transactionAlias = 'tb_transaction'): Builder
    {
        return $query->whereRaw('NOT ('.self::sql($transactionAlias).')');
    }

    /**
     * เช็คจากแถวที่ดึงมาแล้ว (list builder) — ต้องให้ผลตรงกับ sql()
     *
     * @param  array<string, mixed>|object  $row
     */
    public static function hasStarted(array|object $row): bool
    {
        $data = is_object($row) ? (array) $row : $row;

        foreach (self::ACTIVITY_COLUMNS as $column) {
            $value = $data[$column] ?? null;
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }
}
