<?php

namespace App\Services;

use App\Models\Hospital;
use App\Support\HospitalBillingRateType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HospitalLegacyFieldSyncService
{
    public function __construct(
        private readonly HospitalTypeSyncService $hospitalTypes,
    ) {}

    /**
     * @return array{
     *     legacy_rows: int,
     *     matched: int,
     *     updated: int,
     *     unchanged: int,
     *     not_found: int,
     *     skipped_no_data: int,
     *     code_conflict: int,
     *     duplicate_legacy_code: int
     * }
     */
    public function syncFromSqlFile(string $path, bool $execute = false, ?int $limit = null): array
    {
        require base_path('scripts/parse-legacy-hospital-sql.php');

        $legacyRows = parseLegacyHospitalSql($path);
        $stats = [
            'legacy_rows' => count($legacyRows),
            'matched' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'not_found' => 0,
            'skipped_no_data' => 0,
            'code_conflict' => 0,
            'duplicate_legacy_code' => 0,
        ];

        $byCode = $this->indexLegacyByCode($legacyRows, $stats);
        $byOldId = $this->indexLegacyByOldId($legacyRows);

        $hospitals = Hospital::query()->orderBy('id');
        if ($limit !== null) {
            $hospitals->limit($limit);
        }

        $codesInUse = Hospital::query()
            ->whereNotNull('hospital_code')
            ->where('hospital_code', '!=', '')
            ->pluck('id', 'hospital_code')
            ->all();

        foreach ($hospitals->cursor() as $hospital) {
            $legacy = $this->resolveLegacyRow($hospital, $byCode, $byOldId);
            if ($legacy === null) {
                $stats['not_found']++;

                continue;
            }

            $stats['matched']++;
            $changes = $this->buildChanges($hospital, $legacy, $codesInUse);

            if ($changes === null) {
                $stats['skipped_no_data']++;

                continue;
            }

            if ($changes === []) {
                $stats['unchanged']++;

                continue;
            }

            if (isset($changes['_code_conflict'])) {
                $stats['code_conflict']++;
                unset($changes['_code_conflict']);
            }

            if (! $execute) {
                $stats['updated']++;

                continue;
            }

            DB::table('tb_hospital')->where('id', $hospital->id)->update(array_merge($changes, [
                'updated_at' => now(),
                'updated_by' => 0,
            ]));

            if (isset($changes['hospital_type_id'])) {
                $fresh = $hospital->fresh();
                if ($fresh) {
                    $this->hospitalTypes->afterSave($fresh, $legacy['hospital_type'] ?? null);
                }
            }

            if (isset($changes['hospital_code'])) {
                unset($codesInUse[$hospital->hospital_code ?? '']);
                $codesInUse[$changes['hospital_code']] = $hospital->id;
            }

            $stats['updated']++;
        }

        return $stats;
    }

    /**
     * @param  list<array<string, mixed>>  $legacyRows
     * @param  array<string, int>  $stats
     * @return array<string, array<string, mixed>>
     */
    private function indexLegacyByCode(array $legacyRows, array &$stats): array
    {
        $index = [];
        foreach ($legacyRows as $row) {
            $code = $this->normalizeCode($row['hospital_code'] ?? null);
            if ($code === null) {
                continue;
            }
            if (isset($index[$code])) {
                $stats['duplicate_legacy_code']++;
            }
            $index[$code] = $row;
        }

        return $index;
    }

    /**
     * @param  list<array<string, mixed>>  $legacyRows
     * @return array<string, array<string, mixed>>
     */
    private function indexLegacyByOldId(array $legacyRows): array
    {
        $index = [];
        foreach ($legacyRows as $row) {
            $oldId = $this->normalizeOldId($row['old_hospital_id'] ?? null);
            if ($oldId === null) {
                continue;
            }
            $index[$oldId] = $row;
        }

        return $index;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byCode
     * @param  array<string, array<string, mixed>>  $byOldId
     * @return array<string, mixed>|null
     */
    private function resolveLegacyRow(Hospital $hospital, array $byCode, array $byOldId): ?array
    {
        $code = $this->normalizeCode($hospital->hospital_code);
        if ($code !== null && isset($byCode[$code])) {
            return $byCode[$code];
        }

        $oldId = $this->normalizeOldId($hospital->old_hospital_id);
        if ($oldId !== null && isset($byOldId[$oldId])) {
            return $byOldId[$oldId];
        }

        if ($code !== null) {
            foreach ($byCode as $legacyCode => $row) {
                if (strcasecmp($legacyCode, $code) === 0) {
                    return $row;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $legacy
     * @param  array<string, int>  $codesInUse
     * @return array<string, mixed>|null  null = no legacy fields to apply
     */
    private function buildChanges(Hospital $hospital, array $legacy, array $codesInUse): ?array
    {
        $legacyCode = $this->normalizeCode($legacy['hospital_code'] ?? null);
        $legacyType = $this->normalizeText($legacy['hospital_type'] ?? null);
        $legacyPayment = $this->normalizeText($legacy['payment_type1'] ?? null);

        if ($legacyCode === null && $legacyType === null && $legacyPayment === null) {
            return null;
        }

        $changes = [];
        $hasRealChange = false;
        $codeConflict = false;

        if ($legacyCode !== null) {
            $currentCode = $this->normalizeCode($hospital->hospital_code);
            if ($currentCode !== $legacyCode) {
                $ownerId = $codesInUse[$legacyCode] ?? null;
                if ($ownerId !== null && (int) $ownerId !== (int) $hospital->id) {
                    $codeConflict = true;
                } else {
                    $changes['hospital_code'] = $legacyCode;
                    $hasRealChange = true;
                }
            }
        }

        if ($legacyType !== null) {
            $typeId = $this->hospitalTypes->resolveTypeId($legacyType);
            if ($typeId !== null && (int) ($hospital->hospital_type_id ?? 0) !== $typeId) {
                $changes['hospital_type_id'] = $typeId;
                $hasRealChange = true;
            }
        }

        if ($legacyPayment !== null && HospitalBillingRateType::keyFromLegacyLabel($legacyPayment) !== null) {
            $currentPayment = $this->normalizeText($hospital->payment_type1);
            if ($currentPayment !== $legacyPayment) {
                $changes['payment_type1'] = $legacyPayment;
                $hasRealChange = true;
            }
        }

        if ($codeConflict) {
            $changes['_code_conflict'] = true;
        }

        return $hasRealChange || $codeConflict ? $changes : [];
    }

    private function normalizeCode(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '') {
            return null;
        }

        return $v;
    }

    private function normalizeOldId(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '') {
            return null;
        }

        return $v;
    }

    private function normalizeText(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '' || strtoupper($v) === 'NULL') {
            return null;
        }

        return $v;
    }

    /**
     * @return list<array{hospital: Hospital, legacy: array<string, mixed>, changes: array<string, mixed>}>
     */
    public function previewSamples(string $path, int $limit = 15): array
    {
        require base_path('scripts/parse-legacy-hospital-sql.php');

        $legacyRows = parseLegacyHospitalSql($path);
        $stats = ['duplicate_legacy_code' => 0];
        $byCode = $this->indexLegacyByCode($legacyRows, $stats);
        $byOldId = $this->indexLegacyByOldId($legacyRows);
        $codesInUse = Hospital::query()
            ->whereNotNull('hospital_code')
            ->pluck('id', 'hospital_code')
            ->all();

        $samples = [];
        foreach (Hospital::query()->orderBy('id')->cursor() as $hospital) {
            $legacy = $this->resolveLegacyRow($hospital, $byCode, $byOldId);
            if ($legacy === null) {
                continue;
            }

            $changes = $this->buildChanges($hospital, $legacy, $codesInUse);
            if ($changes === null || $changes === []) {
                continue;
            }

            $samples[] = [
                'hospital' => $hospital,
                'legacy' => $legacy,
                'changes' => $changes,
            ];

            if (count($samples) >= $limit) {
                break;
            }
        }

        return $samples;
    }
}
