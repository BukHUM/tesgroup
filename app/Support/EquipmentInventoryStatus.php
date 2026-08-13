<?php

namespace App\Support;

/**
 * สถานะคลังอุปกรณ์: ปริ๊นเตอร์ / เครื่องชั่ง / เครื่องแปลงไฟ
 */
final class EquipmentInventoryStatus
{
    public const ACTIVE = 'active';

    public const MAINTENANCE = 'maintenance';

    public const SPARE = 'spare';

    public const INACTIVE = 'inactive';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::ACTIVE => 'ใช้งาน',
            self::MAINTENANCE => 'ซ่อมบำรุง',
            self::SPARE => 'เครื่องสำรอง',
            self::INACTIVE => 'หยุดใช้งาน',
        ];
    }

    public static function label(?string $status): string
    {
        return self::labels()[$status] ?? 'ไม่ระบุ';
    }

    public static function validationRule(): string
    {
        return 'required|in:'.implode(',', array_keys(self::labels()));
    }

    /**
     * @return array{0: string, 1: string} [label, badge classes]
     */
    public static function badge(?string $status): array
    {
        return match ($status) {
            self::ACTIVE => [self::label(self::ACTIVE), 'bg-success-100 text-success-800'],
            self::MAINTENANCE => [self::label(self::MAINTENANCE), 'bg-warning-100 text-warning-800'],
            self::SPARE => [self::label(self::SPARE), 'bg-sky-100 text-sky-800'],
            self::INACTIVE => [self::label(self::INACTIVE), 'bg-gray-100 text-gray-800'],
            default => ['ไม่ระบุ', 'bg-gray-100 text-gray-800'],
        };
    }

    /**
     * @return array{0: string, 1: string} [label, badge classes] สำหรับหน้า show
     */
    public static function showBadge(?string $status): array
    {
        return match ($status) {
            self::ACTIVE => [self::label(self::ACTIVE), 'bg-green-100 text-green-800'],
            self::MAINTENANCE => [self::label(self::MAINTENANCE), 'bg-yellow-100 text-yellow-800'],
            self::SPARE => [self::label(self::SPARE), 'bg-sky-100 text-sky-800'],
            self::INACTIVE => [self::label(self::INACTIVE), 'bg-red-100 text-red-800'],
            default => ['ไม่ระบุ', 'bg-gray-100 text-gray-800'],
        };
    }

    public static function statsSelectSql(): string
    {
        return "
                COUNT(*) as total,
                SUM(CASE WHEN status = '".self::ACTIVE."' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = '".self::MAINTENANCE."' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = '".self::SPARE."' THEN 1 ELSE 0 END) as spare,
                SUM(CASE WHEN status = '".self::INACTIVE."' THEN 1 ELSE 0 END) as inactive
            ";
    }

    /**
     * @param  array{total?: int, active?: int, maintenance?: int, spare?: int, inactive?: int}  $stats
     */
    public static function paginatorTotal(?string $status, array $stats): int
    {
        if ($status === null || $status === '') {
            return (int) ($stats['total'] ?? 0);
        }

        return (int) ($stats[$status] ?? $stats['total'] ?? 0);
    }
}
