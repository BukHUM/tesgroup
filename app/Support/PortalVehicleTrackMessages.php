<?php

namespace App\Support;

/**
 * ข้อความแสดงบนหน้าติดตามรถพอร์ทัลลูกค้า
 */
final class PortalVehicleTrackMessages
{
    public const SITUATION_LIVE = 'live';

    public const SITUATION_QUEUED = 'queued';

    public const SITUATION_PENDING = 'pending';

    public const SITUATION_ARRIVED = 'arrived';

    public const SITUATION_FINISHED = 'finished';

    public const SITUATION_NO_JOB = 'no_job';

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function live(string $phaseLabel): array
    {
        return self::liveMobile($phaseLabel);
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function liveMobile(string $phaseLabel): array
    {
        return [
            'situation' => self::SITUATION_LIVE,
            'headline' => 'รถกำลังเดินทางมาโรงพยาบาลของท่าน',
            'detail' => 'สถานะปัจจุบัน: '.$phaseLabel.' · ตำแหน่งบนแผนที่จากมือถือพนักงาน',
            'subline' => 'ท่านจะได้รับแจ้งเตือนทาง LINE เมื่อใกล้ถึงและเมื่อถึงหน้างาน',
            'badge_class' => 'portal-track-info--live',
            'show_vehicle' => true,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function pendingWithTestMap(?string $plannedTime): array
    {
        $detail = 'วันนี้มีรายการเก็บขนตามแผน';
        if ($plannedTime) {
            $detail .= ' (เวลาเข้าตามแผน '.$plannedTime.')';
        }
        $detail .= ' · แผนที่แสดงตำแหน่งตัวอย่างจากการตั้งค่าทดสอบ (รอ GPS จริงจากแอป)';

        return [
            'situation' => self::SITUATION_PENDING,
            'headline' => 'ตำแหน่งตัวอย่างบนแผนที่',
            'detail' => $detail,
            'subline' => 'เมื่อทีมออกเดินทางจริง ท่านจะได้รับแจ้งเตือนทาง LINE · หลังเช็คอินจะใช้พิกัดจากมือถือ',
            'badge_class' => 'portal-track-info--pending',
            'show_vehicle' => true,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function liveWithTestMap(string $phaseLabel): array
    {
        return [
            'situation' => self::SITUATION_LIVE,
            'headline' => 'รถกำลังเดินทางมาโรงพยาบาลของท่าน',
            'detail' => 'สถานะปัจจุบัน: '.$phaseLabel.' · แผนที่แสดงตำแหน่งตัวอย่างจากการตั้งค่าทดสอบ (รอ GPS จริงจากแอป)',
            'subline' => 'ท่านจะได้รับแจ้งเตือนทาง LINE เมื่อใกล้ถึง · หลังเช็คอินจะใช้พิกัดจากมือถือ',
            'badge_class' => 'portal-track-info--live',
            'show_vehicle' => true,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function arrivedWithMobile(): array
    {
        return [
            'situation' => self::SITUATION_ARRIVED,
            'headline' => 'รถถึงโรงพยาบาลแล้ว',
            'detail' => 'แสดงตำแหน่งล่าสุดจากมือถือพนักงาน (หลังเช็คอิน)',
            'subline' => 'เมื่อจบงานที่โรงพยาบาล ท่านจะได้รับแจ้งเตือนทาง LINE ตามขั้นตอนของบริการ',
            'badge_class' => 'portal-track-info--arrived',
            'show_vehicle' => true,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function queued(string $otherHospitalName, bool $hasJobToday): array
    {
        return self::servingOtherCustomer($hasJobToday, $otherHospitalName);
    }

    /**
     * ทีมปฏิบัติงานที่ลูกค้ารายอื่น — ลูกค้ารอคิว
     *
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function servingOtherCustomer(bool $hasJobToday = true, ?string $otherHospitalName = null): array
    {
        $detail = 'ท่านจะได้รับการแจ้งเตือนเมื่อพนักงานเดินทางไปหาท่าน';
        if ($otherHospitalName) {
            $detail .= ' (ขณะนี้ทีมอยู่ที่ '.$otherHospitalName.')';
        }

        $subline = $hasJobToday
            ? 'ระบบจะแจ้งเตือนทาง LINE ทันทีเมื่อพนักงานกดเริ่มเดินทางมาที่โรงพยาบาลของท่าน'
            : 'หากวันนี้มีรายการเก็บขนตามแผน ท่านจะได้รับแจ้งเตือนทาง LINE เมื่อพนักงานออกเดินทางมา';

        return [
            'situation' => self::SITUATION_QUEUED,
            'headline' => 'พนักงานกำลังปฏิบัติงาน',
            'detail' => $detail,
            'subline' => $subline,
            'badge_class' => 'portal-track-info--queued',
            'show_vehicle' => true,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function pending(?string $plannedTime): array
    {
        $detail = 'วันนี้มีรายการเก็บขนตามแผน';
        if ($plannedTime) {
            $detail .= ' (เวลาเข้าตามแผน '.$plannedTime.')';
        }

        return [
            'situation' => self::SITUATION_PENDING,
            'headline' => 'รอทีมเริ่มเดินทางมา',
            'detail' => $detail,
            'subline' => 'เมื่อรถออกเดินทาง ท่านจะได้รับแจ้งเตือนทาง LINE ทันที และจะเห็นตำแหน่งรถบนแผนที่นี้',
            'badge_class' => 'portal-track-info--pending',
            'show_vehicle' => false,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function arrived(): array
    {
        return [
            'situation' => self::SITUATION_ARRIVED,
            'headline' => 'รถถึงโรงพยาบาลแล้ว',
            'detail' => 'ทีมกำลังปฏิบัติงานเก็บขนที่หน้างาน — ไม่แสดงตำแหน่งระหว่างทางอีกต่อไป',
            'subline' => 'เมื่อจบงานที่โรงพยาบาล ท่านจะได้รับแจ้งเตือนทาง LINE ตามขั้นตอนของบริการ',
            'badge_class' => 'portal-track-info--arrived',
            'show_vehicle' => false,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function finished(string $detailMessage): array
    {
        return [
            'situation' => self::SITUATION_FINISHED,
            'headline' => 'จบการเก็บขนที่โรงพยาบาลแล้ว',
            'detail' => $detailMessage,
            'subline' => 'ขอบคุณที่ใช้บริการ TES — หากมีงานครั้งถัดไป ท่านจะได้รับแจ้งเตือนทาง LINE ตามปกติ',
            'badge_class' => 'portal-track-info--finished',
            'show_vehicle' => false,
        ];
    }

    /**
     * @return array{situation: string, headline: string, detail: string, subline: string, badge_class: string, show_vehicle: bool}
     */
    public static function noJob(): array
    {
        return [
            'situation' => self::SITUATION_NO_JOB,
            'headline' => 'วันนี้ยังไม่มีรายการเก็บขนที่ติดตามได้',
            'detail' => 'เมื่อมีงานเก็บขนตามแผนและรถเริ่มเดินทาง ข้อมูลจะแสดงบนหน้านี้',
            'subline' => 'ท่านจะได้รับแจ้งเตือนทาง LINE เมื่อทีมออกเดินทางมา',
            'badge_class' => 'portal-track-info--idle',
            'show_vehicle' => false,
        ];
    }
}
