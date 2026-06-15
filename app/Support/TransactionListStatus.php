<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Display / filter status for transaction list rows.
 *
 * time_in / time_out = เวลาเข้า–ออกตามแผน (บันทึกจากเว็บตอนสร้างรายการ)
 * checked_in_at = เวลาเช็คอินจริง (ถึงหน้างาน) — มือถือหรือทดสอบเว็บ
 * hospital_checked_out_at = เช็คเอาท์จาก รพ. — กำลังส่งไปยังศูนย์กำจัด
 * departure_started_at = กำลังเดินทาง (มือถือ)
 * completed_at = เสร็จสิ้นที่ศูนย์กำจัด — ดู docs/MOBILE_COLLECTION_STATUS.md
 */
final class TransactionListStatus
{
    public static function isDeparting(object $row): bool
    {
        return ! empty($row->departure_started_at)
            && ! self::hasCheckedIn($row)
            && ! self::hasHospitalCheckedOut($row)
            && ! self::hasCompleted($row);
    }

    public static function hasNearArrivalNotified(object $row): bool
    {
        return ! empty($row->line_near_arrival_sent_at);
    }

    public static function hasHospitalCheckedOut(object $row): bool
    {
        return ! empty($row->hospital_checked_out_at) || self::hasCompleted($row);
    }

    public static function hasFactoryCheckedIn(object $row): bool
    {
        return ! empty($row->factory_checked_in_at) && ! self::hasCompleted($row);
    }

    public static function isEnRouteToFactory(object $row): bool
    {
        return ! empty($row->hospital_checked_out_at)
            && empty($row->factory_checked_in_at)
            && ! self::hasCompleted($row);
    }

    /**
     * สถานะปฏิบัติการ (4 ขั้นหลัก) — ดู docs/MOBILE_COLLECTION_STATUS.md
     *
     * @return array{key: string, label: string, detail: ?string}
     */
    public static function resolveOperationalPhase(object $row): array
    {
        if ((int) ($row->inactive ?? 0) === 1) {
            return ['key' => 'cancelled', 'label' => 'ถูกยกเลิก', 'detail' => null];
        }

        if (self::hasCompleted($row)) {
            return ['key' => 'factory_completed', 'label' => 'เสร็จสิ้น (ศูนย์กำจัด)', 'detail' => null];
        }

        if (self::hasFactoryCheckedIn($row)) {
            return ['key' => 'factory_checked_in', 'label' => 'เช็คอินที่โรงกำจัด', 'detail' => null];
        }

        if (self::isEnRouteToFactory($row)) {
            return ['key' => 'en_route_factory', 'label' => 'กำลังส่งไปยังศูนย์กำจัด', 'detail' => null];
        }

        if (self::hasCheckedIn($row)) {
            return ['key' => 'arrived', 'label' => 'ถึงแล้ว (กำลังทำงาน)', 'detail' => null];
        }

        if (self::isDeparting($row)) {
            $detail = self::hasNearArrivalNotified($row) ? 'แจ้งใกล้ถึงทาง LINE แล้ว' : null;

            return [
                'key' => self::hasNearArrivalNotified($row) ? 'near_arrival' : 'departing',
                'label' => self::hasNearArrivalNotified($row) ? 'ใกล้ถึง' : 'กำลังเดินทาง',
                'detail' => $detail,
            ];
        }

        return ['key' => 'pending', 'label' => 'รอเริ่มเดินทาง', 'detail' => null];
    }

    /**
     * เริ่มดำเนินการแล้ว (เดินทาง / ใกล้ถึง / เช็คอิน / ส่งไปศูนย์) แต่ยังไม่เสร็จที่ศูนย์กำจัด
     */
    public static function hasOperationalActivity(object $row): bool
    {
        return self::hasCheckedIn($row)
            || ! empty($row->departure_started_at)
            || self::isEnRouteToFactory($row)
            || self::hasFactoryCheckedIn($row);
    }

    /**
     * สถิติแอปมือถือ — กำลังดำเนินการ (ตั้งแต่กดออกเดินทางจนถึงก่อนศูนย์กำจัดกดเสร็จ)
     */
    public static function isMobileStatsInProgress(object $row): bool
    {
        return ! self::hasCompleted($row) && self::hasOperationalActivity($row);
    }

    /**
     * สถิติแอปมือถือ — คงเหลือ (วันนี้ ยังไม่เริ่มเดินทาง)
     */
    public static function isMobileStatsRemaining(object $row): bool
    {
        return ! self::hasCompleted($row) && ! self::hasOperationalActivity($row);
    }

    /**
     * สถิติแอปมือถือ — เสร็จสิ้น (ศูนย์กำจัดบันทึก completed_at)
     */
    public static function isMobileStatsCompleted(object $row): bool
    {
        return self::hasCompleted($row);
    }

    public static function hasCheckedIn(object $row): bool
    {
        return ! empty($row->checked_in_at);
    }

    public static function hasCompleted(object $row): bool
    {
        return ! empty($row->completed_at);
    }

    /** วันที่เอกสาร Y-m-d — รองรับ Carbon และ string จาก unified query */
    public static function docDateYmd(object $row): ?string
    {
        if (empty($row->doc_date)) {
            return null;
        }

        if ($row->doc_date instanceof \DateTimeInterface) {
            return $row->doc_date->format('Y-m-d');
        }

        $raw = substr((string) $row->doc_date, 0, 10);

        return $raw !== '' ? $raw : null;
    }

    /**
     * ขั้นที่ 1 — กำลังเดินทาง (เว็บทดสอบ / มือถือ)
     */
    public static function canStartDeparture(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        if (self::hasCompleted($row) || self::hasCheckedIn($row) || ! empty($row->departure_started_at)) {
            return false;
        }
        $docDate = $row->doc_date ? Carbon::parse($row->doc_date)->startOfDay() : null;

        return $docDate && $docDate->lte(now()->startOfDay());
    }

    /**
     * ขั้นที่ 2 — เช็คอิน (หลังเริ่มเดินทางแล้ว)
     */
    public static function canCheckIn(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        if (self::hasCheckedIn($row) || self::hasCompleted($row) || self::hasHospitalCheckedOut($row)) {
            return false;
        }
        if (empty($row->departure_started_at)) {
            return false;
        }
        $docDate = $row->doc_date ? Carbon::parse($row->doc_date)->startOfDay() : null;

        return $docDate && $docDate->lte(now()->startOfDay());
    }

    /**
     * ขั้นที่ 3 — เช็คเอาท์จากโรงพยาบาล
     */
    public static function canCheckOutHospital(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        if (self::hasCompleted($row) || self::hasHospitalCheckedOut($row) || ! self::hasCheckedIn($row)) {
            return false;
        }

        return true;
    }

    /**
     * ขั้นที่ 4 — รับมอบที่ศูนย์กำจัด (เสร็จสิ้น + LINE ประเมิน)
     */
    public static function canFinishAtFactory(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        if (self::hasCompleted($row) || ! self::hasFactoryCheckedIn($row)) {
            return false;
        }

        return true;
    }

    /** @deprecated ใช้ canCheckOutHospital */
    public static function canCheckOut(object $row, bool $isArchived = false): bool
    {
        return self::canCheckOutHospital($row, $isArchived);
    }

    /** @deprecated ใช้ canFinishAtFactory */
    public static function canMarkComplete(object $row, bool $isArchived = false): bool
    {
        return self::canFinishAtFactory($row, $isArchived);
    }

    /**
     * @param  object{inactive?: int, doc_date?: mixed, time_in?: mixed, time_out?: mixed, checked_in_at?: mixed, hospital_checked_out_at?: mixed, completed_at?: mixed, recurrence_series_id?: ?string}  $row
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

        if (self::hasCompleted($row)) {
            return [
                'key' => 'completed',
                'label' => 'เสร็จสิ้น',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800',
            ];
        }

        if (self::hasFactoryCheckedIn($row)) {
            return [
                'key' => 'factory_checked_in',
                'label' => 'เช็คอินที่โรงกำจัด',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800',
            ];
        }

        if (self::isEnRouteToFactory($row)) {
            return [
                'key' => 'en_route_factory',
                'label' => 'กำลังส่งไปยังศูนย์กำจัด',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800',
            ];
        }

        if (self::hasCheckedIn($row)) {
            return [
                'key' => 'in_progress',
                'label' => 'กำลังดำเนินการ',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-info-100 text-info-800',
            ];
        }

        if (self::isDeparting($row)) {
            $phase = self::resolveOperationalPhase($row);

            return [
                'key' => $phase['key'],
                'label' => $phase['label'],
                'badge_class' => $phase['key'] === 'near_arrival'
                    ? 'px-2 py-1 text-xs font-semibold rounded-full bg-violet-100 text-violet-800'
                    : 'px-2 py-1 text-xs font-semibold rounded-full bg-sky-100 text-sky-800',
            ];
        }

        if ($docDate && $docDate->lt($today)) {
            return [
                'key' => 'overdue',
                'label' => 'เกินกำหนด',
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
