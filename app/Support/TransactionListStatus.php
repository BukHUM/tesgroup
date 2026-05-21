<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Display / filter status for transaction list rows.
 */
final class TransactionListStatus
{
    /**
     * @param  object{inactive?: int, doc_date?: mixed, time_in?: mixed, time_out?: mixed, recurrence_series_id?: ?string}  $row
     * @return array{key: string, label: string, badge_class: string}
     */
    public static function resolve(object $row): array
    {
        if ((int) ($row->inactive ?? 0) === 1) {
            return [
                'key' => 'cancelled',
                'label' => 'ถูกยกเลิก',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-error-100 text-error-800',
            ];
        }

        $docDate = $row->doc_date ? Carbon::parse($row->doc_date)->startOfDay() : null;
        $today = now()->startOfDay();

        if ($docDate && $docDate->gt($today)) {
            return [
                'key' => 'scheduled',
                'label' => 'รอถึงวันเก็บขน',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-violet-100 text-violet-800',
            ];
        }

        if (! empty($row->time_out)) {
            return [
                'key' => 'completed',
                'label' => 'เสร็จสิ้น',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800',
            ];
        }

        if (! empty($row->time_in)) {
            return [
                'key' => 'in_progress',
                'label' => 'กำลังดำเนินการ',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-info-100 text-info-800',
            ];
        }

        if ($docDate && $docDate->lt($today)) {
            return [
                'key' => 'overdue',
                'label' => 'เลยกำหนด',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800',
            ];
        }

        return [
            'key' => 'pending',
            'label' => 'รอการดำเนินการ',
            'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-warning-100 text-warning-800',
        ];
    }

    public static function seriesBadge(?string $seriesId, int $index): ?string
    {
        if (! $seriesId) {
            return null;
        }

        return $index === 0 ? 'รายการแรกของชุด' : 'สร้างล่วงหน้า #'.($index + 1);
    }
}
