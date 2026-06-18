<?php

namespace App\Imports;

use App\Support\UserIdentifierNormalizer;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UsersExcelImport
{
    private const USER_CODE_HEADER = 'รหัสพนักงาน';

    private const UNAME_HEADER = 'ชื่อผู้ใช้';

    private const FULL_NAME_HEADER = 'ชื่อ-นามสกุล';

    private const WORK_ROUTES_HEADER = 'สายงานที่ดูแล';

    /**
     * @return array{
     *   exported_at: string,
     *   users: list<array{user_code: ?string, uname: ?string, full_name: ?string, route_codes: list<string>}>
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
        $userCodeCol = $this->findColumnIndex($headerRow, self::USER_CODE_HEADER);
        $unameCol = $this->findColumnIndex($headerRow, self::UNAME_HEADER);
        $fullNameCol = $this->findColumnIndex($headerRow, self::FULL_NAME_HEADER);
        $routesCol = $this->findColumnIndex($headerRow, self::WORK_ROUTES_HEADER);

        if ($routesCol === null || ($userCodeCol === null && $unameCol === null && $fullNameCol === null)) {
            throw ValidationException::withMessages([
                'file' => 'ไฟล์ Excel ไม่ถูกต้อง — ต้องมีคอลัมน์「ชื่อผู้ใช้」หรือ「รหัสพนักงาน」และ「สายงานที่ดูแล」',
            ]);
        }

        $users = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = $sheet->rangeToArray('A'.$row.':'.$highestCol.$row, null, true, true, false)[0] ?? [];

            $userCode = UserIdentifierNormalizer::userCode(
                $userCodeCol !== null ? ($rowData[$userCodeCol] ?? null) : null,
            );
            $uname = UserIdentifierNormalizer::uname(
                $unameCol !== null ? ($rowData[$unameCol] ?? null) : '',
            );
            $fullName = trim((string) ($fullNameCol !== null ? ($rowData[$fullNameCol] ?? '') : ''));
            $routeCodes = $this->parseRouteCodes((string) ($rowData[$routesCol] ?? ''));

            if ($userCode === null && $uname === '' && $fullName === '') {
                continue;
            }

            if ($routeCodes === [] && $fullName === '' && $uname === '' && $userCode === null) {
                continue;
            }

            $users[] = [
                'user_code' => $userCode,
                'uname' => $uname !== '' ? $uname : null,
                'full_name' => $fullName !== '' ? $fullName : null,
                'route_codes' => $routeCodes,
            ];
        }

        if ($users === []) {
            throw ValidationException::withMessages([
                'file' => 'ไม่พบข้อมูลพนักงานในไฟล์',
            ]);
        }

        return [
            'exported_at' => now()->toIso8601String(),
            'users' => $users,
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

    /**
     * @return list<string>
     */
    private function parseRouteCodes(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return collect(preg_split('/\s*,\s*/u', $raw) ?: [])
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn ($value) => $value !== '')
            ->unique()
            ->values()
            ->all();
    }
}
