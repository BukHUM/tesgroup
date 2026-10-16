<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Shared Thai font paths for DomPDF report documents.
 *
 * TH Sarabun New only — DomPDF does not apply full Thai OpenType GPOS, so
 * modern fonts (e.g. IBM Plex) stack vowels/tone marks incorrectly.
 * Bold uses the same file as regular to avoid mixing font families.
 */
final class ReportPdfFont
{
    /** CSS / DomPDF @font-face family name (no spaces). */
    public const FAMILY = 'thsarabun';

    public static function family(): string
    {
        return self::FAMILY;
    }

    public static function regularPath(): string
    {
        return self::firstReadable([
            resource_path('fonts/THSarabunNew.ttf'),
            storage_path('fonts/Sarabun-Regular.ttf'),
        ]);
    }

    public static function boldPath(): string
    {
        // Same file as regular — THSarabunNew has no separate Bold in this repo.
        return self::regularPath();
    }

    /**
     * @return array{fontFamily: string, fontRegular: string, fontBold: string}
     */
    public static function viewData(): array
    {
        return [
            'fontFamily' => self::FAMILY,
            'fontRegular' => self::regularPath(),
            'fontBold' => self::boldPath(),
        ];
    }

    /**
     * @param  list<string>  $paths
     */
    private static function firstReadable(array $paths): string
    {
        foreach ($paths as $path) {
            if (is_readable($path)) {
                return str_replace('\\', '/', $path);
            }
        }

        $fallback = $paths[0] ?? storage_path('fonts/Sarabun-Regular.ttf');

        return str_replace('\\', '/', $fallback);
    }
}
