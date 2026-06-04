<?php

namespace App\Services\Mobile;

use App\Support\HospitalCollectionSchedule;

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

        $scheduledDue = [];
        $scheduledOther = [];
        $todayRows = [];

        foreach ($rows as $row) {
            $item = (array) $row;
            $docDate = substr((string) ($item['doc_date'] ?? ''), 0, 10);

            // Safety net only — open/completed queries already bound doc_date in SQL.
            if ($docDate === '' || $docDate > $today) {
                continue;
            }

            $dayRow = $this->resolveTodayDayRow($item, $isoDay);
            $hasScheduleToday = HospitalCollectionSchedule::hasEnabledSlotsForDay($dayRow);
            $scheduleLabel = HospitalCollectionSchedule::slotsLabelFromDayRow($dayRow);

            $listGroup = $docDate === $today ? 'today' : 'scheduled';
            $isBacklog = $docDate < $today;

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

            if ($listGroup === 'scheduled') {
                if ($item['scheduled_due']) {
                    $scheduledDue[] = $item;
                } else {
                    $scheduledOther[] = $item;
                }
            } else {
                $todayRows[] = $item;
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

        usort($scheduledDue, $sortFn);
        usort($scheduledOther, $sortFn);
        usort($todayRows, $sortFn);

        $out = [];
        // ตามกำหนดมาก่อน — หน้าแรกของ pagination ตรงฟิลเตอร์「ต้องเข้าตามกำหนด」
        foreach (array_merge($scheduledDue, $todayRows, $scheduledOther) as $item) {
            unset($item['_sort_distance']);
            $out[] = (object) $item;
        }

        return $out;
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
