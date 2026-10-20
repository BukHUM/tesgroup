<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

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

    /**
     * เริ่มเดินทางแล้ว (กดเริ่มเดินทางบนมือถือ)
     */
    public static function hasStartedDeparture(object $row): bool
    {
        return ! empty($row->departure_started_at);
    }

    /**
     * เช็คเอาท์จากหน้างานจริง — ไม่นับจาก completed_at อย่างเดียว
     */
    public static function hasHospitalSiteCheckedOut(object $row): bool
    {
        return ! empty($row->hospital_checked_out_at);
    }

    /**
     * พิมพ์ ตช. / ใบน้ำหนัก / สลิป — เมื่อเริ่มเดินทาง + เช็คเอาท์จากหน้างานแล้ว
     * ไม่บังคับสถานะถัดไป (ลูกค้าอนุมัติ / โรงกำจัด ฯลฯ)
     */
    public static function canPrintOperationalDocuments(object $row): bool
    {
        return self::hasStartedDeparture($row) && self::hasHospitalSiteCheckedOut($row);
    }

    /**
     * กรอง query ให้เหลือเฉพาะรายการที่พิมพ์เอกสารปฏิบัติการได้
     */
    public static function constrainEligibleForOperationalDocuments(EloquentBuilder|QueryBuilder $query): EloquentBuilder|QueryBuilder
    {
        if (SchemaCache::hasColumn('tb_transaction', 'departure_started_at')) {
            $query->whereNotNull('departure_started_at');
        }
        if (SchemaCache::hasColumn('tb_transaction', 'hospital_checked_out_at')) {
            $query->whereNotNull('hospital_checked_out_at');
        }

        return $query;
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

        if (self::isPendingFactoryApproval($row)) {
            return ['key' => 'pending_approval', 'label' => 'รออนุมัติ', 'detail' => null];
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
     * สถิติแอปมือถือ — กำลังดำเนินการ (งานที่คนขับรถ/เก็บขนยังทำอยู่)
     * ไม่รวมรายการที่ชั่งทั้งคันเสร็จแล้ว (รออนุมัติโรง) — นับเป็นเสร็จฝั่งคนขับ
     */
    public static function isMobileStatsInProgress(object $row): bool
    {
        if (self::hasCompleted($row) || self::isDriverWeighComplete($row)) {
            return false;
        }

        return self::hasOperationalActivity($row);
    }

    /**
     * สถิติแอปมือถือ — คงเหลือ (วันนี้ ยังไม่เริ่มเดินทาง)
     */
    public static function isMobileStatsRemaining(object $row): bool
    {
        if (self::hasCompleted($row) || self::isDriverWeighComplete($row)) {
            return false;
        }

        return ! self::hasOperationalActivity($row);
    }

    /**
     * สถิติแอปมือถือ — เสร็จสิ้นฝั่งคนขับ (completed_at หรือชั่งทั้งคันแล้ว)
     */
    public static function isMobileStatsCompleted(object $row): bool
    {
        return self::hasCompleted($row) || self::isDriverWeighComplete($row);
    }

    /** ชั่งทั้งคันเสร็จแล้ว — จาก flag ที่ enrich ใน FAC list / หน้ารายการเว็บ */
    public static function isDriverWeighComplete(object $row): bool
    {
        $flag = $row->factory_weighing_complete ?? null;
        if ($flag === true || $flag === 1 || $flag === '1' || $flag === 'true') {
            return true;
        }

        return false;
    }

    /**
     * ชั่งทั้งคันเสร็จแล้วแต่ยังไม่เสร็จสิ้นที่ศูนย์ — รออนุมัติ (ตรงกับหน้ารถปฏิบัติงาน)
     */
    public static function isPendingFactoryApproval(object $row): bool
    {
        if (self::hasCompleted($row)) {
            return false;
        }

        return self::isDriverWeighComplete($row);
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
     * จบขาเก็บที่ศูนย์พัก (via_transfer) — ไม่ตั้ง completed_at
     */
    public static function canReceiveAtTransferHub(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        if (($row->delivery_mode ?? 'direct') !== 'via_transfer') {
            return false;
        }
        if (self::hasCompleted($row) || ! empty($row->hub_received_at)) {
            return false;
        }

        return self::hasHospitalCheckedOut($row);
    }

    /**
     * ขั้นที่ 4 — รับมอบที่ศูนย์กำจัด (เสร็จสิ้น + LINE ประเมิน)
     */
    public static function canFinishAtFactory(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || (int) ($row->inactive ?? 0) === 1) {
            return false;
        }
        // โหมดพักศูนย์ปิดผ่านเที่ยวส่งต่อเท่านั้น — ห้าม complete ที่ hub
        if (($row->delivery_mode ?? 'direct') === 'via_transfer') {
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
                'label' => 'นัดเก็บขน',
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

        if (self::isPendingFactoryApproval($row)) {
            return [
                'key' => 'pending_approval',
                'label' => 'รออนุมัติ',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800',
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
                'label' => 'กำลังเก็บขน',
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
                'label' => 'ค้างรอเก็บขน',
                'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800',
            ];
        }

        return [
            'key' => 'pending',
            'label' => 'รอเก็บขน',
            'badge_class' => 'px-2 py-1 text-xs font-semibold rounded-full bg-warning-100 text-warning-800',
        ];
    }

    /**
     * Badge สำหรับรายการเก็บขนในพอร์ทัลลูกค้า (ไอคอน + สี)
     *
     * @return array{key: string, label: string, badge_class: string, icon: string, icon_wrap_class: string}
     */
    public static function portalListBadge(object $row, ?string $syncState = null, bool $portalDeferred = false): array
    {
        $base = self::resolve($row);
        $style = self::portalStyleForKey($base['key']);

        $badge = [
            'key' => $base['key'],
            'label' => $base['label'],
            'badge_class' => 'portal-txn-badge '.$style['badge'],
            'icon' => $style['icon'],
            'icon_wrap_class' => 'portal-txn-card__icon '.$style['wrap'],
        ];

        if ($syncState !== null && $syncState !== '') {
            $syncBadge = PortalSyncState::listBadgeForTransaction($row, $syncState, $portalDeferred);
            if ($syncBadge !== null) {
                return array_merge($badge, $syncBadge);
            }
        }

        return $badge;
    }

    /**
     * @return array{badge: string, wrap: string, icon: string}
     */
    private static function portalStyleForKey(string $key): array
    {
        return match ($key) {
            'scheduled' => ['badge' => 'portal-txn-badge--scheduled', 'wrap' => 'portal-txn-card__icon--scheduled', 'icon' => 'fa-calendar-check'],
            'pending' => ['badge' => 'portal-txn-badge--pending', 'wrap' => 'portal-txn-card__icon--pending', 'icon' => 'fa-truck-clock'],
            'overdue' => ['badge' => 'portal-txn-badge--overdue', 'wrap' => 'portal-txn-card__icon--overdue', 'icon' => 'fa-triangle-exclamation'],
            'departing' => ['badge' => 'portal-txn-badge--departing', 'wrap' => 'portal-txn-card__icon--departing', 'icon' => 'fa-truck-fast'],
            'near_arrival' => ['badge' => 'portal-txn-badge--near', 'wrap' => 'portal-txn-card__icon--near', 'icon' => 'fa-location-dot'],
            'in_progress', 'arrived' => ['badge' => 'portal-txn-badge--in-progress', 'wrap' => 'portal-txn-card__icon--in-progress', 'icon' => 'fa-clipboard-check'],
            'en_route_factory' => ['badge' => 'portal-txn-badge--en-route', 'wrap' => 'portal-txn-card__icon--en-route', 'icon' => 'fa-road'],
            'factory_checked_in' => ['badge' => 'portal-txn-badge--factory', 'wrap' => 'portal-txn-card__icon--factory', 'icon' => 'fa-industry'],
            'pending_approval' => ['badge' => 'portal-txn-badge--factory', 'wrap' => 'portal-txn-card__icon--factory', 'icon' => 'fa-clipboard-check'],
            'completed', 'factory_completed' => ['badge' => 'portal-txn-badge--completed', 'wrap' => 'portal-txn-card__icon--completed', 'icon' => 'fa-circle-check'],
            'cancelled' => ['badge' => 'portal-txn-badge--cancelled', 'wrap' => 'portal-txn-card__icon--cancelled', 'icon' => 'fa-ban'],
            default => ['badge' => 'portal-txn-badge--pending', 'wrap' => 'portal-txn-card__icon--pending', 'icon' => 'fa-truck-clock'],
        };
    }

    public static function seriesBadge(?string $seriesId, int $index): ?string
    {
        if (! $seriesId) {
            return null;
        }

        return $index === 0 ? 'รายการแรกของชุด' : 'สร้างล่วงหน้า #'.($index + 1);
    }
}
