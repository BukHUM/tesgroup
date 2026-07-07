<?php

namespace App\Support;

use App\Support\SchemaCache;

/**
 * SQL expression: tank_ids จาก tb_transaction_dtl + tb_tank_qrcde (Phase 7).
 */
final class TransactionTankSql
{
    public static function coalescedTankIdsColumn(string $transactionAlias = 'a'): string
    {
        $t = $transactionAlias;

        return "NULLIF((
            SELECT GROUP_CONCAT(COALESCE(tq.qrcode, tq.tank_code) ORDER BY d.seq SEPARATOR ',')
            FROM tb_transaction_dtl d
            LEFT JOIN tb_tank_qrcde tq ON tq.id = d.qr_id AND d.qr_id > 0
            WHERE d.transaction_id = {$t}.id
              AND d.inactive = 0
              AND d.delete_at IS NULL
              AND (
                  (tq.id IS NOT NULL AND COALESCE(NULLIF(TRIM(tq.qrcode), ''), NULLIF(TRIM(tq.tank_code), '')) IS NOT NULL)
                  ".(self::legacyQrcodeOrClause()).'
              )
        ), \'\')';
    }

    /**
     * Pre-aggregated tank_ids per transaction (JOIN instead of correlated subquery).
     */
    public static function aggregateJoinSubquery(): string
    {
        return '
            SELECT d.transaction_id,
                NULLIF(GROUP_CONCAT(COALESCE(tq.qrcode, tq.tank_code) ORDER BY d.seq SEPARATOR \',\'), \'\') AS tank_ids
            FROM tb_transaction_dtl d
            LEFT JOIN tb_tank_qrcde tq ON tq.id = d.qr_id AND d.qr_id > 0
            WHERE d.inactive = 0
              AND d.delete_at IS NULL
              AND (
                  (tq.id IS NOT NULL AND COALESCE(NULLIF(TRIM(tq.qrcode), \'\'), NULLIF(TRIM(tq.tank_code), \'\')) IS NOT NULL)
                  '.(self::legacyQrcodeOrClause()).'
              )
            GROUP BY d.transaction_id
        ';
    }

    public static function tankIdsSelectFromJoin(string $aggAlias = 'tank_agg'): string
    {
        return "COALESCE({$aggAlias}.tank_ids, '')";
    }

    private static function legacyQrcodeOrClause(): string
    {
        if (SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode')) {
            return "OR (d.qrcode IS NOT NULL AND TRIM(d.qrcode) <> '')";
        }

        return '';
    }
}
