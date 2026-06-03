<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * จำกัดรายการขนส่งในแอปมือถือ (ยกเว้น Admin / System Admin):
 * เฉพาะรายการที่พนักงานเป็นคนขับ / ลูกทีมบนรายการ — ไม่ขยายตามสายงานหรือภูมิภาค
 */
final class MobileEmployeeTransactionScope
{
    public static function constrainForUser(Builder $query, User $user, string $table = 'tb_transaction'): Builder
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return $query;
        }

        $userId = (int) $user->id;
        if ($userId <= 0) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function (Builder $q) use ($userId, $table) {
            self::applyPersonnel($q, $userId, $table);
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
            $hasDriver = false;
            if (Schema::hasColumn('tb_transaction', 'driver_id')) {
                $hasDriver = true;
                $q->where("{$table}.driver_id", $userId);
            }

            for ($seq = 1; $seq <= 5; $seq++) {
                $col = 'worker_id'.$seq;
                if (Schema::hasColumn('tb_transaction', $col)) {
                    $q->orWhere("{$table}.{$col}", $userId);
                }
            }

            if (Schema::hasTable('tb_transaction_worker')) {
                $workerClause = function (Builder $sub) use ($userId): void {
                    $sub->select('transaction_id')
                        ->from('tb_transaction_worker')
                        ->where('inactive', 0)
                        ->where('user_id', $userId);
                };
                if ($hasDriver) {
                    $q->orWhereIn("{$table}.id", $workerClause);
                } else {
                    $q->whereIn("{$table}.id", $workerClause);
                }
            } elseif (! $hasDriver) {
                $q->whereRaw('0 = 1');
            }
        });
    }
}
