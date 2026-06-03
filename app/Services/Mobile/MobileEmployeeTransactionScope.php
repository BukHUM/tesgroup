<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * จำกัดรายการขนส่งให้เฉพาะพนักงานที่ล็อกอิน:
 * - เป็นคนขับ / worker บนรายการ
 * - หรืออยู่ในสายงาน (parent zone) ที่พนักงานรับผิดชอบ
 */
final class MobileEmployeeTransactionScope
{
    public static function constrainForUser(Builder $query, User $user, string $table = 'tb_transaction'): Builder
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return $query;
        }

        $userId = (int) $user->id;
        $routeIds = $user->workRouteIds();

        if ($userId <= 0 && $routeIds === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function (Builder $outer) use ($userId, $routeIds, $table) {
            $started = false;

            if ($userId > 0) {
                $outer->where(function (Builder $q) use ($userId, $table) {
                    self::applyPersonnel($q, $userId, $table);
                });
                $started = true;
            }

            if ($routeIds !== []) {
                $wrap = $started ? 'orWhere' : 'where';
                $outer->{$wrap}(function (Builder $q) use ($routeIds, $table) {
                    $q->whereIn("{$table}.route_parent_zone_id", $routeIds)
                        ->orWhereIn("{$table}.hospital_id", function (Builder $sub) use ($routeIds) {
                            $sub->select('id')
                                ->from('tb_hospital')
                                ->where('inactive', 0)
                                ->whereIn('parent_zone_id', $routeIds);
                        });
                });
            }
        });
    }

    public static function constrain(Builder $query, int $userId, string $table = 'tb_transaction'): Builder
    {
        if ($userId <= 0) {
            return $query->whereRaw('0 = 1');
        }

        $user = User::query()->find($userId);
        if ($user === null) {
            return $query->whereRaw('0 = 1');
        }

        return self::constrainForUser($query, $user, $table);
    }

    private static function applyPersonnel(Builder $query, int $userId, string $table): void
    {
        $query->where(function (Builder $q) use ($userId, $table) {
            $q->where("{$table}.driver_id", $userId);

            for ($seq = 1; $seq <= 5; $seq++) {
                $col = 'worker_id'.$seq;
                if (Schema::hasColumn('tb_transaction', $col)) {
                    $q->orWhere("{$table}.{$col}", $userId);
                }
            }

            if (Schema::hasTable('tb_transaction_worker')) {
                $q->orWhereIn("{$table}.id", function (Builder $sub) use ($userId) {
                    $sub->select('transaction_id')
                        ->from('tb_transaction_worker')
                        ->where('inactive', 0)
                        ->where('user_id', $userId);
                });
            }
        });
    }
}
