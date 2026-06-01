<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * ผู้ใช้ที่ควรได้รับแจ้งเตือนคำขอ feedback (ทีมจัดการ)
 *
 * ใช้ logic เดียวกับ User::canManageFeedbackTickets() สำหรับผู้ที่มีบทบาท active
 * ไม่รวมผู้ใช้ที่ไม่มีบทบาท (legacy hasWebPermission = true ทุกอย่าง — เคย spam 176 คน)
 */
final class FeedbackManagerUserIds
{
    /**
     * @return array<int, int>
     */
    public static function resolve(?int $exceptUserId = null): array
    {
        $ids = collect()
            ->merge(self::userIdsFromManagerRoles())
            ->merge(self::userIdsViaPermissionCheck())
            ->merge(self::configuredAlwaysNotifyUserIds())
            ->merge(self::userIdsFromConfiguredEmails())
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($exceptUserId !== null) {
            $ids = $ids->filter(fn (int $id) => $id !== (int) $exceptUserId)->values();
        }

        return $ids->all();
    }

    /**
     * @return array<int, int>
     */
    private static function userIdsFromManagerRoles(): array
    {
        $roleIds = self::managerRoleIds();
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
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private static function managerRoleIds(): array
    {
        $adminRoleNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);
        $assignableNames = config('feedback.assignable_roles', ['System Admin']);
        $adminLevel = (int) (config('role_hierarchy.levels.Admin') ?? config('role_hierarchy.levels.System Admin', 100000));

        return Role::query()
            ->where('inactive', 0)
            ->get(['id', 'name', 'web_permissions', 'hierarchy_level'])
            ->filter(function (Role $role) use ($adminRoleNames, $assignableNames, $adminLevel) {
                if (in_array($role->name, $adminRoleNames, true)) {
                    return true;
                }

                if (in_array($role->name, $assignableNames, true)) {
                    return true;
                }

                if ((int) ($role->hierarchy_level ?? 0) >= $adminLevel) {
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
    }

    /**
     * ครอบคลุม edge case ที่ runtime อนุญาต แต่ชื่อบทบาทไม่ตรง config
     *
     * @return array<int, int>
     */
    private static function userIdsViaPermissionCheck(): array
    {
        return User::query()
            ->where('inactive', 0)
            ->whereHas('roles', fn ($query) => $query->where('tb_roles.inactive', 0))
            ->with(['roles' => fn ($query) => $query->where('tb_roles.inactive', 0)])
            ->get(['id'])
            ->filter(fn (User $user) => $user->canManageFeedbackTickets())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private static function configuredAlwaysNotifyUserIds(): array
    {
        return array_values(array_filter(array_map(
            'intval',
            config('feedback.always_notify_user_ids', [])
        ), fn (int $id) => $id > 0));
    }

    /**
     * @return array<int, int>
     */
    private static function userIdsFromConfiguredEmails(): array
    {
        $emails = config('feedback.always_notify_emails', []);
        if ($emails === []) {
            return [];
        }

        return User::query()
            ->where('inactive', 0)
            ->whereIn('email', $emails)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
