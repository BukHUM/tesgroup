<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * สถานะเสร็จในมุมลูกค้าพอร์ทัล — เก็บที่ รพ. เช็คเอาท์ และยืนยันแล้ว
 */
final class PortalCustomerCompletion
{
    public static function isCompleted(object $row): bool
    {
        return ! empty($row->customer_confirmed_at)
            && ! empty($row->hospital_checked_out_at);
    }

    public static function applyCompletedScope(Builder $query): void
    {
        $query->whereNotNull('customer_confirmed_at')
            ->whereNotNull('hospital_checked_out_at');
    }

    public static function applyOpenScope(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereNull('customer_confirmed_at')
                ->orWhereNull('hospital_checked_out_at');
        });
    }
}
