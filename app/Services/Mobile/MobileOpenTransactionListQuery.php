<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Support\DriverWeighCompleteScope;
use App\Support\FactoryVisitWeighing;
use App\Support\SchemaCache;
use App\Support\TransactionBacklogScope;
use App\Support\TransactionCollectionMode;
use App\Support\TransactionInProgressScope;
use App\Support\TransactionTankSql;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Optimized queries for mobile open transaction lists (hos / fac).
 */
class MobileOpenTransactionListQuery
{
    /**
     * รายการที่จบขาเก็บที่ศูนย์พักแล้วต้องหายจากลิสต์เก็บของคนขับ
     */
    private function sqlExcludeHubReceived(): string
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'hub_received_at')) {
            return '';
        }

        return ' AND a.hub_received_at IS NULL';
    }

    /**
     * พนักงานทั่วไป: กรองตามคนขับ/ลูกทีม — ยกเว้น Admin, โหมดทดสอบ「ทุกสายงาน」, และเจ้าหน้าที่โรงกำจัด
     * (เจ้าหน้าที่โรงดู/จัดการงานค้างตามสายงานที่ผูก — ไม่ใช่รายการที่ตัวเองเป็นคนขับ)
     */
    public static function appliesEmployeePersonnelScope(User $user): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return false;
        }

        if (app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return false;
        }

        return ! app(MobileRemoteConfigService::class)->shouldBypassWorkRouteScopeForUser($user);
    }

    /**
     * เจ้าหน้าที่โรงกำจัด — กรองรายการเก็บขนตามสายงานที่ผูกกับบัญชี
     */
    public static function appliesWorkRouteListScope(User $user): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return false;
        }

        if (app(MobileRemoteConfigService::class)->shouldBypassWorkRouteScopeForUser($user)) {
            return false;
        }

        return app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user);
    }

    /** ให้สถิติกับ list ใช้ รพ. active เหมือนกัน (list JOIN tb_hospital.inactive=0) */
    public static function constrainActiveHospital(Builder $query, string $txAlias = 'a'): Builder
    {
        return $query->whereExists(function (Builder $sub) use ($txAlias): void {
            $sub->selectRaw('1')
                ->from('tb_hospital as h')
                ->whereColumn('h.id', $txAlias.'.hospital_id')
                ->where('h.inactive', 0);
        });
    }

    /** กรองตามสายงานที่ผูกกับผู้ใช้ (เจ้าหน้าที่โรงกำจัด) */
    public static function constrainWorkRouteForUser(Builder $query, User $user, string $txAlias = 'a'): void
    {
        $routeIds = $user->workRouteIds();
        if ($routeIds === []) {
            return;
        }

        $query->whereIn($txAlias.'.route_parent_zone_id', $routeIds);
    }

    /** Open rows cap (employee scope + schedule SQL reduce rows before PHP). */
    private const HOSPITAL_OPEN_LIMIT = 350;

    /**
     * งานค้างที่มีตารางเก็บวันนี้ — ใช้เรียงให้เข้า LIMIT ก่อนงานค้างทั่วไป (สอดคล้อง countHospitalScheduledDueForUser).
     */
    private function sqlHospitalScheduledDuePriority(string $txAlias = 'a', string $hospitalAlias = 'b'): string
    {
        $isoDay = (int) now()->isoWeekday();
        $dayPath = '$.days."'.$isoDay.'"';
        $enabledPath = $dayPath.'.enabled';
        $slotsPath = $dayPath.'.slots';
        $enabledSql = "LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT({$hospitalAlias}.collection_schedule, '{$enabledPath}')), 'false'))";
        $slotsSql = "COALESCE(JSON_LENGTH(JSON_EXTRACT({$hospitalAlias}.collection_schedule, '{$slotsPath}')), 0)";

        return '(DATE('.$txAlias.'.doc_date) < ? AND '.$enabledSql." IN ('true', '1') AND ".$slotsSql.' > 0)';
    }

    /** Completed-today rows cap for hub filter UI. */
    private const HOSPITAL_COMPLETED_TODAY_LIMIT = 100;

    private const DTL_AGG_SUBQUERY = '
        SELECT transaction_id,
            SUM(COALESCE(tank_waste_weight, 0)) AS sum_wg
        FROM tb_transaction_dtl
        WHERE inactive = 0
        GROUP BY transaction_id
    ';

    /** ถังที่สแกนลงโรงพยาบาล (หน้านำถังลง) */
    private const HOS_DROP_AGG_SUBQUERY = '
        SELECT tn_id AS transaction_id,
            COUNT(*) AS tank_hos_drop
        FROM tb_tank_no_scan
        WHERE inactive = 0 AND dt_group = \'hos\'
        GROUP BY tn_id
    ';

    /** ถังที่สแกนลงศูนย์กำจัด */
    private const FAC_DROP_AGG_SUBQUERY = '
        SELECT tn_id AS transaction_id,
            COUNT(*) AS tank_fac_drop
        FROM tb_tank_no_scan
        WHERE inactive = 0 AND dt_group = \'fac\'
        GROUP BY tn_id
    ';

    /** ถังบนรถ (เช็คอินเตรียมงาน) — ใช้เป็นจำนวนเป้าหมายเมื่อ transaction.qty = 0 */
    private const CAR_BIN_AGG_SUBQUERY = '
        SELECT group_id AS car_id,
            COUNT(*) AS truck_bin_count
        FROM tb_tank_no_scan
        WHERE inactive = 0 AND dt_group = \'car\'
        GROUP BY group_id
    ';

    private static function tankAggJoinSql(): string
    {
        return '('.TransactionTankSql::aggregateJoinSubquery().') tank_agg ON tank_agg.transaction_id = a.id';
    }

    private static function tankIdsSelect(): string
    {
        return TransactionTankSql::tankIdsSelectFromJoin('tank_agg').' AS tank_ids';
    }

    private static function tripNoSelectSql(): string
    {
        return SchemaCache::hasColumn('tb_transaction', 'trip_no')
            ? 'COALESCE(a.trip_no, 1) AS trip_no'
            : '1 AS trip_no';
    }

    /**
     * Open hospital collection rows relevant for today (SQL pre-filter + JOIN aggregates).
     * When [$user] is set, rows are limited to that employee (or all for Admin).
     *
     * @return array<int, object>
     */
    public function fetchHospitalRows(?User $user = null): array
    {
        $today = now()->format('Y-m-d');
        $isoDay = (int) now()->isoWeekday();
        $dayPath = '$.days."'.$isoDay.'"';

        $tankIdsSelect = self::tankIdsSelect();
        $tripNoSelect = self::tripNoSelectSql();

        $sql = "
            SELECT
                a.id,
                a.driver_id,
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
                a.hospital_checked_out_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                {$tripNoSelect},
                a.tankcar,
                COALESCE(a.qty, 0) AS transaction_qty,
                CASE
                    WHEN COALESCE(a.qty, 0) > 0 THEN a.qty
                    WHEN COALESCE(car_bins.truck_bin_count, 0) > 0 THEN car_bins.truck_bin_count
                    ELSE COALESCE(hos_drop.tank_hos_drop, 0)
                END AS qty,
                b.zone_id,
                COALESCE(hos_drop.tank_hos_drop, 0) AS tankhos,
                CASE
                    WHEN a.completed_at IS NOT NULL THEN 'completed'
                    WHEN a.hospital_checked_out_at IS NOT NULL THEN 'en_route_factory'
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
            LEFT JOIN ('.self::HOS_DROP_AGG_SUBQUERY.') hos_drop ON hos_drop.transaction_id = a.id
            LEFT JOIN ('.self::CAR_BIN_AGG_SUBQUERY.') car_bins ON car_bins.car_id = a.car_id AND a.car_id > 0
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            '.$this->sqlExcludeHubReceived().'
            AND a.hospital_id > 0
            AND DATE(a.doc_date) <= ?
            ORDER BY (DATE(a.doc_date) = ?) DESC,
                (a.departure_started_at IS NOT NULL
                    OR a.checked_in_at IS NOT NULL
                    OR a.hospital_checked_out_at IS NOT NULL) DESC,
                '.$this->sqlHospitalScheduledDuePriority().' DESC,
                a.doc_date ASC
            LIMIT '.self::HOSPITAL_OPEN_LIMIT.'
        ';

        if ($user !== null && self::appliesEmployeePersonnelScope($user)) {
            [$sql, $bindings] = $this->appendHospitalEmployeeScope(
                $sql,
                [$today],
                [$today, $today],
                $user,
                'ORDER BY (DATE(a.doc_date) = ?)',
            );
        } elseif ($user !== null && self::appliesWorkRouteListScope($user)) {
            [$sql, $bindings] = $this->appendHospitalWorkRouteScope(
                $sql,
                [$today],
                [$today, $today],
                $user,
                'ORDER BY (DATE(a.doc_date) = ?)',
            );
        } else {
            $bindings = [$today, $today, $today];
        }

        $openRows = DB::select($sql, $bindings);
        $completedTodayRows = $this->selectHospitalCompletedTodayRows($today, $tankIdsSelect, $dayPath, $user);

        $byId = [];
        foreach (array_merge($openRows, $completedTodayRows) as $row) {
            $byId[(int) ($row->id ?? 0)] = $row;
        }

        return array_values($byId);
    }

    /**
     * Inject employee scope before ORDER BY. Bindings must be split: placeholders in the
     * main SQL before the IN clause first, then scope subquery, then any after (e.g. ORDER BY).
     *
     * @param  array<int, mixed>  $bindingsBeforeIn
     * @param  array<int, mixed>  $bindingsAfterIn
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function appendHospitalEmployeeScope(
        string $sql,
        array $bindingsBeforeIn,
        array $bindingsAfterIn,
        User $user,
        string $insertBeforeOrderBy,
    ): array {
        $today = now()->format('Y-m-d');

        /** @var Builder $allowed */
        $allowed = DB::table('tb_transaction as scope_tx')
            ->select('scope_tx.id')
            ->where('scope_tx.inactive', 0)
            ->where('scope_tx.hospital_id', '>', 0)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('scope_tx.completed_at')
                    ->orWhere(function (Builder $q2) use ($today): void {
                        $q2->whereDate('scope_tx.doc_date', $today)
                            ->whereNotNull('scope_tx.completed_at');
                    });
            });
        MobileEmployeeTransactionScope::constrainForUser($allowed, $user, 'scope_tx');

        $scopeSql = ' AND a.id IN ('.$allowed->toSql().')';
        $insertAt = stripos($sql, $insertBeforeOrderBy);
        if ($insertAt === false) {
            $sql .= $scopeSql;
        } else {
            $sql = substr($sql, 0, $insertAt).$scopeSql."\n            ".substr($sql, $insertAt);
        }

        return [
            $sql,
            array_merge($bindingsBeforeIn, $allowed->getBindings(), $bindingsAfterIn),
        ];
    }

    /**
     * Inject work-route scope before ORDER BY (factory ops).
     *
     * @param  array<int, mixed>  $bindingsBeforeIn
     * @param  array<int, mixed>  $bindingsAfterIn
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function appendHospitalWorkRouteScope(
        string $sql,
        array $bindingsBeforeIn,
        array $bindingsAfterIn,
        User $user,
        string $insertBeforeOrderBy,
    ): array {
        $routeIds = $user->workRouteIds();
        if ($routeIds === []) {
            return [$sql, array_merge($bindingsBeforeIn, $bindingsAfterIn)];
        }

        $placeholders = implode(',', array_fill(0, count($routeIds), '?'));
        $scopeSql = ' AND a.route_parent_zone_id IN ('.$placeholders.')';
        $insertAt = stripos($sql, $insertBeforeOrderBy);
        if ($insertAt === false) {
            $sql .= $scopeSql;
        } else {
            $sql = substr($sql, 0, $insertAt).$scopeSql."\n            ".substr($sql, $insertAt);
        }

        return [
            $sql,
            array_merge($bindingsBeforeIn, $routeIds, $bindingsAfterIn),
        ];
    }

    /**
     * รายการวันนี้ที่รับที่โรงกำจัดแล้ว — ให้กรอง「เสร็จสิ้น」บนแอปเห็นรายการ
     *
     * @return array<int, object>
     */
    private function selectHospitalCompletedTodayRows(
        string $today,
        string $tankIdsSelect,
        string $dayPath,
        ?User $user = null,
    ): array {
        $tripNoSelect = self::tripNoSelectSql();
        $sql = "
            SELECT
                a.id,
                a.driver_id,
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
                a.hospital_checked_out_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                {$tripNoSelect},
                a.tankcar,
                COALESCE(a.qty, 0) AS transaction_qty,
                CASE
                    WHEN COALESCE(a.qty, 0) > 0 THEN a.qty
                    WHEN COALESCE(car_bins.truck_bin_count, 0) > 0 THEN car_bins.truck_bin_count
                    ELSE COALESCE(hos_drop.tank_hos_drop, 0)
                END AS qty,
                b.zone_id,
                COALESCE(hos_drop.tank_hos_drop, 0) AS tankhos,
                'completed' AS status
            FROM tb_transaction a
            INNER JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
            LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
            LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
            LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
            LEFT JOIN (".self::DTL_AGG_SUBQUERY.') td_agg ON td_agg.transaction_id = a.id
            LEFT JOIN ('.self::HOS_DROP_AGG_SUBQUERY.') hos_drop ON hos_drop.transaction_id = a.id
            LEFT JOIN ('.self::CAR_BIN_AGG_SUBQUERY.') car_bins ON car_bins.car_id = a.car_id AND a.car_id > 0
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.hospital_id > 0
            AND DATE(a.doc_date) = ?
            AND a.completed_at IS NOT NULL
            ORDER BY a.completed_at DESC
            LIMIT '.self::HOSPITAL_COMPLETED_TODAY_LIMIT.'
        ';

        if ($user !== null && self::appliesEmployeePersonnelScope($user)) {
            [$sql, $bindings] = $this->appendHospitalEmployeeScope(
                $sql,
                [$today],
                [],
                $user,
                'ORDER BY a.completed_at',
            );
        } elseif ($user !== null && self::appliesWorkRouteListScope($user)) {
            [$sql, $bindings] = $this->appendHospitalWorkRouteScope(
                $sql,
                [$today],
                [],
                $user,
                'ORDER BY a.completed_at',
            );
        } else {
            $bindings = [$today];
        }

        return DB::select($sql, $bindings);
    }

    /**
     * คงเฉพาะรายการที่พนักงานมีสิทธิ์เห็น — สอดคล้อง gethomecollectionstats.
     *
     * @param  array<int, object>  $rows
     * @return array<int, object>
     */
    public function filterRowsForEmployee(array $rows, ?User $user): array
    {
        if ($user === null) {
            return [];
        }
        if (self::appliesWorkRouteListScope($user)) {
            $routeIds = $user->workRouteIds();
            if ($routeIds === []) {
                return $rows;
            }

            $idSet = [];
            foreach (
                DB::table('tb_transaction as a')
                    ->where('a.inactive', 0)
                    ->where('a.hospital_id', '>', 0)
                    ->whereIn('a.route_parent_zone_id', $routeIds)
                    ->pluck('a.id') as $id
            ) {
                $idSet[(int) $id] = true;
            }

            return array_values(array_filter(
                $rows,
                static fn ($row) => isset($idSet[(int) ($row->id ?? 0)])
            ));
        }
        if (! self::appliesEmployeePersonnelScope($user)) {
            return $rows;
        }

        $today = now()->format('Y-m-d');

        /** @var Builder $allowed */
        $allowed = DB::table('tb_transaction as a')
            ->select('a.id')
            ->where('a.inactive', 0)
            ->where('a.hospital_id', '>', 0)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('a.completed_at')
                    ->orWhere(function (Builder $q2) use ($today): void {
                        $q2->whereDate('a.doc_date', $today)
                            ->whereNotNull('a.completed_at');
                    });
            });
        MobileEmployeeTransactionScope::constrainForUser($allowed, $user, 'a');

        $idSet = [];
        foreach ($allowed->pluck('id') as $id) {
            $idSet[(int) $id] = true;
        }

        return array_values(array_filter(
            $rows,
            static fn ($row) => isset($idSet[(int) ($row->id ?? 0)])
        ));
    }

    /**
     * ต้องเข้าตามกำหนด — doc_date ก่อนวันนี้ + มีตารางเก็บวันนี้ (list_group scheduled).
     */
    public function countHospitalScheduledDueForUser(User $user): int
    {
        return (int) $this->hospitalScheduledDueQuery($user)->count();
    }

    /**
     * @return Builder query for「ต้องเข้าตามกำหนด」— แยกไว้ให้ทดสอบ SQL ได้
     */
    public function hospitalScheduledDueQuery(User $user): Builder
    {
        $today = now()->format('Y-m-d');
        $isoDay = (int) now()->isoWeekday();
        $dayPath = '$.days."'.$isoDay.'"';
        $enabledPath = $dayPath.'.enabled';
        $slotsPath = $dayPath.'.slots';
        $scheduleEnabledSql = "LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(b.collection_schedule, '{$enabledPath}')), 'false'))";
        $scheduleSlotsSql = 'COALESCE(JSON_LENGTH(JSON_EXTRACT(b.collection_schedule, \''.$slotsPath.'\')), 0)';

        /** @var Builder $query */
        $query = DB::table('tb_transaction as a')
            ->join('tb_hospital as b', function ($join): void {
                $join->on('a.hospital_id', '=', 'b.id')
                    ->where('b.inactive', 0);
            })
            ->where('a.inactive', 0)
            ->whereNull('a.completed_at')
            ->where('a.hospital_id', '>', 0)
            ->whereDate('a.doc_date', '<', $today)
            ->whereRaw("{$scheduleEnabledSql} IN ('true', '1')")
            ->whereRaw("{$scheduleSlotsSql} > 0");
        if (SchemaCache::hasColumn('tb_transaction', 'backlog_resolved_at')) {
            $query->whereNull('a.backlog_resolved_at');
        }
        DriverWeighCompleteScope::excludeCompleted($query, 'a');
        TransactionInProgressScope::excludeStarted($query, 'a');

        if (self::appliesEmployeePersonnelScope($user)) {
            MobileEmployeeTransactionScope::constrainForUser($query, $user, 'a');
        } elseif (self::appliesWorkRouteListScope($user)) {
            self::constrainWorkRouteForUser($query, $user, 'a');
        }

        return $query;
    }

    /**
     * รายการเก็บขนค้าง — งานเปิดทั้งหมดที่ doc_date ก่อนวันนี้ (ไม่รวมวันปัจจุบัน).
     */
    public function countHospitalPastPendingForUser(User $user): int
    {
        $today = now()->format('Y-m-d');

        /** @var Builder $query */
        $query = DB::table('tb_transaction as a');
        TransactionBacklogScope::applyPastBacklogConstraints($query, $today, 'a');
        DriverWeighCompleteScope::excludeCompleted($query, 'a');
        TransactionInProgressScope::excludeStarted($query, 'a');

        self::constrainActiveHospital($query, 'a');
        if (self::appliesEmployeePersonnelScope($user)) {
            MobileEmployeeTransactionScope::constrainForUser($query, $user, 'a');
        } elseif (self::appliesWorkRouteListScope($user)) {
            self::constrainWorkRouteForUser($query, $user, 'a');
        }

        return (int) $query->count();
    }

    /** @deprecated use countHospitalScheduledDueForUser */
    public function countHospitalPendingBacklogForUser(User $user): int
    {
        return $this->countHospitalScheduledDueForUser($user);
    }

    private const FACTORY_OPEN_LIMIT = 500;

    /**
     * All open factory rows for built-list cache (no per-request pagination).
     *
     * @return array<int, object>
     *
     * @deprecated use fetchAllFactoryRowsForUser for mobile driver list
     */
    public function fetchAllFactoryOpenRows(): array
    {
        return $this->fetchFactoryRows(0, self::FACTORY_OPEN_LIMIT);
    }

    /**
     * Factory delivery rows for the signed-in driver (checked out from hospital, not completed).
     *
     * @return array<int, object>
     */
    public function fetchAllFactoryRowsForUser(User $user): array
    {
        return $this->fetchFactoryRowsForUser($user, 0, self::FACTORY_OPEN_LIMIT);
    }

    /**
     * @return array<int, object>
     */
    public function fetchFactoryRowsForUser(User $user, int $offset = 0, int $limit = 100): array
    {
        $limit = max(1, min(self::FACTORY_OPEN_LIMIT, $limit));
        $offset = max(0, $offset);
        $today = now()->format('Y-m-d');
        $tankIdsSelect = self::tankIdsSelect();
        $tripNoSelect = self::tripNoSelectSql();

        $sql = "
            SELECT
                a.id,
                a.driver_id,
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
                a.hospital_checked_out_at,
                a.factory_checked_in_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                {$tripNoSelect},
                a.tankcar,
                COALESCE(a.qty, 0) AS transaction_qty,
                a.qty,
                b.zone_id,
                COALESCE(fac_drop.tank_fac_drop, 0) AS tankhos,
                CASE
                    WHEN a.completed_at IS NOT NULL THEN 'completed'
                    WHEN a.hospital_checked_out_at IS NOT NULL THEN 'en_route_factory'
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
            LEFT JOIN ('.self::FAC_DROP_AGG_SUBQUERY.') fac_drop ON fac_drop.transaction_id = a.id
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            '.$this->sqlExcludeHubReceived().'
            AND a.factory_id > 0
            AND a.hospital_checked_out_at IS NOT NULL
            AND DATE(a.doc_date) <= ?
        ';

        $bindings = [$today];

        if (self::appliesEmployeePersonnelScope($user)) {
            [$sql, $bindings] = $this->appendFactoryEmployeeScope(
                $sql,
                $bindings,
                $user,
                'ORDER BY a.doc_date',
            );
        }

        $sql .= "
            ORDER BY a.doc_date DESC, a.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

        return DB::select($sql, $bindings);
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<string, mixed>
     */
    public function buildTruckLoadSummaryForUser(User $user, array $rows, ?int $preferCarId = null): array
    {
        $carId = 0;
        $carNo = '';
        $preferCarId = $preferCarId !== null && $preferCarId > 0 ? $preferCarId : null;

        if ($preferCarId !== null) {
            foreach ($rows as $row) {
                if ((int) ($row->car_id ?? 0) !== $preferCarId) {
                    continue;
                }
                $carId = $preferCarId;
                $carNo = trim((string) ($row->car_no ?? ''));
                break;
            }
            if ($carId <= 0) {
                $carId = $preferCarId;
                $carNo = trim((string) (DB::table('tb_car')->where('id', $carId)->value('car_no') ?? ''));
            }
        }

        if ($carId <= 0) {
            // Demo/admin lists mix cars — pick the car with the most open factory stops.
            $counts = [];
            $carNos = [];
            foreach ($rows as $row) {
                $cid = (int) ($row->car_id ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $counts[$cid] = ($counts[$cid] ?? 0) + 1;
                if (! isset($carNos[$cid])) {
                    $carNos[$cid] = trim((string) ($row->car_no ?? ''));
                }
            }
            if ($counts !== []) {
                arsort($counts);
                $carId = (int) array_key_first($counts);
                $carNo = $carNos[$carId] ?? '';
            }
        }

        if ($carId <= 0 && self::appliesEmployeePersonnelScope($user)) {
            $fallback = DB::table('tb_transaction')
                ->where('inactive', 0)
                ->whereNotNull('hospital_checked_out_at')
                ->whereNull('completed_at')
                ->where('factory_id', '>', 0)
                ->where('car_id', '>', 0)
                ->whereDate('doc_date', '<=', now()->format('Y-m-d'));
            MobileEmployeeTransactionScope::constrainForUser($fallback, $user);
            $latest = $fallback->orderByDesc('hospital_checked_out_at')->first(['car_id']);
            if ($latest !== null) {
                $carId = (int) ($latest->car_id ?? 0);
                if ($carId > 0) {
                    $carNo = trim((string) (DB::table('tb_car')->where('id', $carId)->value('car_no') ?? ''));
                }
            }
        }

        $binCount = 0;
        if ($carId > 0) {
            $binCount = (int) DB::table('tb_tank_no_scan')
                ->where('inactive', 0)
                ->where('dt_group', 'car')
                ->where('group_id', $carId)
                ->count();
        }

        $txnIds = [];
        $bagCount = 0;
        $tankPlanned = 0;
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id <= 0) {
                continue;
            }
            // รวมน้ำหนักเฉพาะรายการของรถคันเดียวกับสรุป (อย่ารวมข้ามคันในรายการ Demo/admin)
            if ($carId > 0 && (int) ($row->car_id ?? 0) !== $carId) {
                continue;
            }
            $txnIds[] = $id;

            $tankcar = is_string($row->tankcar ?? null) ? $row->tankcar : null;
            $plannedQty = (int) ($row->transaction_qty ?? 0);
            if ($plannedQty <= 0) {
                // FAC list historically exposed only a.qty
                $plannedQty = (int) ($row->qty ?? 0);
            }
            if (TransactionCollectionMode::isBagOnly($tankcar)) {
                $bags = max(0, $plannedQty);
                if ($bags <= 0 && (float) ($row->sum_wg ?? 0) > 0) {
                    $bags = 1;
                }
                $bagCount += $bags;
            } elseif ($plannedQty > 0) {
                $tankPlanned += $plannedQty;
            } elseif ((float) ($row->sum_wg ?? 0) > 0) {
                // มีน้ำหนักบนรถแต่ไม่มีจำนวนถัง/ถุง — นับเป็น 1 ชิ้นบรรทุกแบบถุง
                $bagCount += 1;
            }
        }

        // ไม่มีสแกนขึ้นรถ แต่มีเป้าถังในรายการ — ใช้นับชั่วคราวให้สรุปไม่ว่าง
        if ($binCount <= 0 && $tankPlanned > 0) {
            $binCount = $tankPlanned;
        }

        $wasteKg = 0.0;
        $tankKg = 0.0;
        if ($txnIds !== []) {
            $sums = DB::table('tb_transaction_dtl')
                ->whereIn('transaction_id', $txnIds)
                ->where('inactive', 0)
                ->selectRaw('COALESCE(SUM(waste_weight), 0) AS waste_kg, COALESCE(SUM(tank_weight), 0) AS tank_kg')
                ->first();
            $wasteKg = (float) ($sums->waste_kg ?? 0);
            $tankKg = (float) ($sums->tank_kg ?? 0);
        }

        return [
            'car_id' => $carId,
            'car_no' => $carNo,
            'bin_count' => $binCount,
            'bag_count' => $bagCount,
            'tank_weight_kg' => round($tankKg, 2),
            'waste_weight_kg' => round($wasteKg, 2),
        ];
    }

    /**
     * @param  array<int, mixed>  $bindingsBeforeOrderBy
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function appendFactoryEmployeeScope(
        string $sql,
        array $bindingsBeforeOrderBy,
        User $user,
        string $insertBeforeOrderBy,
    ): array {
        /** @var Builder $allowed */
        $allowed = DB::table('tb_transaction as scope_tx')
            ->select('scope_tx.id')
            ->where('scope_tx.inactive', 0)
            ->where('scope_tx.factory_id', '>', 0)
            ->whereNotNull('scope_tx.hospital_checked_out_at')
            ->whereNull('scope_tx.completed_at');
        MobileEmployeeTransactionScope::constrainForUser($allowed, $user, 'scope_tx');

        $scopeSql = ' AND a.id IN ('.$allowed->toSql().')';
        $insertAt = stripos($sql, $insertBeforeOrderBy);
        if ($insertAt === false) {
            $sql .= $scopeSql;
        } else {
            $sql = substr($sql, 0, $insertAt).$scopeSql."\n            ".substr($sql, $insertAt);
        }

        return [
            $sql,
            array_merge($bindingsBeforeOrderBy, $allowed->getBindings()),
        ];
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
            '.$this->sqlExcludeHubReceived().'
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
        $tripNoSelect = self::tripNoSelectSql();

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
                a.hospital_checked_out_at,
                a.completed_at,
                a.car_id,
                e.car_no,
                {$tripNoSelect},
                a.tankcar,
                COALESCE(a.qty, 0) AS transaction_qty,
                a.qty,
                b.zone_id,
                COALESCE(fac_drop.tank_fac_drop, 0) AS tankhos,
                CASE
                    WHEN a.completed_at IS NOT NULL THEN 'completed'
                    WHEN a.hospital_checked_out_at IS NOT NULL THEN 'en_route_factory'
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
            LEFT JOIN ('.self::FAC_DROP_AGG_SUBQUERY.') fac_drop ON fac_drop.transaction_id = a.id
            LEFT JOIN '.self::tankAggJoinSql().'
            WHERE a.inactive = 0
            AND a.completed_at IS NULL
            '.$this->sqlExcludeHubReceived()."
            AND a.factory_id > 0
            ORDER BY a.doc_date DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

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

    /**
     * Mark rows whose transaction is linked to a factory visit with weighing complete.
     *
     * @param  array<int, object>  $rows
     * @return array<int, object>
     */
    public function enrichFactoryRowsWithVisitLock(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }

        $txnIds = [];
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id > 0) {
                $txnIds[] = $id;
            }
        }

        $lockedTxnIds = [];
        if ($txnIds !== []) {
            $lockedTxnIds = FactoryVisitWeighing::completeTransactionIdSet($txnIds);
        }

        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            $row->factory_weighing_complete = isset($lockedTxnIds[$id]);
        }

        return $rows;
    }
}
