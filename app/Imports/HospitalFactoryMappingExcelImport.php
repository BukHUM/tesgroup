<?php

namespace App\Imports;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class HospitalFactoryMappingExcelImport
{
    private const HOSPITAL_ID_HEADER = 'ID รพ.';

    private const PRIMARY_FACTORY_HEADER = 'โรงกำจัดหลัก';

    /**
     * @return list<array{hospital_id: int, factory_label: string}>
     */
    public function parsePayloadFromPath(string $path): array
    {
        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'file' => 'ไม่สามารถอ่านไฟล์ Excel ได้',
            ]);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $sheet->getHighestDataRow();
        $highestCol = $sheet->getHighestDataColumn();

        if ($highestRow < 2) {
            throw ValidationException::withMessages([
                'file' => 'ไฟล์ Excel ไม่มีข้อมูล',
            ]);
        }

        $headerRow = $sheet->rangeToArray('A1:'.$highestCol.'1', null, true, true, false)[0] ?? [];
        $hospitalIdCol = $this->findColumnIndex($headerRow, self::HOSPITAL_ID_HEADER);
        $factoryCol = $this->findColumnIndex($headerRow, self::PRIMARY_FACTORY_HEADER);

        if ($hospitalIdCol === null || $factoryCol === null) {
            throw ValidationException::withMessages([
                'file' => 'ไฟล์ Excel ไม่ถูกต้อง — ต้องมีคอลัมน์「'.self::HOSPITAL_ID_HEADER.'」และ「'.self::PRIMARY_FACTORY_HEADER.'」',
            ]);
        }

        $rows = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = $sheet->rangeToArray('A'.$row.':'.$highestCol.$row, null, true, true, false)[0] ?? [];
            $hospitalId = (int) ($rowData[$hospitalIdCol] ?? 0);
            if ($hospitalId < 1) {
                continue;
            }

            $factoryLabel = trim((string) ($rowData[$factoryCol] ?? ''));
            if ($factoryLabel === '' || $factoryLabel === '—') {
                $factoryLabel = '';
            }

            $rows[] = [
                'hospital_id' => $hospitalId,
                'factory_label' => $factoryLabel,
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'ไม่พบข้อมูลโรงพยาบาลในไฟล์',
            ]);
        }

        return $rows;
    }

    /**
     * @param  list<mixed>  $headerRow
     */
    private function findColumnIndex(array $headerRow, string $label): ?int
    {
        foreach ($headerRow as $index => $cell) {
            if (trim((string) $cell) === $label) {
                return (int) $index;
            }
        }

        return null;
    }
}
