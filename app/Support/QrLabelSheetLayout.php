<?php

namespace App\Support;

/**
 * A4 QR sticker sheet metrics for DomPDF.
 * Keeps a fixed 4×N grid inside one page (no overflow / phantom pages).
 *
 * Margins must match @page in the qr-labels stylesheets:
 *   margin: 10mm 12mm;  → usable height = 297 − 20 = 277mm
 */
final class QrLabelSheetLayout
{
    public const PAGE_HEIGHT_MM = 297.0;

    public const MARGIN_TOP_MM = 10.0;

    public const MARGIN_BOTTOM_MM = 10.0;

    public const MARGIN_LEFT_MM = 12.0;

    public const MARGIN_RIGHT_MM = 12.0;

    /** Reserved for title + logo row on first sheet. */
    public const HEADER_MM = 18.0;

    public const FOOTER_MM = 4.0;

    /** DomPDF rounding / border fudge so sheets never spill onto a blank page. */
    public const SAFETY_MM = 3.0;

    /**
     * @param  list<mixed>  $pageItems
     * @return array{
     *     rowsData: list<list<mixed>>,
     *     cellHeightMm: float,
     *     qrDisplayMm: float,
     *     hasHeader: bool,
     *     showPageNo: bool
     * }
     */
    public static function forPage(
        int $pageIndex,
        array $pageItems,
        int $cols,
        int $rows,
        float $qrMm,
        int $totalPages,
    ): array {
        $cols = max(1, $cols);
        $rows = max(1, $rows);

        $rowsData = array_chunk($pageItems, $cols);
        while (count($rowsData) < $rows) {
            $rowsData[] = array_fill(0, $cols, null);
        }
        foreach ($rowsData as &$gridRow) {
            while (count($gridRow) < $cols) {
                $gridRow[] = null;
            }
        }
        unset($gridRow);
        $rowsData = array_slice($rowsData, 0, $rows);

        $hasHeader = $pageIndex === 0;
        $showPageNo = $totalPages > 1;

        $usableMm = self::PAGE_HEIGHT_MM - self::MARGIN_TOP_MM - self::MARGIN_BOTTOM_MM;
        $headerMm = $hasHeader ? self::HEADER_MM : 0.0;
        $footerMm = $showPageNo ? self::FOOTER_MM : 0.0;
        $gridMm = max(1.0, $usableMm - $headerMm - $footerMm - self::SAFETY_MM);
        $cellHeightMm = $gridMm / $rows;
        // Code (+ subtitle) + route need ~11mm; shrink QR only if the cell is tight.
        $qrDisplayMm = min($qrMm, max(18.0, $cellHeightMm - 11.0));

        return [
            'rowsData' => $rowsData,
            'cellHeightMm' => $cellHeightMm,
            'qrDisplayMm' => $qrDisplayMm,
            'hasHeader' => $hasHeader,
            'showPageNo' => $showPageNo,
        ];
    }
}
