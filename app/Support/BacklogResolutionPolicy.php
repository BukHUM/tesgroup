<?php

namespace App\Support;

use App\Models\User;
use App\Services\Mobile\MobileFactoryOpsUserPolicy;

/**
 * สิทธิ์จัดการงานเก็บขนค้าง (ยกเลิก / รวมวัน) — แยกจากพนักงานภาคสนาม
 */
final class BacklogResolutionPolicy
{
    /**
     * พนักงานเก็บขน/ขับรถ (แผนก 101, 501 เท่านั้น) ดูรายการค้างได้แต่จัดการไม่ได้
     * เว้นแต่บทบาทมีสิทธิ์ backlog_resolve โดยตรง
     */
    public static function canResolve(User $user): bool
    {
        if (app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return true;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->hasWebPermission('backlog_resolve')) {
            return true;
        }

        if (self::isFieldCollectionStaffOnly($user)) {
            return false;
        }

        return $user->hasWebPermission('transactions');
    }

    /**
     * Super Admin / Admin / System Admin — ยกเลิกงานค้างที่เริ่มดำเนินการแล้วได้
     * (merge/เลื่อนวันยังบล็อกตามปกติ)
     */
    public static function canForceCancelInProgress(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user);
    }

    /**
     * แผนกทั้งหมดของผู้ใช้อยู่ในกลุ่มพนักงานเก็บขน/ขับรถเท่านั้น
     */
    public static function isFieldCollectionStaffOnly(User $user): bool
    {
        $fieldIds = config('user_work_routes.required_department_ids', ['101', '501']);
        $deps = $user->departmentIds();
        if ($deps === []) {
            return false;
        }

        foreach ($deps as $depId) {
            if (! in_array($depId, $fieldIds, true)) {
                return false;
            }
        }

        return true;
    }
}
