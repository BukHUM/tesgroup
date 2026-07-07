<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\AuditLog;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Support\ThailandProvinceRegionMapper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegionAssignJobService
{
    private const CACHE_PREFIX = 'region_assign_job:';

    private const CACHE_TTL_SECONDS = 3600;

    private const PREVIEW_CACHE_PREFIX = 'region_assign_preview:';

    private const PREVIEW_CACHE_TTL_SECONDS = 86400;

    /** บันทึกจากผล Dry run — ไม่เรียก OSM ซ้ำ */
    private const APPLY_BATCH_SIZE = 25;

    /** แหล่งข้อความอย่างเดียว / ปิด geocode */
    private const FAST_BATCH_SIZE = 50;

    /**
     * ค่าเริ่มต้นจากหน้าเว็บ: เร็วที่สุด — เฉพาะที่ยังไม่มีภูมิภาค, อ่านจากข้อความในฐานข้อมูล
     *
     * @return array<string, mixed>
     */
    public function defaultFastOptions(): array
    {
        return [
            'no_only_missing' => false,
            'overwrite_region' => false,
            'update_changed_regions' => false,
            'include_inactive' => false,
            'limit' => null,
            'preview' => 30,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function mergeFastOptions(array $options): array
    {
        return array_merge($this->defaultFastOptions(), $options);
    }

    /**
     * @return array{missing_region_active: int, has_region_active: int, provinces_in_catalog: int, total_active: int, assigned_pct: int}|null
     */
    public function statsForEntity(string $entity): ?array
    {
        $cfg = $this->entityConfig($entity);
        if ($cfg === null) {
            return null;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $cfg['model'];

        $base = $modelClass::query()->where('inactive', 0);
        $missing = (clone $base)->whereNull('parent_zone_id')->count();
        $hasRegion = (clone $base)->whereNotNull('parent_zone_id')->count();
        $catalogCount = count(ThailandProvinceRegionMapper::provinceToRegion());
        $total = max(1, $missing + $hasRegion);
        $assignedPct = (int) round(($hasRegion / $total) * 100);

        return [
            'missing_region_active' => $missing,
            'has_region_active' => $hasRegion,
            'provinces_in_catalog' => $catalogCount,
            'total_active' => $missing + $hasRegion,
            'assigned_pct' => $assignedPct,
        ];
    }

    /**
     * @return array{available: bool, resolved_count: int}
     */
    public function previewSummaryForUser(int $userId, string $entity): array
    {
        $preview = $this->getPreviewCache($userId, $entity);
        $resolved = $preview['resolved_regions'] ?? [];

        return [
            'available' => $preview !== null && $resolved !== [],
            'resolved_count' => is_array($resolved) ? count($resolved) : 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{success: bool, message: string, job_id?: string, total?: int, progress?: int, using_dry_run_cache?: bool}
     */
    public function startJob(string $entity, array $options, int $userId): array
    {
        $options = $this->mergeFastOptions($options);

        $cfg = $this->entityConfig($entity);
        if ($cfg === null) {
            return ['success' => false, 'message' => 'ประเภทข้อมูลไม่ถูกต้อง'];
        }

        if (! SchemaCache::hasTable($cfg['table']) || ! SchemaCache::hasColumn($cfg['table'], 'parent_zone_id')) {
            return ['success' => false, 'message' => 'ไม่พบตารางหรือคอลัมน์ parent_zone_id'];
        }

        $regions = ParentZone::query()
            ->regions()
            ->active()
            ->whereIn('parent_zone_code', ParentZone::STANDARD_REGION_CODES)
            ->get()
            ->keyBy('parent_zone_code');

        if ($regions->isEmpty()) {
            return ['success' => false, 'message' => 'ไม่พบภูมิภาคมาตรฐาน — รัน ParentZoneSeeder'];
        }

        $execute = (bool) ($options['execute'] ?? false);
        $useDryRunCache = (bool) ($options['use_dry_run_cache'] ?? false);

        if ($execute && $useDryRunCache) {
            $preview = $this->getPreviewCache($userId, $entity);
            if ($preview !== null && $this->optionsMatchPreview($options, $preview)) {
                return $this->startApplyPreviewJob($entity, $options, $userId, $preview, $regions);
            }

            if ($preview !== null) {
                return [
                    'success' => false,
                    'message' => 'ตั้งค่าเปลี่ยนจากตอน Dry run — กรุณา Dry run ใหม่ก่อนบันทึก',
                ];
            }

            return [
                'success' => false,
                'message' => 'ไม่พบผล Dry run — กรุณา Dry run ก่อน หรือกดบันทึกเพื่อประมวลผลใหม่ (ช้ากว่า)',
            ];
        }

        $ids = $this->buildCandidateQuery($entity, $options)->pluck('id')->all();
        if ($ids === []) {
            return ['success' => false, 'message' => 'ไม่มีรายการที่ตรงเงื่อนไข'];
        }

        if (! $execute) {
            $this->clearPreviewCache($userId, $entity);
        }

        $jobId = (string) Str::uuid();

        $job = [
            'id' => $jobId,
            'mode' => 'fetch',
            'entity' => $entity,
            'user_id' => $userId,
            'execute' => $execute,
            'only_missing' => ! ($options['update_changed_regions'] ?? false) && ! ($options['no_only_missing'] ?? false),
            'overwrite_region' => (bool) ($options['overwrite_region'] ?? false),
            'update_changed_regions' => (bool) ($options['update_changed_regions'] ?? false),
            'include_inactive' => (bool) ($options['include_inactive'] ?? false),
            'limit' => isset($options['limit']) && $options['limit'] !== '' ? (int) $options['limit'] : null,
            'preview_limit' => max(1, (int) ($options['preview'] ?? 30)),
            'region_ids_by_code' => $regions->map(fn ($r) => $r->id)->all(),
            'record_ids' => $ids,
            'resolved_regions' => [],
            'index' => 0,
            'total' => count($ids),
            'stats' => $this->emptyStats(),
            'preview_rows' => [],
            'status' => 'running',
        ];

        $this->putJob($jobId, $job);

        return [
            'success' => true,
            'message' => $execute ? 'เริ่มบันทึกภูมิภาค' : 'เริ่ม Dry run',
            'job_id' => $jobId,
            'total' => count($ids),
            'progress' => 0,
            'using_dry_run_cache' => false,
        ];
    }

    /**
     * @return array{
     *     success: bool,
     *     message: string,
     *     progress?: int,
     *     done?: bool,
     *     executed?: bool,
     *     output?: string,
     *     stats?: array<string, int>,
     *     current_label?: string,
     * }
     */
    public function runStep(string $jobId, int $userId, HospitalRegionAssignerService $assigner): array
    {
        $job = $this->getJob($jobId);
        if ($job === null) {
            return ['success' => false, 'message' => 'ไม่พบงาน หรือหมดอายุแล้ว', 'done' => true];
        }

        if ((int) ($job['user_id'] ?? 0) !== $userId) {
            return ['success' => false, 'message' => 'ไม่มีสิทธิ์ดำเนินการนี้', 'done' => true];
        }

        if (($job['status'] ?? '') !== 'running') {
            return ['success' => false, 'message' => 'งานนี้จบแล้ว', 'done' => true];
        }

        $entity = (string) ($job['entity'] ?? 'hospital');
        $cfg = $this->entityConfig($entity);
        if ($cfg === null) {
            return ['success' => false, 'message' => 'ประเภทข้อมูลไม่ถูกต้อง', 'done' => true];
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $cfg['model'];
        $usingCache = ($job['mode'] ?? 'fetch') === 'apply_preview';
        $batchSize = $usingCache ? self::APPLY_BATCH_SIZE : self::FAST_BATCH_SIZE;

        $regionsByCode = $this->regionsByCodeFromJob($job);
        $currentLabel = '—';

        for ($n = 0; $n < $batchSize; $n++) {
            $index = (int) ($job['index'] ?? 0);
            $total = (int) ($job['total'] ?? 0);
            $ids = $job['record_ids'] ?? [];

            if ($index >= $total || $index >= count($ids)) {
                $this->putJob($jobId, $job);

                return $this->finishJob($jobId, $job, true);
            }

            $record = $modelClass::query()->with('parentZone:id,parent_id,parent_zone_name')->find($ids[$index]);
            $currentLabel = $record
                ? mb_strimwidth((string) $record->{$cfg['name_attribute']}, 0, 48, '…')
                : '—';

            if ($record !== null) {
                if ($usingCache) {
                    $this->applyCachedRecord($job, $record, $cfg);
                } else {
                    $this->processRecord($job, $record, $assigner, $regionsByCode, $cfg);
                }
            } else {
                $job['stats']['processed'] = ((int) ($job['stats']['processed'] ?? 0)) + 1;
            }

            $job['index'] = $index + 1;
        }

        $this->putJob($jobId, $job);

        $total = (int) ($job['total'] ?? 0);
        if ($job['index'] >= $total || ($job['status'] ?? '') !== 'running') {
            return $this->finishJob($jobId, $job, true);
        }

        $progress = $total > 0 ? (int) round(($job['index'] / $total) * 100) : 100;
        $verb = $usingCache ? 'บันทึกภูมิภาค' : (($job['execute'] ?? false) ? 'บันทึกภูมิภาค' : 'ตรวจสอบภูมิภาค');

        return [
            'success' => true,
            'message' => "กำลัง{$verb} ({$job['index']}/{$total}): {$currentLabel}",
            'progress' => min(99, $progress),
            'done' => false,
            'executed' => (bool) ($job['execute'] ?? false),
            'using_dry_run_cache' => $usingCache,
            'current_label' => $currentLabel,
            'stats' => $job['stats'],
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function buildCandidateQuery(string $entity, array $options): Builder
    {
        $cfg = $this->entityConfig($entity);
        /** @var class-string<Model> $modelClass */
        $modelClass = $cfg['model'];

        $query = $modelClass::query()->orderBy('id');

        if (! ($options['include_inactive'] ?? false)) {
            $query->where('inactive', 0);
        }

        if (! ($options['update_changed_regions'] ?? false) && ! ($options['no_only_missing'] ?? false)) {
            $query->whereNull('parent_zone_id');
        }

        $limit = $options['limit'] ?? null;
        if ($limit !== null && $limit !== '') {
            $query->limit(max(1, (int) $limit));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $job
     * @param  array{table: string, model: class-string<Model>, name_attribute: string, code_attribute: ?string}  $cfg
     */
    private function processRecord(
        array &$job,
        Model $record,
        HospitalRegionAssignerService $assigner,
        $regionsByCode,
        array $cfg,
    ): void {
        $job['stats']['processed'] = ((int) ($job['stats']['processed'] ?? 0)) + 1;

        $parentZone = $record->relationLoaded('parentZone') ? $record->getRelation('parentZone') : null;

        if ($record->parent_zone_id && $parentZone?->isRoute()) {
            $job['stats']['skipped_has_route'] = ((int) ($job['stats']['skipped_has_route'] ?? 0)) + 1;

            return;
        }

        if ($record->parent_zone_id && ($job['only_missing'] ?? true)) {
            $job['stats']['skipped_already'] = ((int) ($job['stats']['skipped_already'] ?? 0)) + 1;

            return;
        }

        $match = ($job['entity'] ?? 'hospital') === 'factory'
            ? $assigner->resolveForFactory($record)
            : $assigner->resolve($record);

        if ($match === null) {
            $job['stats']['skipped_no_match'] = ((int) ($job['stats']['skipped_no_match'] ?? 0)) + 1;

            return;
        }

        $region = $regionsByCode->get($match['region_code']);
        if ($region === null) {
            $job['stats']['skipped_no_match'] = ((int) ($job['stats']['skipped_no_match'] ?? 0)) + 1;

            return;
        }

        $currentRegionCode = $this->currentRegionCodeForRecord($parentZone);

        if ($record->parent_zone_id && ($job['update_changed_regions'] ?? false)) {
            if ($currentRegionCode !== null && $currentRegionCode === $match['region_code']) {
                $job['stats']['skipped_unchanged'] = ((int) ($job['stats']['skipped_unchanged'] ?? 0)) + 1;

                return;
            }
        } elseif ($record->parent_zone_id && ! ($job['overwrite_region'] ?? false)) {
            $job['stats']['skipped_already'] = ((int) ($job['stats']['skipped_already'] ?? 0)) + 1;

            return;
        }

        $job['stats']['resolved'] = ((int) ($job['stats']['resolved'] ?? 0)) + 1;
        $job['resolved_regions'][(string) $record->id] = $region->id;

        if (count($job['preview_rows'] ?? []) < (int) ($job['preview_limit'] ?? 30)) {
            $code = $cfg['code_attribute'] ? ($record->{$cfg['code_attribute']} ?? '—') : '—';
            $previewRow = [
                $record->id,
                $code,
                mb_strimwidth((string) $record->{$cfg['name_attribute']}, 0, 40, '…'),
                $match['province'],
                $match['region_code'],
                $this->matchSourceLabel((string) ($match['source'] ?? 'catalog')),
            ];
            if ($job['update_changed_regions'] ?? false) {
                $previewRow[] = $currentRegionCode ?? '—';
            }
            $job['preview_rows'][] = $previewRow;
        }

        if (! ($job['execute'] ?? false)) {
            return;
        }

        DB::table($cfg['table'])->where('id', $record->id)->update([
            'parent_zone_id' => $region->id,
            'updated_at' => now(),
            'updated_by' => auth()->id() ?? 0,
        ]);
        $job['stats']['updated'] = ((int) ($job['stats']['updated'] ?? 0)) + 1;
    }

    /**
     * @param  array<string, mixed>  $job
     * @return array<string, mixed>
     */
    private function finishJob(string $jobId, array $job, bool $success, ?string $message = null): array
    {
        $job['status'] = 'done';
        $this->putJob($jobId, $job);

        $output = $this->formatOutput($job);
        $executed = (bool) ($job['execute'] ?? false);
        $usingCache = ($job['mode'] ?? 'fetch') === 'apply_preview';

        if (! $executed && $success && ((int) ($job['stats']['resolved'] ?? 0)) > 0) {
            $this->putPreviewCache((int) ($job['user_id'] ?? 0), (string) ($job['entity'] ?? 'hospital'), $job);
        }

        if ($executed && $success) {
            $this->clearPreviewCache((int) ($job['user_id'] ?? 0), (string) ($job['entity'] ?? 'hospital'));
        }

        if ($executed && $success && ((int) ($job['stats']['updated'] ?? 0)) > 0) {
            AuditLog::createLog('script_run', null, null, [
                'script' => ($job['entity'] ?? 'hospital').'-assign-regions',
                'user_id' => $job['user_id'] ?? null,
                'from_dry_run_cache' => $usingCache,
                'stats' => $job['stats'],
            ]);
        }

        return [
            'success' => $success,
            'message' => $message ?? ($executed
                ? ($usingCache
                    ? 'บันทึกภูมิภาคจากผล Dry run เสร็จสิ้น'
                    : 'บันทึกภูมิภาคเสร็จสิ้น')
                : 'Dry run เสร็จสิ้น — กด «บันทึกภูมิภาค» จะเร็ว (ไม่เรียก OSM ซ้ำ)'),
            'progress' => 100,
            'done' => true,
            'executed' => $executed,
            'using_dry_run_cache' => $usingCache,
            'preview_available' => ! $executed && ((int) ($job['stats']['resolved'] ?? 0)) > 0,
            'preview_resolved' => (int) ($job['stats']['resolved'] ?? 0),
            'output' => $output,
            'stats' => $job['stats'],
        ];
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function formatOutput(array $job): string
    {
        $lines = [];
        $lines[] = ($job['execute'] ?? false) ? 'โหมด: บันทึกจริง' : 'โหมด: DRY RUN (ยังไม่บันทึก)';
        $lines[] = 'แหล่งข้อมูล: รายการจังหวัด ('.ThailandProvinceRegionMapper::dataSource().') + พิกัด (แมปเขต offline) — จากชื่อ/หมายเหตุ หรือ lat/lng';
        if (($job['preview_rows'] ?? []) !== []) {
            $previewHeader = ($job['update_changed_regions'] ?? false)
                ? '--- ตัวอย่าง (ID | รหัส | ชื่อ | จังหวัด | ภูมิภาคใหม่ | แหล่ง | ภูมิภาคเดิม) ---'
                : '--- ตัวอย่าง (ID | รหัส | ชื่อ | จังหวัด | ภูมิภาค | แหล่ง) ---';
            $lines[] = $previewHeader;
            foreach ($job['preview_rows'] as $row) {
                $lines[] = implode(' | ', array_map('strval', $row));
            }
            $lines[] = '';
        }

        $lines[] = '--- สรุป ---';
        foreach ($job['stats'] ?? [] as $key => $val) {
            $lines[] = $key.': '.$val;
        }
        if (! ($job['execute'] ?? false)) {
            $lines[] = '';
            $lines[] = 'ยังไม่มีการบันทึก — กด «บันทึกภูมิภาค» เมื่อตรวจสอบแล้ว';
        }

        return implode("\n", $lines);
    }

    private function matchSourceLabel(string $source): string
    {
        return match ($source) {
            'coordinates' => 'พิกัด (แมปเขต)',
            'coordinates_nearest' => 'พิกัด (จังหวัดใกล้ที่สุด)',
            'legacy_zone_id' => 'รหัส zone เดิม',
            'catalog' => 'รายการจังหวัด',
            default => $source,
        };
    }

    /**
     * @return array{table: string, model: class-string<Model>, name_attribute: string, code_attribute: ?string}|null
     */
    private function entityConfig(string $entity): ?array
    {
        return match ($entity) {
            'hospital' => [
                'table' => 'tb_hospital',
                'model' => Hospital::class,
                'name_attribute' => 'hospital_name',
                'code_attribute' => 'hospital_code',
            ],
            'factory' => [
                'table' => 'tb_factory',
                'model' => Factory::class,
                'name_attribute' => 'full_name',
                'code_attribute' => 'factory_code',
            ],
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $job
     * @param  array{table: string, model: class-string<Model>, name_attribute: string, code_attribute: ?string}  $cfg
     */
    private function applyCachedRecord(array &$job, Model $record, array $cfg): void
    {
        $job['stats']['processed'] = ((int) ($job['stats']['processed'] ?? 0)) + 1;

        $zoneId = $job['resolved_regions'][(string) $record->id] ?? null;
        if ($zoneId === null) {
            $job['stats']['skipped_no_match'] = ((int) ($job['stats']['skipped_no_match'] ?? 0)) + 1;

            return;
        }

        $parentZone = $record->relationLoaded('parentZone') ? $record->getRelation('parentZone') : null;

        if ($record->parent_zone_id && $parentZone?->isRoute()) {
            $job['stats']['skipped_has_route'] = ((int) ($job['stats']['skipped_has_route'] ?? 0)) + 1;

            return;
        }

        if ($record->parent_zone_id && ($job['only_missing'] ?? true)) {
            $job['stats']['skipped_already'] = ((int) ($job['stats']['skipped_already'] ?? 0)) + 1;

            return;
        }

        if ($record->parent_zone_id && ! ($job['overwrite_region'] ?? false)) {
            $job['stats']['skipped_already'] = ((int) ($job['stats']['skipped_already'] ?? 0)) + 1;

            return;
        }

        $job['stats']['resolved'] = ((int) ($job['stats']['resolved'] ?? 0)) + 1;

        DB::table($cfg['table'])->where('id', $record->id)->update([
            'parent_zone_id' => $zoneId,
            'updated_at' => now(),
            'updated_by' => auth()->id() ?? 0,
        ]);

        if ($cfg['table'] === 'tb_factory' && SchemaCache::hasTable('tb_factory_parent_zone')) {
            DB::table('tb_factory_parent_zone')->insertOrIgnore([
                'factory_id' => $record->id,
                'parent_zone_id' => $zoneId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $job['stats']['updated'] = ((int) ($job['stats']['updated'] ?? 0)) + 1;
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function regionsByCodeFromJob(array $job): \Illuminate\Support\Collection
    {
        $idsByCode = $job['region_ids_by_code'] ?? [];
        if ($idsByCode === []) {
            return collect();
        }

        return ParentZone::query()
            ->whereIn('id', array_values($idsByCode))
            ->get()
            ->keyBy('parent_zone_code');
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $preview
     * @param  \Illuminate\Support\Collection<int, ParentZone>  $regions
     * @return array{success: bool, message: string, job_id?: string, total?: int, progress?: int, using_dry_run_cache?: bool}
     */
    private function startApplyPreviewJob(
        string $entity,
        array $options,
        int $userId,
        array $preview,
        $regions,
    ): array {
        $resolved = $preview['resolved_regions'] ?? [];
        if ($resolved === []) {
            return ['success' => false, 'message' => 'ไม่มีภูมิภาคจาก Dry run ที่บันทึกได้'];
        }

        $jobId = (string) Str::uuid();
        $ids = array_values($preview['record_ids'] ?? array_keys($resolved));

        $job = [
            'id' => $jobId,
            'mode' => 'apply_preview',
            'entity' => $entity,
            'user_id' => $userId,
            'execute' => true,
            'only_missing' => ! ($options['update_changed_regions'] ?? false) && ! ($options['no_only_missing'] ?? false),
            'overwrite_region' => (bool) ($options['overwrite_region'] ?? false),
            'update_changed_regions' => (bool) ($options['update_changed_regions'] ?? false),
            'preview_limit' => max(1, (int) ($options['preview'] ?? 30)),
            'region_ids_by_code' => $regions->map(fn ($r) => $r->id)->all(),
            'record_ids' => $ids,
            'resolved_regions' => $resolved,
            'index' => 0,
            'total' => count($ids),
            'stats' => $this->emptyStats(),
            'preview_rows' => $preview['preview_rows'] ?? [],
            'status' => 'running',
        ];

        $this->putJob($jobId, $job);

        return [
            'success' => true,
            'message' => 'เริ่มบันทึกภูมิภาคจากผล Dry run (ไม่เรียก OSM ซ้ำ)',
            'job_id' => $jobId,
            'total' => count($ids),
            'progress' => 0,
            'using_dry_run_cache' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $preview
     */
    private function optionsMatchPreview(array $options, array $preview): bool
    {
        return $this->optionsFingerprintForMatch($options)
            === $this->optionsFingerprintForMatch($preview['options'] ?? []);
    }

    /**
     * คีย์ที่ใช้เทียบ cache Dry run — ไม่เทียบ no_only_missing โดยตรง (สอดคล้องกับ update_changed_regions จากหน้าเว็บ)
     *
     * @param  array<string, mixed>  $options
     * @return array{
     *     update_changed_regions: bool,
     *     overwrite_region: bool,
     *     include_inactive: bool,
     *     limit: int|null,
     * }
     */
    private function optionsFingerprintForMatch(array $options): array
    {
        $options = $this->mergeFastOptions($options);
        $limit = $options['limit'] ?? null;
        if ($limit === '') {
            $limit = null;
        }

        return [
            'update_changed_regions' => (bool) ($options['update_changed_regions'] ?? false),
            'overwrite_region' => (bool) ($options['overwrite_region'] ?? false),
            'include_inactive' => (bool) ($options['include_inactive'] ?? false),
            'limit' => $limit !== null ? (int) $limit : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function putPreviewCache(int $userId, string $entity, array $job): void
    {
        $resolved = $job['resolved_regions'] ?? [];
        if ($resolved === []) {
            return;
        }

        Cache::put(self::PREVIEW_CACHE_PREFIX.$userId.':'.$entity, [
            'entity' => $entity,
            'resolved_regions' => $resolved,
            'record_ids' => $job['record_ids'] ?? array_keys($resolved),
            'preview_rows' => $job['preview_rows'] ?? [],
            'options' => [
                'no_only_missing' => ! ($job['only_missing'] ?? true),
                'overwrite_region' => (bool) ($job['overwrite_region'] ?? false),
                'update_changed_regions' => (bool) ($job['update_changed_regions'] ?? false),
                'include_inactive' => (bool) ($job['include_inactive'] ?? false),
                'limit' => $job['limit'] ?? null,
            ],
        ], self::PREVIEW_CACHE_TTL_SECONDS);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getPreviewCache(int $userId, string $entity): ?array
    {
        $preview = Cache::get(self::PREVIEW_CACHE_PREFIX.$userId.':'.$entity);

        return is_array($preview) ? $preview : null;
    }

    private function clearPreviewCache(int $userId, string $entity): void
    {
        Cache::forget(self::PREVIEW_CACHE_PREFIX.$userId.':'.$entity);
    }

    /**
     * @return array<string, int>
     */
    private function emptyStats(): array
    {
        return [
            'processed' => 0,
            'resolved' => 0,
            'updated' => 0,
            'skipped_has_route' => 0,
            'skipped_no_match' => 0,
            'skipped_already' => 0,
            'skipped_unchanged' => 0,
        ];
    }

    private function currentRegionCodeForRecord(?ParentZone $parentZone): ?string
    {
        if ($parentZone === null) {
            return null;
        }

        if ($parentZone->isRoute()) {
            if ($parentZone->isAllRegionsRoute()) {
                return null;
            }

            $parentZone->loadMissing('parentZone');
            $region = $parentZone->parentZone;
        } elseif ($parentZone->isRegion()) {
            $region = $parentZone;
        } else {
            return null;
        }

        $code = trim((string) ($region->parent_zone_code ?? ''));

        return $code !== '' ? $code : null;
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function putJob(string $jobId, array $job): void
    {
        Cache::put(self::CACHE_PREFIX.$jobId, $job, self::CACHE_TTL_SECONDS);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getJob(string $jobId): ?array
    {
        $job = Cache::get(self::CACHE_PREFIX.$jobId);

        return is_array($job) ? $job : null;
    }
}
