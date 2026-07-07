<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Support\CheckinTimeColumns;
use Illuminate\Support\Facades\DB;

/**
 * ตรวจว่าพนักงานที่เช็คอินเข้างานวันนี้ (โดยคนขับ) เช็คเอาท์ครบแล้วหรือยัง
 */
class MobileTeamCheckoutService
{
    /**
     * @return array{complete: bool, pending_count: int, checked_in_count: int}
     */
    public function statusForDriver(int $driverUserId): array
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return [
                'complete' => false,
                'pending_count' => 0,
                'checked_in_count' => 0,
            ];
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $today = now()->toDateString();

        $checkedInQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, $today);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $checkedInQuery->where('shift_direction', 'in');
        }

        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $checkedInQuery->where('update_by', $driverUserId);
        }

        $checkedInIds = $checkedInQuery
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        $checkedInCount = $checkedInIds->count();
        if ($checkedInCount === 0) {
            return [
                'complete' => false,
                'pending_count' => 0,
                'checked_in_count' => 0,
            ];
        }

        $checkedOutQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, $today)
            ->whereIn('user_id', $checkedInIds->all());

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $checkedOutQuery->where('shift_direction', 'out');
        }

        $checkedOutIds = $checkedOutQuery
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id);

        $pendingCount = $checkedInIds->diff($checkedOutIds)->count();

        return [
            'complete' => $pendingCount === 0,
            'pending_count' => $pendingCount,
            'checked_in_count' => $checkedInCount,
        ];
    }

    /**
     * พนักงานที่เช็คอินโดยคนขับวันนี้และยังไม่มีเช็คเอาท์
     *
     * @return list<array{checkin_type: string, user_id: string, name: string}>
     */
    public function pendingEmployeesForDriver(int $driverUserId): array
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return [];
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $today = now()->toDateString();

        $checkedInQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, $today);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $checkedInQuery->where('shift_direction', 'in');
        }

        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $checkedInQuery->where('update_by', $driverUserId);
        }

        $checkedInIds = $checkedInQuery
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        if ($checkedInIds->isEmpty()) {
            return [];
        }

        $checkedOutQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, $today)
            ->whereIn('user_id', $checkedInIds->all());

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $checkedOutQuery->where('shift_direction', 'out');
        }

        $checkedOutIds = $checkedOutQuery
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id);

        $pendingIds = $checkedInIds->diff($checkedOutIds)->values();
        $out = [];

        foreach ($pendingIds as $userId) {
            $name = "พนักงาน #{$userId}";
            if (SchemaCache::hasTable('tb_user')) {
                $user = DB::table('tb_user')
                    ->where('id', $userId)
                    ->first(['full_name', 'uname']);
                if ($user !== null) {
                    $resolved = trim((string) ($user->full_name ?? $user->uname ?? ''));
                    if ($resolved !== '') {
                        $name = $resolved;
                    }
                }
            }

            $out[] = [
                'checkin_type' => 'emp',
                'user_id' => (string) $userId,
                'name' => $name,
            ];
        }

        return $out;
    }
}
