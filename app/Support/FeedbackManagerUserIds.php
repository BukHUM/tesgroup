<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * ผู้ใช้ที่มีสิทธิ์จัดการคำขอ feedback (feedback_tickets) โดยตรงจากบทบาท
 * — ไม่รวมผู้ใช้ที่ไม่มีบทบาท (hasWebPermission legacy = true ทั้งหมด)
 */
final class FeedbackManagerUserIds
{
    /**
     * @return array<int, int>
     */
    public static function resolve(?int $exceptUserId = null): array
    {
        $adminRoleNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);

        $roleIds = Role::query()
            ->where('inactive', 0)
            ->get(['id', 'name', 'web_permissions'])
            ->filter(function (Role $role) use ($adminRoleNames) {
                if (in_array($role->name, $adminRoleNames, true)) {
                    return true;
                }

                $permissions = $role->web_permissions ?? [];

                return ! empty($permissions['feedback_tickets']);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($roleIds === []) {
            return [];
        }

        return DB::table('tb_user_roles')
            ->join('tb_user', 'tb_user.id', '=', 'tb_user_roles.user_id')
            ->whereIn('tb_user_roles.role_id', $roleIds)
            ->where('tb_user.inactive', 0)
            ->distinct()
            ->pluck('tb_user.id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $exceptUserId === null || $id !== (int) $exceptUserId)
            ->unique()
            ->values()
            ->all();
    }
}
