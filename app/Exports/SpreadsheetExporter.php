<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetExporter
{
    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, mixed>>|array<int, array<int, mixed>>  $rows
     */
    public static function download(
        array $headers,
        Collection|array $rows,
        string $filename,
        string $sheetTitle = 'Sheet1'
    ): StreamedResponse {
        $spreadsheet = self::buildSpreadsheet($headers, $rows, $sheetTitle);

        return response()->streamDownload(
            static function () use ($spreadsheet) {
                (new Xlsx($spreadsheet))->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, mixed>>|array<int, array<int, mixed>>  $rows
     */
    public static function saveToFile(
        array $headers,
        Collection|array $rows,
        string $path,
        string $sheetTitle = 'Sheet1'
    ): void {
        (new Xlsx(self::buildSpreadsheet($headers, $rows, $sheetTitle)))->save($path);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, mixed>>|array<int, array<int, mixed>>  $rows
     */
    public static function buildSpreadsheet(array $headers, Collection|array $rows, string $sheetTitle = 'Sheet1'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        foreach ($headers as $col => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col + 1).'1', $label);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2563EB'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowNum = 2;
        foreach ($rows as $row) {
            $sheet->fromArray(array_values($row), null, 'A'.$rowNum);
            $rowNum++;
        }

        foreach (range(1, count($headers)) as $colIndex) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        if ($rowNum > 2) {
            $sheet->setAutoFilter("A1:{$lastCol}".($rowNum - 1));
        }

        return $spreadsheet;
    }
}
