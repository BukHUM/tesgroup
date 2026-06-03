<?php

namespace App\Services\Mobile;

use App\Support\TransactionTankSql;
use Illuminate\Support\Facades\DB;

/**
 * Optimized queries for mobile open transaction lists (hos / fac).
 */
class MobileOpenTransactionListQuery
{
    private const DTL_AGG_SUBQUERY = '
        SELECT transaction_id,
            SUM(COALESCE(tank_waste_weight, 0)) AS sum_wg,
            COUNT(DISTINCT qr_id) AS tankhos
        FROM tb_transaction_dtl
        WHERE inactive = 0
        GROUP BY transaction_id
    ';

    private static function tankAggJoinSql(): string
    {
        return '('.TransactionTankSql::aggregateJoinSubquery().') tank_agg ON tank_agg.transaction_id = a.id';
    }

    private static function tankIdsSelect(): string
    {
        return TransactionTankSql::tankIdsSelectFromJoin('tank_agg').' AS tank_ids';
    }

    /**
     * Open hospital collection rows relevant for today (SQL pre-filter + JOIN aggregates).
     *
     * @return array<int, object>
     */
    public function fetchHospitalRows(): array
    {
        $today = now()->format('Y-m-d');
        $isoDay = (int) now()->isoWeekday();
        $dayPath = '$.days."'.$isoDay.'"';
        $enabledPath = $dayPath.'.enabled';
        $slotsPath = $dayPath.'.slots';

        $scheduleEnabledSql = "LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.collection_schedule, '{$enabledPath}')), 'false'))";
        $scheduleSlotsSql = 'COALESCE(JSON_LENGTH(JSON_EXTRACT(b.collection_schedule, \''.$slotsPath.'\')), 0)';

        $tankIdsSelect = self::tankIdsSelect();

        $sql = "
            SELECT
                a.id,
                a.doc_date,
                a.ref_no,
                a.hospital_id,
                b.hospital_name,
                b.latitude AS hospt_lat,
                b.longitude AS host_long,
                JSON_EXTRACT(b.collection_schedule, '{$dayPath}') AS collection_day_json,
                a.factory_id,
                c.shot_name AS factory_name,
                c.latitude AS fac_lat,
                c.longitude AS fac_long,
                a.waste_type_id,
                d.waste_name,
                {$tankIdsSelect},
                a.note,
                CONCAT('000000000000000', a.id) AS orderno,
                'hos' AS dt_group,
                COALESCE(td_agg.sum_wg, 0) AS sum_wg,
                c.address AS fac_address,
                a.time_in,
                a.time_out,
                a.departure_started_at,
                a.checked_in_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                a.tankcar,
                a.qty,
                b.zone_id,
                COALESCE(td_agg.tankhos, 0) AS tankhos,
                CASE
                    WHEN a.completed_at IS NOT NULL THEN 'completed'
                    WHEN a.checked_in_at IS NOT NULL THEN 'in_progress'
                    WHEN a.departure_started_at IS NOT NULL THEN 'departing'
                    ELSE 'pending'
                END AS status
            FROM tb_transaction a
            INNER JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
            LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
            LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
            LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
            LEFT JOIN (".self::DTL_AGG_SUBQUERY.') td_agg ON td_agg.transaction_id = a.id
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            AND a.hospital_id > 0
            AND DATE(a.doc_date) <= ?
            AND (
                DATE(a.doc_date) = ?
                OR (
                    DATE(a.doc_date) < ?
                    AND {$scheduleEnabledSql} IN (\'true\', \'1\')
                    AND {$scheduleSlotsSql} > 0
                )
            )
            ORDER BY a.doc_date ASC
            LIMIT 200
        ';

        return DB::select($sql, [$today, $today, $today]);
    }

    /**
     * Count open factory transactions.
     */
    public function countFactoryOpen(): int
    {
        $row = DB::selectOne('
            SELECT COUNT(*) AS c
            FROM tb_transaction a
            INNER JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            AND a.factory_id > 0
        ');

        return (int) ($row->c ?? 0);
    }

    /**
     * Open factory transactions (aggregates via JOIN, paginated).
     *
     * @return array<int, object>
     */
    public function fetchFactoryRows(int $offset = 0, int $limit = 100): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $tankIdsSelect = self::tankIdsSelect();

        $sql = "
            SELECT
                a.id,
                a.doc_date,
                a.ref_no,
                a.hospital_id,
                b.hospital_name,
                b.latitude AS hospt_lat,
                b.longitude AS host_long,
                a.factory_id,
                c.shot_name AS factory_name,
                c.latitude AS fac_lat,
                c.longitude AS fac_long,
                a.waste_type_id,
                d.waste_name,
                {$tankIdsSelect},
                a.note,
                CONCAT('000000000000000', a.id) AS orderno,
                'fac' AS dt_group,
                COALESCE(td_agg.sum_wg, 0) AS sum_wg,
                c.address AS fac_address,
                a.time_in,
                a.time_out,
                a.departure_started_at,
                a.checked_in_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                a.tankcar,
                a.qty,
                b.zone_id,
                COALESCE(td_agg.tankhos, 0) AS tankhos,
                CASE
                    WHEN a.completed_at IS NOT NULL THEN 'completed'
                    WHEN a.checked_in_at IS NOT NULL THEN 'in_progress'
                    WHEN a.departure_started_at IS NOT NULL THEN 'departing'
                    ELSE 'pending'
                END AS status
            FROM tb_transaction a
            LEFT JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
            INNER JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
            LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
            LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
            LEFT JOIN (".self::DTL_AGG_SUBQUERY.') td_agg ON td_agg.transaction_id = a.id
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            AND a.factory_id > 0
            ORDER BY a.doc_date DESC
            LIMIT '.$limit.' OFFSET '.$offset.'
        ';

        return DB::select($sql);
    }

    /**
     * @return array<int, object>
     */
    public function fetchHospitalCodes(): array
    {
        return DB::select(
            "SELECT id, hospital_code FROM tb_hospital
             WHERE inactive = 0 AND hospital_code IS NOT NULL AND hospital_code <> ''
             ORDER BY hospital_code"
        );
    }
}
