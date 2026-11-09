<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleKind: string
{
    case Pickup = 'pickup';
    case Truck4w = 'truck_4w';
    case Truck6w = 'truck_6w';
    case Head10w = 'head_10w';
    case Head = 'head';
    case Trailer = 'trailer';
    case Truck = 'truck';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'กระบะ',
            self::Truck4w => 'บรรทุก 4 ล้อ',
            self::Truck6w => 'บรรทุก 6 ล้อ',
            self::Head10w => 'สิบล้อ',
            self::Head => 'หัวพ่วง',
            self::Trailer => 'ตัวพ่วง',
            self::Truck => 'รถทั่วไป',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** ชนิดที่นับเป็น "หัวรถ" เวลาแยกน้ำหนัก Manifest หัว/พ่วง และจัดกลุ่มช่องทะเบียนหัวรถ */
    public function countsAsHead(): bool
    {
        return in_array($this, [self::Head, self::Head10w], true);
    }

    public function isTrailer(): bool
    {
        return $this === self::Trailer;
    }

    /** @return list<string> ค่าที่จัดเป็นกลุ่มหลักของช่องทะเบียนหัวรถ (เรียงตามลำดับที่อยากให้แสดง) */
    public static function headGroupValues(): array
    {
        return [self::Head->value, self::Head10w->value];
    }

    /** @return list<string> ค่าที่จัดเป็นกลุ่มหลักของช่องพ่วง */
    public static function trailerGroupValues(): array
    {
        return [self::Trailer->value];
    }

    public static function tryFromValue(?string $value): ?self
    {
        return $value !== null && $value !== '' ? self::tryFrom($value) : null;
    }

    /** ป้ายภาษาไทยของค่าที่เก็บในฐานข้อมูล (null ถ้ายังไม่กำหนดหรือค่าไม่รู้จัก) */
    public static function labelOf(?string $value): ?string
    {
        return self::tryFromValue($value)?->label();
    }

    public function canReceiveTransferLoad(): bool
    {
        return true;
    }
}
