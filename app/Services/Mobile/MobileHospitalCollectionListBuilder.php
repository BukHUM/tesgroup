<?php

namespace App\Services\Mobile;

use App\Services\CollectionCancelRequestService;
use App\Support\HospitalCollectionSchedule;
use App\Support\SchemaCache;
use App\Support\TransactionInProgressScope;

/**
 * Filters open hospital transactions for mobile list (schedule + today).
 */
class MobileHospitalCollectionListBuilder
{
    /**
     * @param  array<int, object>  $rows
     * @return array<int, object>
     */
    public function build(array $rows, ?float $userLat, ?float $userLng): array
    {
        $today = now()->format('Y-m-d');
        $isoDay = (int) now()->isoWeekday();

        $scheduled = [];
        $todayRows = [];
        $carriedInProgress = [];

        foreach ($rows as $row) {
            $item = (array) $row;
            $docDate = substr((string) ($item['doc_date'] ?? ''), 0, 10);

            // Safety net only — open/completed queries already bound doc_date in SQL.
            if ($docDate === '' || $docDate > $today) {
                continue;
            }

            // งานค้างที่คนขับชั่งทั้งคันเสร็จแล้ว — ไม่แสดงในรายการ/สถิติค้างอีก
            if ($docDate < $today && $this->isClosedForBacklogList($item)) {
                continue;
            }

            $dayRow = $this->resolveTodayDayRow($item, $isoDay);
            $hasScheduleToday = HospitalCollectionSchedule::hasEnabledSlotsForDay($dayRow);
            $scheduleLabel = HospitalCollectionSchedule::slotsLabelFromDayRow($dayRow);

            $listGroup = $docDate === $today ? 'today' : 'scheduled';
            // งานย้อนหลังที่เริ่มลงมือแล้วนับเป็น「กำลังดำเนินการ」ไม่ใช่งานค้าง
            $started = TransactionInProgressScope::hasStarted($item);
            $isBacklog = $docDate < $today && ! $started;

            unset($item['collection_schedule'], $item['collection_day_json']);
            $item['schedule_time_label'] = $hasScheduleToday ? $scheduleLabel : '';
            $item['list_group'] = $listGroup;
            // สอดคล้อง countHospitalScheduledDueForUser / pending_backlog บน API
            $item['scheduled_due'] = $isBacklog && $hasScheduleToday;
            $item['pending_backlog'] = $isBacklog;
            $item['_sort_distance'] = $this->distanceKm(
                $userLat,
                $userLng,
                $item['hospt_lat'] ?? null,
                $item['host_long'] ?? null
            );

            if ($docDate === $today) {
                $todayRows[] = $item;
            } elseif ($started) {
                // ยกมาก่อนงานค้างที่ยังไม่เริ่ม — กัน pagination ตัด「กำลังดำเนินการ」ออก
                $carriedInProgress[] = $item;
            } else {
                $scheduled[] = $item;
            }
        }

        $hasGps = $userLat !== null && $userLng !== null;
        $sortFn = $hasGps
            ? static function (array $a, array $b): int {
                $da = $a['_sort_distance'] ?? PHP_FLOAT_MAX;
                $db = $b['_sort_distance'] ?? PHP_FLOAT_MAX;
                if ($da === $db) {
                    return strcmp((string) ($a['doc_date'] ?? ''), (string) ($b['doc_date'] ?? ''));
                }

                return $da <=> $db;
            }
        : static function (array $a, array $b): int {
            return strcmp((string) ($a['doc_date'] ?? ''), (string) ($b['doc_date'] ?? ''));
        };

        usort($scheduled, $sortFn);
        usort($todayRows, $sortFn);
        usort($carriedInProgress, $sortFn);

        $out = [];
        // วันนี้ → งานค้างที่เริ่มแล้ว → งานค้างที่ยังไม่เริ่ม (ตรงสถิติ + ไม่โดนตัดหน้าแรก)
        foreach (array_merge($todayRows, $carriedInProgress, $scheduled) as $item) {
            unset($item['_sort_distance']);
            $out[] = (object) $item;
        }

        if (SchemaCache::hasTable('tb_transaction_dtl')) {
            $this->attachCheckoutStatus($out);
        }
        if (SchemaCache::hasTable('tb_collection_cancel_requests')) {
            $this->attachCancelRequest($out);
        }
        app(MobileTripSequenceLock::class)->attach($out);

        return $out;
    }

    /**
     * @param  array<int, object>  $out
     */
    private function attachCheckoutStatus(array $out): void
    {
        if ($out === []) {
            return;
        }

        $txIds = [];
        foreach ($out as $item) {
            $id = (int) ($item->id ?? 0);
            if ($id > 0) {
                $txIds[] = $id;
            }
        }

        if ($txIds === []) {
            return;
        }

        $statuses = app(TransactionCustomerConfirmationService::class)
            ->batchCheckoutStatus($txIds);

        foreach ($out as $item) {
            $id = (int) ($item->id ?? 0);
            $st = $statuses[$id] ?? [
                'checkout_ready' => false,
                'checkout_hint' => '',
            ];
            $item->checkout_ready = (bool) ($st['checkout_ready'] ?? false);
            $item->checkout_hint = (string) ($st['checkout_hint'] ?? '');
        }
    }

    /**
     * @param  array<int, object>  $out
     */
    private function attachCancelRequest(array $out): void
    {
        if ($out === []) {
            return;
        }

        $txIds = [];
        foreach ($out as $item) {
            $id = (int) ($item->id ?? 0);
            if ($id > 0) {
                $txIds[] = $id;
            }
        }
        if ($txIds === []) {
            return;
        }

        $byTx = app(CollectionCancelRequestService::class)
            ->latestByTransactionIds($txIds);

        foreach ($out as $item) {
            $id = (int) ($item->id ?? 0);
            $item->cancel_request = $byTx[$id] ?? null;
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function isClosedForBacklogList(array $item): bool
    {
        if (! empty($item['completed_at'])) {
            return true;
        }

        if (! empty($item['backlog_resolved_at'])) {
            return true;
        }

        return ! empty($item['factory_weighing_complete']);
    }

    private function distanceKm(?float $lat1, ?float $lon1, mixed $lat2, mixed $lon2): float
    {
        if ($lat1 === null || $lon1 === null) {
            return PHP_FLOAT_MAX;
        }
        $lat2 = is_numeric($lat2) ? (float) $lat2 : null;
        $lon2 = is_numeric($lon2) ? (float) $lon2 : null;
        if ($lat2 === null || $lon2 === null || ($lat2 == 0.0 && $lon2 == 0.0)) {
            return PHP_FLOAT_MAX;
        }

        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveTodayDayRow(array $item, int $isoDay): ?array
    {
        $dayRaw = $item['collection_day_json'] ?? null;
        if (is_string($dayRaw)) {
            $decoded = json_decode($dayRaw, true);
            $dayRaw = is_array($decoded) ? $decoded : null;
        }
        if (is_array($dayRaw)) {
            return $dayRaw;
        }

        $scheduleRaw = $item['collection_schedule'] ?? null;
        if (is_string($scheduleRaw)) {
            $decoded = json_decode($scheduleRaw, true);
            $scheduleRaw = is_array($decoded) ? $decoded : null;
        }
        $schedule = HospitalCollectionSchedule::normalize(is_array($scheduleRaw) ? $scheduleRaw : null);
        if ($schedule === null) {
            return null;
        }

        return $schedule['days'][(string) $isoDay] ?? HospitalCollectionSchedule::emptyDay();
    }
}
