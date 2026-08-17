<?php

namespace App\Support;

/**
 * รายการขนส่งที่หน้าเว็บ「รถปฏิบัติงาน」ยังแสดง
 * — วันนี้ (ทุกสถานะที่ยังไม่ inactive) + ค้างวันก่อนที่ยังไม่ completed_at
 */
final class FactoryOpsIndexTransactions
{
    /**
     * @param  \Illuminate\Database\Eloquent\Builder<*>|\Illuminate\Database\Query\Builder  $query
     */
    public static function constrainVisibleOnDate($query, string $viewDate, string $table = ''): void
    {
        $col = static function (string $name) use ($table): string {
            return $table !== '' ? $table.'.'.$name : $name;
        };

        $query->where($col('inactive'), 0)
            ->where(function ($q) use ($viewDate, $col): void {
                $q->whereDate($col('doc_date'), $viewDate)
                    ->orWhere(function ($q2) use ($viewDate, $col): void {
                        $q2->whereNull($col('completed_at'))
                            ->whereDate($col('doc_date'), '<', $viewDate)
                            ->where(function ($q3) use ($col): void {
                                $q3->whereNotNull($col('hospital_checked_out_at'))
                                    ->orWhereNotNull($col('factory_checked_in_at'));
                            });
                    });
            });
    }
}
