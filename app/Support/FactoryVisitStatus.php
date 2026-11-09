<?php

namespace App\Support;

/**
 * สถานะรอบรับรถเข้าโรงกำจัด — ดู docs/PLAN_OPERATIONAL_DASHBOARD_FACTORY_WORKFLOW.md
 */
final class FactoryVisitStatus
{
    public const ARRIVED = 'arrived';

    public const GROSS_WEIGHED = 'gross_weighed';

    public const UNLOADED = 'unloaded';

    public const TARE_WEIGHED = 'tare_weighed';

    public const PENDING_APPROVAL = 'pending_approval';

    public const APPROVED = 'approved';

    public const CLOSED = 'closed';

    /** @var array<string, string> */
    public const LABELS = [
        self::ARRIVED => 'รับรถเข้า',
        self::GROSS_WEIGHED => 'ชั่งรถมีของแล้ว',
        self::UNLOADED => 'ลงถังแล้ว',
        self::TARE_WEIGHED => 'ชั่งรถเปล่าแล้ว',
        self::PENDING_APPROVAL => 'รออนุมัติ',
        self::APPROVED => 'อนุมัติแล้ว',
        self::CLOSED => 'ปิดรอบ',
    ];

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    /** @return list<string> */
    public static function openStatuses(): array
    {
        return [
            self::ARRIVED,
            self::GROSS_WEIGHED,
            self::UNLOADED,
            self::TARE_WEIGHED,
            self::PENDING_APPROVAL,
            self::APPROVED,
        ];
    }

    /**
     * คิวเจ้าหน้าที่โรง — ชั่งทั้งคันครบแล้ว รออนุมัติ (ไม่รวมขั้นคนขับ: รับรถเข้า/ชั่งระหว่างทาง)
     *
     * @return list<string>
     */
    public static function opsApprovalQueueStatuses(): array
    {
        return [
            self::TARE_WEIGHED,
            self::PENDING_APPROVAL,
        ];
    }

    /**
     * @deprecated use opsApprovalQueueStatuses()
     *
     * @return list<string>
     */
    public static function actionableStatuses(): array
    {
        return self::opsApprovalQueueStatuses();
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function isOpen(string $status): bool
    {
        return in_array($status, self::openStatuses(), true);
    }

    public static function isClosed(string $status): bool
    {
        return $status === self::CLOSED;
    }

    /**
     * สถานะรอบที่คนขับชั่งทั้งคันครบแล้ว (รออนุมัติ / อนุมัติ / ปิด)
     * ใช้ร่วมกับ DriverWeighCompleteScope และเที่ยวส่งต่อ
     *
     * @return list<string>
     */
    public static function driverWeighCompleteStatuses(): array
    {
        return [
            self::TARE_WEIGHED,
            self::PENDING_APPROVAL,
            self::APPROVED,
            self::CLOSED,
        ];
    }

    /**
     * Driver finished gross → unload → tare in the factory visit wizard.
     */
    public static function isWeighingComplete(?string $status, mixed $tareWeightKg): bool
    {
        if ($tareWeightKg !== null && $tareWeightKg !== '') {
            return true;
        }

        return in_array((string) $status, self::driverWeighCompleteStatuses(), true);
    }

    /**
     * @return array{net: ?float, delta: ?float}
     */
    public static function computeWeights(?float $gross, ?float $tare, ?float $sumWaste): array
    {
        $net = ($gross !== null && $tare !== null)
            ? round($gross - $tare, 2)
            : null;

        $delta = ($net !== null && $sumWaste !== null)
            ? round($net - $sumWaste, 2)
            : null;

        return ['net' => $net, 'delta' => $delta];
    }
}
