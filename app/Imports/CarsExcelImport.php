<?php

namespace App\Imports;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CarsExcelImport
{
    private const CAR_NO_HEADER = 'ป้ายทะเบียน';

    private const CAR_ID_HEADER = 'ID';

    private const WORK_ROUTES_HEADER = 'สายงาน';

    /**
     * @return array{
     *   exported_at: string,
     *   cars: list<array{car_no: ?string, car_id: ?int, route_codes: list<string>}>
     * }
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
        $carNoCol = $this->findColumnIndex($headerRow, self::CAR_NO_HEADER);
        $carIdCol = $this->findColumnIndex($headerRow, self::CAR_ID_HEADER);
        $routesCol = $this->findColumnIndex($headerRow, self::WORK_ROUTES_HEADER);

        if ($routesCol === null || ($carNoCol === null && $carIdCol === null)) {
            throw ValidationException::withMessages([
                'file' => 'ไฟล์ Excel ไม่ถูกต้อง — ต้องมีคอลัมน์「ป้ายทะเบียน」หรือ「ID」และ「สายงาน」',
            ]);
        }

        $cars = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = $sheet->rangeToArray('A'.$row.':'.$highestCol.$row, null, true, true, false)[0] ?? [];

            $carNo = $this->normalizeCarNo($carNoCol !== null ? ($rowData[$carNoCol] ?? null) : null);
            $carId = $this->normalizeCarId($carIdCol !== null ? ($rowData[$carIdCol] ?? null) : null);
            $routeCodes = $this->parseRouteCodes((string) ($rowData[$routesCol] ?? ''));

            if ($carNo === null && $carId === null) {
                continue;
            }

            if ($routeCodes === [] && $carNo === null && $carId === null) {
                continue;
            }

            $cars[] = [
                'car_no' => $carNo,
                'car_id' => $carId,
                'route_codes' => $routeCodes,
            ];
        }

        if ($cars === []) {
            throw ValidationException::withMessages([
                'file' => 'ไม่พบข้อมูลรถในไฟล์',
            ]);
        }

        return [
            'exported_at' => now()->toIso8601String(),
            'cars' => $cars,
        ];
    }

    /**
     * @param  list<mixed>  $headerRow
     */
    private function findColumnIndex(array $headerRow, string $label): ?int
    {
        foreach ($headerRow as $index => $value) {
            if (trim((string) $value) === $label) {
                return (int) $index;
            }
        }

        return null;
    }

    private function normalizeCarNo(mixed $value): ?string
    {
        $carNo = trim((string) ($value ?? ''));
        if ($carNo === '' || $carNo === '—' || strcasecmp($carNo, 'N/A') === 0) {
            return null;
        }

        return $carNo;
    }

    private function normalizeCarId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    /**
     * @return list<string>
     */
    private function parseRouteCodes(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/\s*[,，、\/]\s*/u', $raw) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts))));
    }
}
