<?php

namespace App\Support;

/**
 * ประเภทการคิดเงินต่อโรงพยาบาล — map จาก legacy payment_type1 ใน TES เดิม
 */
final class HospitalBillingRateType
{
    public const PER_TRIP = 'per_trip';

    public const PER_KG = 'per_kg';

    public const MONTHLY_FLAT = 'monthly_flat';

    /** @var array<string, string> */
    private const KEY_TO_LEGACY_LABEL = [
        self::PER_TRIP => 'เหมาจ่ายล่วงหน้า',
        self::PER_KG => 'ราคาต่อกิโลกรัม',
        self::MONTHLY_FLAT => 'เหมาจ่ายรายเดือน',
    ];

    /** @var array<string, string> */
    private const LEGACY_LABEL_TO_KEY = [
        'เหมาจ่ายล่วงหน้า' => self::PER_TRIP,
        'ราคาต่อกิโลกรัม' => self::PER_KG,
        'เหมาจ่ายรายเดือน' => self::MONTHLY_FLAT,
    ];

    /**
     * @return array<string, string> key => label ภาษาไทย
     */
    public static function options(): array
    {
        return self::KEY_TO_LEGACY_LABEL;
    }

    public static function labelForKey(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        return self::KEY_TO_LEGACY_LABEL[$key] ?? null;
    }

    public static function keyFromLegacyLabel(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }

        $label = trim($label);
        if ($label === '') {
            return null;
        }

        return self::LEGACY_LABEL_TO_KEY[$label] ?? null;
    }

    public static function legacyLabelFromKey(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        return self::KEY_TO_LEGACY_LABEL[$key] ?? null;
    }

    public static function isKnownKey(?string $key): bool
    {
        return $key !== null && $key !== '' && isset(self::KEY_TO_LEGACY_LABEL[$key]);
    }

    public static function amountUnitLabel(?string $key): ?string
    {
        return match ($key) {
            self::PER_TRIP => 'บาท/เที่ยว',
            self::PER_KG => 'บาท/กก.',
            self::MONTHLY_FLAT => 'บาท/เดือน',
            default => null,
        };
    }

    public static function formulaSummary(?string $key): ?string
    {
        return match ($key) {
            self::PER_TRIP => 'จำนวนเงินคงที่ × 1 รายการที่เสร็จสิ้น',
            self::PER_KG => 'น้ำหนักมูลฝอย (กก.) × อัตราต่อกิโลกรัม',
            self::MONTHLY_FLAT => 'จำนวนเงินคงที่ต่อเดือน (ไม่ขึ้นกับจำนวนเที่ยว)',
            default => null,
        };
    }
}
