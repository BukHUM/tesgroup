<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * งานที่คนขับชั่งทั้งคันเสร็จแล้ว (tare / รออนุมัติ / อนุมัติ / ปิดงาน)
 *
 * completed_at ถูกเซ็ตหลังโรงกำจัดอนุมัติ — ระหว่างรออนุมัติงานของคนขับเสร็จแล้ว
 * สถิติฝั่งคนขับทุกตัวต้องใช้นิยามเดียวกัน ไม่ใช่ดูแค่ completed_at
 */
final class DriverWeighCompleteScope
{
    /** @var list<string> */
    private const DONE_STATUSES = [
        FactoryVisitStatus::TARE_WEIGHED,
        FactoryVisitStatus::PENDING_APPROVAL,
        FactoryVisitStatus::APPROVED,
        FactoryVisitStatus::CLOSED,
    ];

    /**
     * SQL fragment — จริงเมื่อคนขับชั่งทั้งคันเสร็จแล้ว ('0' เมื่อยังไม่มีตารางโรงกำจัด)
     */
    public static function sql(string $transactionAlias = 'tb_transaction'): string
    {
        if (
            ! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            return '0';
        }

        $statuses = implode(',', array_map(
            static fn (string $s): string => "'".$s."'",
            self::DONE_STATUSES,
        ));

        return "EXISTS (
            SELECT 1
            FROM tb_factory_visit_transaction fvt_stats
            INNER JOIN tb_factory_visit fv_stats
                ON fv_stats.id = fvt_stats.factory_visit_id
                AND fv_stats.inactive = 0
            WHERE fvt_stats.transaction_id = {$transactionAlias}.id
              AND (
                fv_stats.tare_weight_kg IS NOT NULL
                OR fv_stats.status IN ({$statuses})
              )
        )";
    }

    /**
     * ตัดงานที่คนขับทำเสร็จแล้วออกจากผลลัพธ์
     */
    public static function excludeCompleted(Builder $query, string $transactionAlias = 'tb_transaction'): Builder
    {
        return $query->whereRaw('NOT ('.self::sql($transactionAlias).')');
    }
}
