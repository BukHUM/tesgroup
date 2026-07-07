<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Support\UserIdentifierNormalizer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LegacyUserLevelSyncService
{
    /**
     * รหัสแผนกในระบบใหม่ (tb_department.dep_id) ที่รองรับจาก legacy user_level
     *
     * @var array<string, string>
     */
    public const KNOWN_DEPARTMENTS = [
        '101' => 'พนักงานเก็บขน',
        '201' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ EQM',
        '301' => 'ผู้บริหารฝ่าย EQM',
        '401' => 'ฝ่ายบริหาร',
        '501' => 'พนักงานขับรถ',
        '601' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ PQM',
    ];

    public function findLatestUserCsv(string $dataLogDir): ?string
    {
        $pattern = rtrim($dataLogDir, '/\\').DIRECTORY_SEPARATOR.'tb_user_*.csv';
        $files = glob($pattern);
        if ($files === false || $files === []) {
            return null;
        }

        usort($files, fn (string $a, string $b) => strcmp($b, $a));

        return $files[0];
    }

    public function normalizeDepId(?string $raw): ?string
    {
        $value = trim((string) $raw, " \t\n\r\0\x0B\"'");
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $value)) {
            return str_pad($value, 3, '0', STR_PAD_LEFT);
        }

        return strtoupper($value);
    }

    /**
     * @return array<int, array{id: int, dep_id: ?string, uname: string, user_code: ?string}>
     */
    public function readRowsFromCsv(string $csvPath): array
    {
        if (! is_file($csvPath)) {
            throw new RuntimeException("ไม่พบ CSV: {$csvPath}");
        }

        $rows = [];
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException("เปิด CSV ไม่ได้: {$csvPath}");
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException("CSV ว่าง: {$csvPath}");
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            if (! is_array($data) || ! isset($data['id'])) {
                continue;
            }

            $id = (int) $data['id'];
            if ($id <= 0) {
                continue;
            }

            $rows[$id] = [
                'id' => $id,
                'dep_id' => $this->normalizeDepId($data['user_level'] ?? null),
                'uname' => trim((string) ($data['uname'] ?? '')),
                'user_code' => UserIdentifierNormalizer::userCode($data['user_code'] ?? null),
            ];
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<string, true>
     */
    public function activeDepartmentIds(): array
    {
        if (! SchemaCache::hasTable('tb_department')) {
            return [];
        }

        $map = [];
        foreach (DB::table('tb_department')->where('inactive', 0)->pluck('dep_id') as $depId) {
            $normalized = $this->normalizeDepId((string) $depId);
            if ($normalized !== null) {
                $map[$normalized] = true;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, array{id: int, dep_id: ?string, uname: string}>  $csvRows
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   skipped_same: int,
     *   skipped_empty: int,
     *   skipped_unknown_dep: int,
     *   not_found: int
     * }
     */
    public function buildPlan(array $csvRows, bool $onlyChanged = true, ?int $onlyUserId = null): array
    {
        $activeDeps = $this->activeDepartmentIds();
        $plannedByUser = [];
        $skippedSame = 0;
        $skippedEmpty = 0;
        $skippedUnknownDep = 0;
        $notFound = 0;

        ksort($csvRows);

        foreach ($csvRows as $row) {
            if ($onlyUserId !== null && (int) $row['id'] !== $onlyUserId) {
                continue;
            }

            $depId = $row['dep_id'];
            if ($depId === null) {
                $skippedEmpty++;

                continue;
            }

            if ($activeDeps !== [] && ! isset($activeDeps[$depId])) {
                $skippedUnknownDep++;

                continue;
            }

            $user = $this->findUserForCsvRow($row);
            if ($user === null) {
                $notFound++;

                continue;
            }

            $currentLevel = $this->normalizeDepId($user->user_level ?? null);
            $currentDeptIds = $this->currentDepartmentIds((int) $user->id, $currentLevel);

            if ($onlyChanged
                && $currentLevel === $depId
                && in_array($depId, $currentDeptIds, true)
                && count($currentDeptIds) === 1) {
                $skippedSame++;

                continue;
            }

            $plannedByUser[(int) $user->id] = [
                'user_id' => (int) $user->id,
                'uname' => (string) ($user->uname ?? $row['uname']),
                'full_name' => (string) ($user->full_name ?? ''),
                'csv_id' => (int) $row['id'],
                'from_level' => $currentLevel,
                'to_level' => $depId,
                'from_departments' => $currentDeptIds,
            ];
        }

        return [
            'planned' => array_values($plannedByUser),
            'skipped_same' => $skippedSame,
            'skipped_empty' => $skippedEmpty,
            'skipped_unknown_dep' => $skippedUnknownDep,
            'not_found' => $notFound,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     */
    public function applyPlan(array $planned): int
    {
        if ($planned === []) {
            return 0;
        }

        $hasPivot = SchemaCache::hasTable('tb_user_department');
        $applied = 0;
        $now = now();

        DB::transaction(function () use ($planned, $hasPivot, $now, &$applied) {
            foreach ($planned as $item) {
                $userId = (int) $item['user_id'];
                $depId = (string) $item['to_level'];

                DB::table('tb_user')->where('id', $userId)->update([
                    'user_level' => $depId,
                    'updated_at' => $now,
                ]);

                if ($hasPivot) {
                    DB::table('tb_user_department')->where('user_id', $userId)->delete();
                    DB::table('tb_user_department')->updateOrInsert(
                        ['user_id' => $userId, 'dep_id' => $depId],
                        ['created_at' => $now, 'updated_at' => $now],
                    );
                }

                $applied++;
            }
        });

        return $applied;
    }

    /**
     * @param  array{id: int, dep_id: ?string, uname: string, user_code?: ?string}  $row
     */
    private function findUserForCsvRow(array $row): ?object
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return null;
        }

        $byId = DB::table('tb_user')->where('id', $row['id'])->first();
        if ($byId !== null) {
            return $byId;
        }

        $userCode = UserIdentifierNormalizer::userCode($row['user_code'] ?? null);
        if ($userCode !== null) {
            $byCode = DB::table('tb_user')
                ->where('user_code', $userCode)
                ->orderBy('inactive')
                ->orderBy('id')
                ->first();
            if ($byCode !== null) {
                return $byCode;
            }
        }

        $uname = trim((string) ($row['uname'] ?? ''));
        if ($uname === '') {
            return null;
        }

        return DB::table('tb_user')
            ->whereRaw('LOWER(uname) = ?', [strtolower($uname)])
            ->orderBy('inactive')
            ->orderBy('id')
            ->first();
    }

    /**
     * @return list<string>
     */
    private function currentDepartmentIds(int $userId, ?string $fallbackLevel): array
    {
        if (! SchemaCache::hasTable('tb_user_department')) {
            return $fallbackLevel !== null ? [$fallbackLevel] : [];
        }

        $ids = DB::table('tb_user_department')
            ->where('user_id', $userId)
            ->pluck('dep_id')
            ->map(fn ($id) => $this->normalizeDepId((string) $id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === [] && $fallbackLevel !== null) {
            return [$fallbackLevel];
        }

        return $ids;
    }
}
