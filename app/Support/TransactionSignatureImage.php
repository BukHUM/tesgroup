<?php

namespace App\Support;

use Illuminate\Support\Str;

class TransactionSignatureImage
{
    /**
     * แปลงค่า sign_image (base64 หรือ data URI) เป็น src สำหรับแสดงบนเว็บ
     */
    public static function toDataUri(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);

        if (Str::startsWith($raw, 'data:image/')) {
            return self::normalizeDataUri($raw);
        }

        if (! self::looksLikeBase64Image($raw)) {
            return null;
        }

        $clean = preg_replace('/\s+/', '', $raw) ?? $raw;
        $binary = base64_decode($clean, true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $mime = self::detectMimeType($binary);
        if ($mime === null) {
            return null;
        }

        return 'data:'.$mime.';base64,'.$clean;
    }

    private static function normalizeDataUri(string $raw): ?string
    {
        if (! preg_match('/^data:image\/(png|jpe?g|gif|webp);base64,([A-Za-z0-9+\/=\s]+)$/is', $raw, $matches)) {
            return null;
        }

        $mime = strtolower($matches[1]) === 'jpg' ? 'jpeg' : strtolower($matches[1]);
        $clean = preg_replace('/\s+/', '', $matches[2]) ?? $matches[2];
        $binary = base64_decode($clean, true);
        if ($binary === false || self::detectMimeType($binary) === null) {
            return null;
        }

        return 'data:image/'.$mime.';base64,'.$clean;
    }

    private static function looksLikeBase64Image(string $raw): bool
    {
        if (strlen($raw) < 80) {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9+\/=\s]+$/', $raw);
    }

    private static function detectMimeType(string $binary): ?string
    {
        if (str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }

        if (str_starts_with($binary, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if (str_starts_with($binary, 'GIF87a') || str_starts_with($binary, 'GIF89a')) {
            return 'image/gif';
        }

        if (strlen($binary) >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        return null;
    }
}
