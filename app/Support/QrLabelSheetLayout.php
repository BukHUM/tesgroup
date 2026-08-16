<?php

namespace App\Support;

/**
 * A4 QR sticker sheet metrics for DomPDF.
 * Keeps a fixed 4×N grid inside one page (no overflow / phantom pages).
 */
final class QrLabelSheetLayout
{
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

        // Must match @page margin in the stylesheets (8mm top + 8mm bottom).
        $usableMm = 297.0 - 16.0;
        $headerMm = $hasHeader ? 15.0 : 0.0;
        $footerMm = $showPageNo ? 3.0 : 0.0;
        $gridMm = max(1.0, $usableMm - $headerMm - $footerMm);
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
