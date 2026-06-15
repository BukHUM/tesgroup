<?php

namespace App\Support;

use App\Models\User;

/**
 * สิทธิ์เปลี่ยนสถานะเก็บขนจากเว็บ — แยก admin override กับงานโรงกำจัด
 */
final class TransactionCollectionWebPolicy
{
    /**
     * ขั้น 1–3 (ออกเดินทาง / เช็คอิน รพ. / เช็คเอาท์ รพ.) — เฉพาะ Admin
     */
    public static function canOverrideCollectionStatus(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * ปุ่ม Check In ที่ศูนย์กำจัด (bulk) บนหน้ารถปฏิบัติงาน — เฉพาะ Super Admin / Admin / System Admin
     */
    public static function canBulkCheckInAtFactory(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * ขั้น 4 / หน้ารถปฏิบัติงาน — Admin หรือพนักงานที่มีสิทธิ์รายการเก็บขน + อยู่ในสายงานของรายการ
     *
     * @param  object{route_parent_zone_id?: mixed}|null  $transaction
     */
    public static function canPerformFactoryActions(User $user, ?object $transaction = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasWebPermission('transactions')) {
            return false;
        }

        if ($transaction === null) {
            return true;
        }

        return self::userCanAccessTransactionRoute($user, (int) $transaction->route_parent_zone_id);
    }

    /**
     * @param  list<int>|null  $routeIds
     */
    public static function canPerformFactoryActionsForRoutes(User $user, ?array $routeIds): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasWebPermission('transactions')) {
            return false;
        }

        $userRoutes = $user->workRouteIds();
        if ($userRoutes === []) {
            return true;
        }

        if ($routeIds === null || $routeIds === []) {
            return true;
        }

        return array_intersect($userRoutes, array_map('intval', $routeIds)) !== [];
    }

    public static function userCanAccessTransactionRoute(User $user, int $routeParentZoneId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $userRoutes = $user->workRouteIds();
        if ($userRoutes === []) {
            return true;
        }

        if ($routeParentZoneId <= 0) {
            return false;
        }

        return in_array($routeParentZoneId, $userRoutes, true);
    }
}
