<?php

namespace App\Support;

final class MobileDeviceId
{
    /** Android serial / emulator / iOS vendor id — allow dots, dashes, colons. */
    public const VALIDATION_PATTERN = '/^[0-9A-Za-z.\-_+:\/]+$/';

    public const MIN_LENGTH = 4;

    public const MAX_LENGTH = 32;

    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return strtoupper($value);
    }

    public static function isValid(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        $len = strlen($value);

        return $len >= self::MIN_LENGTH
            && $len <= self::MAX_LENGTH
            && preg_match(self::VALIDATION_PATTERN, $value) === 1;
    }

    public static function mask(?string $value): ?string
    {
        $value = self::normalize($value);
        if ($value === null) {
            return null;
        }

        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($value, 0, 2).str_repeat('*', max(1, $len - 4)).substr($value, -2);
    }

    /**
     * ข้อความเมื่อ IMEI ถูกผูกกับผู้ใช้อื่นแล้ว — null ถ้าไม่ซ้ำ
     */
    public static function duplicateAssignmentMessage(?string $deviceId, ?int $ignoreUserId = null): ?string
    {
        $normalized = self::normalize($deviceId);
        if ($normalized === null) {
            return null;
        }

        $query = \App\Models\User::query()
            ->where('mobile_device_id', $normalized)
            ->where('inactive', 0);

        if ($ignoreUserId !== null && $ignoreUserId > 0) {
            $query->where('id', '!=', $ignoreUserId);
        }

        $existing = $query->first(['id', 'full_name', 'uname', 'user_code']);
        if ($existing === null) {
            return null;
        }

        $name = trim((string) ($existing->full_name ?? ''));
        if ($name === '') {
            $name = trim((string) ($existing->uname ?? ''));
        }
        $code = trim((string) ($existing->user_code ?? $existing->uname ?? ''));

        $who = $name !== '' ? $name : 'ผู้ใช้อื่น';
        if ($code !== '' && $code !== $name) {
            $who .= " ({$code})";
        }

        return "IMEI / รหัสเครื่อง {$normalized} ถูกใช้โดย {$who} แล้ว";
    }
}
