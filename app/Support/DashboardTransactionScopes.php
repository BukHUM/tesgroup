<?php

namespace App\Support;

/**
 * SQL fragments สำหรับ aggregate สถานะรายการเก็บขน — อ้างอิง TransactionListStatus / MOBILE_COLLECTION_STATUS.md
 */
final class DashboardTransactionScopes
{
    public static function completedSql(): string
    {
        return 'completed_at IS NOT NULL';
    }

    public static function enRouteFactorySql(): string
    {
        return 'hospital_checked_out_at IS NOT NULL AND completed_at IS NULL';
    }

    public static function inTransitSql(): string
    {
        return 'completed_at IS NULL AND hospital_checked_out_at IS NULL'
            .' AND (departure_started_at IS NOT NULL OR checked_in_at IS NOT NULL)';
    }

    public static function pendingSql(): string
    {
        return 'completed_at IS NULL AND hospital_checked_out_at IS NULL'
            .' AND departure_started_at IS NULL AND checked_in_at IS NULL';
    }

    public static function overdueSql(string $today): string
    {
        return "doc_date < '{$today}' AND completed_at IS NULL";
    }

    /**
     * @return array<string, string>
     */
    public static function periodSelectRaw(string $today): array
    {
        $completed = self::completedSql();
        $enRoute = self::enRouteFactorySql();
        $inTransit = self::inTransitSql();
        $pending = self::pendingSql();
        $overdue = self::overdueSql($today);

        return [
            'completed' => "SUM(CASE WHEN {$completed} THEN 1 ELSE 0 END)",
            'en_route_factory' => "SUM(CASE WHEN {$enRoute} THEN 1 ELSE 0 END)",
            'in_transit' => "SUM(CASE WHEN {$inTransit} THEN 1 ELSE 0 END)",
            'pending' => "SUM(CASE WHEN {$pending} THEN 1 ELSE 0 END)",
            'overdue' => "SUM(CASE WHEN {$overdue} THEN 1 ELSE 0 END)",
            'total_weight_completed' => 'SUM(CASE WHEN '.$completed.' THEN COALESCE(qty, 0) ELSE 0 END)',
        ];
    }

    public static function aggregateSelectSql(string $today): string
    {
        $parts = self::periodSelectRaw($today);

        return implode(",\n", array_map(
            fn (string $expr, string $alias) => "{$expr} as {$alias}",
            $parts,
            array_keys($parts)
        ));
    }
}
