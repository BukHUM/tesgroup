<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Hospital;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HospitalCoordinateFillJobService
{
    private const CACHE_PREFIX = 'hospital_coord_fill_job:';

    private const PREVIEW_CACHE_PREFIX = 'hospital_coord_fill_preview:';

    private const CACHE_TTL_SECONDS = 3600;

    private const PREVIEW_CACHE_TTL_SECONDS = 86400;

    private const APPLY_BATCH_SIZE = 5;

    /**
     * @return array{available: bool, resolved_count: int, hospital_count: int, created_at: ?string}|null
     */
    public function previewSummaryForUser(int $userId): ?array
    {
        $preview = $this->getPreviewCache($userId);
        if ($preview === null) {
            return null;
        }

        return [
            'available' => true,
            'resolved_count' => count($preview['resolved_coords'] ?? []),
            'hospital_count' => count($preview['hospital_ids'] ?? []),
            'created_at' => $preview['created_at'] ?? null,
        ];
    }

    /**
     * @param  array{
     *     execute?: bool,
     *     provider?: string,
     *     limit?: int|null,
     *     preview?: int,
     *     max_calls?: int,
     *     sleep?: int,
     *     overwrite?: bool,
     *     include_inactive?: bool,
     *     force_refresh?: bool,
     *     use_dry_run_cache?: bool,
     * }  $options
     * @return array{success: bool, message: string, job_id?: string, total?: int, progress?: int, using_dry_run_cache?: bool}
     */
    public function startJob(array $options, int $userId, GooglePlacesSearchService $placesSearch): array
    {
        $provider = strtolower((string) ($options['provider'] ?? 'auto'));
        if (! in_array($provider, ['auto', 'google', 'osm'], true)) {
            return ['success' => false, 'message' => 'ค่า provider ไม่ถูกต้อง'];
        }

        $execute = (bool) ($options['execute'] ?? false);
        $forceRefresh = (bool) ($options['force_refresh'] ?? false);
        $useDryRunCache = (bool) ($options['use_dry_run_cache'] ?? false);

        if ($execute && $useDryRunCache && ! $forceRefresh) {
            $preview = $this->getPreviewCache($userId);
            if ($preview !== null && $this->optionsMatchPreview($options, $preview)) {
                return $this->startApplyPreviewJob($options, $userId, $preview);
            }

            if ($preview !== null) {
                return [
                    'success' => false,
                    'message' => 'ตั้งค่าเปลี่ยนจากตอน Dry run — กรุณา Dry run ใหม่ก่อนบันทึก',
                ];
            }

            return [
                'success' => false,
                'message' => 'ไม่พบผล Dry run — กรุณา Dry run ก่อน หรือกดบันทึกเพื่อค้นหาใหม่จาก API',
            ];
        }

        if ($provider === 'google' && ! $placesSearch->isConfigured()) {
            return ['success' => false, 'message' => 'ยังไม่ได้ตั้ง GOOGLE_MAPS_API_KEY'];
        }

        $ids = $this->buildCandidateQuery($options)->pluck('id')->all();
        if ($ids === []) {
            return ['success' => false, 'message' => 'ไม่มีโรงพยาบาลที่ตรงเงื่อนไข'];
        }

        $this->clearPreviewCache($userId);

        $jobId = (string) Str::uuid();

        $limit = $options['limit'] ?? null;
        if ($limit === '') {
            $limit = null;
        }

        $job = [
            'id' => $jobId,
            'user_id' => $userId,
            'mode' => 'fetch',
            'execute' => $execute,
            'provider' => $provider,
            'limit' => $limit !== null ? (int) $limit : null,
            'overwrite' => (bool) ($options['overwrite'] ?? false),
            'include_inactive' => (bool) ($options['include_inactive'] ?? false),
            'sleep_ms' => max(0, (int) ($options['sleep'] ?? 250)),
            'max_calls' => max(1, (int) ($options['max_calls'] ?? 200)),
            'preview_limit' => max(1, (int) ($options['preview'] ?? 30)),
            'hospital_ids' => $ids,
            'resolved_coords' => [],
            'index' => 0,
            'total' => count($ids),
            'api_calls' => 0,
            'stats' => $this->emptyStats(),
            'preview_rows' => [],
            'status' => 'running',
        ];

        $this->putJob($jobId, $job);

        return [
            'success' => true,
            'message' => $execute ? 'เริ่มบันทึกพิกัด (ค้นหาใหม่)' : 'เริ่ม Dry run',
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
     *     using_dry_run_cache?: bool,
     *     preview_available?: bool,
     *     preview_resolved?: int,
     * }
     */
    public function runStep(
        string $jobId,
        int $userId,
        HospitalCoordinateFillService $fillService,
    ): array {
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

        $usingCache = ($job['mode'] ?? 'fetch') === 'apply_preview';
        $batchSize = $usingCache ? self::APPLY_BATCH_SIZE : 1;
        $currentLabel = '—';

        for ($n = 0; $n < $batchSize; $n++) {
            $index = (int) ($job['index'] ?? 0);
            $total = (int) ($job['total'] ?? 0);
            $ids = $job['hospital_ids'] ?? [];

            if ($index >= $total || $index >= count($ids)) {
                return $this->finishJob($jobId, $job, true);
            }

            if (! $usingCache && (int) ($job['api_calls'] ?? 0) >= (int) ($job['max_calls'] ?? 200)) {
                $job['status'] = 'stopped_max_calls';
                $this->putJob($jobId, $job);

                return $this->finishJob($jobId, $job, true, 'ถึงขีดจำกัดเรียก API ต่อรอบ');
            }

            $hospital = Hospital::query()->find($ids[$index]);
            $currentLabel = $hospital
                ? mb_strimwidth($hospital->hospital_name, 0, 48, '…')
                : '—';

            if ($hospital !== null) {
                if ($usingCache) {
                    $this->applyCachedHospital($job, $hospital);
                } else {
                    $this->processHospital($job, $hospital, $fillService);
                }
            }

            $job['index'] = $index + 1;
        }

        $this->putJob($jobId, $job);

        $total = (int) ($job['total'] ?? 0);
        $progress = $total > 0 ? (int) round(($job['index'] / $total) * 100) : 100;

        if ($job['index'] >= $total) {
            return $this->finishJob($jobId, $job, true);
        }

        $verb = $usingCache ? 'บันทึกพิกัด' : 'ค้นหาพิกัด';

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
     * @param  array<string, mixed>  $preview
     * @return array{success: bool, message: string, job_id?: string, total?: int, progress?: int, using_dry_run_cache?: bool}
     */
    private function startApplyPreviewJob(array $options, int $userId, array $preview): array
    {
        $resolved = $preview['resolved_coords'] ?? [];
        if ($resolved === []) {
            return ['success' => false, 'message' => 'ไม่มีพิกัดจาก Dry run ที่บันทึกได้'];
        }

        $jobId = (string) Str::uuid();
        $ids = array_values($preview['hospital_ids'] ?? array_keys($resolved));

        $job = [
            'id' => $jobId,
            'user_id' => $userId,
            'mode' => 'apply_preview',
            'execute' => true,
            'provider' => $preview['provider'] ?? ($options['provider'] ?? 'auto'),
            'preview_limit' => max(1, (int) ($options['preview'] ?? 30)),
            'hospital_ids' => $ids,
            'resolved_coords' => $resolved,
            'index' => 0,
            'total' => count($ids),
            'stats' => $this->emptyStats(),
            'preview_rows' => $preview['preview_rows'] ?? [],
            'status' => 'running',
        ];

        $this->putJob($jobId, $job);

        return [
            'success' => true,
            'message' => 'เริ่มบันทึกพิกัดจากผล Dry run (ไม่เรียก API ซ้ำ)',
            'job_id' => $jobId,
            'total' => count($ids),
            'progress' => 0,
            'using_dry_run_cache' => true,
        ];
    }

    /**
     * @param  array{
     *     execute?: bool,
     *     provider?: string,
     *     limit?: int|null,
     *     overwrite?: bool,
     *     include_inactive?: bool,
     * }  $options
     */
    public function buildCandidateQuery(array $options): Builder
    {
        $query = Hospital::query()->orderBy('id');

        if (! ($options['include_inactive'] ?? false)) {
            $query->where('inactive', 0);
        }

        if (! ($options['overwrite'] ?? false)) {
            $query->withoutCoordinates();
        }

        $limit = $options['limit'] ?? null;
        if ($limit !== null && $limit !== '') {
            $query->limit(max(1, (int) $limit));
        }

        return $query;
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
            'filled_new' => 0,
            'overwritten_existing' => 0,
            'skipped_no_query' => 0,
            'skipped_no_match' => 0,
            'api_calls' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $preview
     */
    private function optionsMatchPreview(array $options, array $preview): bool
    {
        if (($preview['options_fingerprint'] ?? '') !== $this->optionsFingerprint($options)) {
            return false;
        }

        $currentIds = $this->buildCandidateQuery($options)->pluck('id')->all();

        return $currentIds === ($preview['hospital_ids'] ?? []);
    }

    /**
     * @param  array{
     *     provider?: string,
     *     limit?: int|null,
     *     overwrite?: bool,
     *     include_inactive?: bool,
     * }  $options
     */
    private function optionsFingerprint(array $options): string
    {
        $limit = $options['limit'] ?? null;
        if ($limit === '') {
            $limit = null;
        }

        return hash('xxh128', json_encode([
            'provider' => strtolower((string) ($options['provider'] ?? 'auto')),
            'limit' => $limit !== null ? (int) $limit : null,
            'overwrite' => (bool) ($options['overwrite'] ?? false),
            'include_inactive' => (bool) ($options['include_inactive'] ?? false),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function processHospital(array &$job, Hospital $hospital, HospitalCoordinateFillService $fillService): void
    {
        $job['stats']['processed'] = (int) ($job['stats']['processed'] ?? 0) + 1;

        $searchQuery = $fillService->buildSearchQuery($hospital);
        if ($searchQuery === '') {
            $job['stats']['skipped_no_query'] = (int) ($job['stats']['skipped_no_query'] ?? 0) + 1;

            return;
        }

        if (($job['sleep_ms'] ?? 0) > 0 && ($job['api_calls'] ?? 0) > 0) {
            usleep((int) $job['sleep_ms'] * 1000);
        }

        $job['api_calls'] = (int) ($job['api_calls'] ?? 0) + 1;
        $job['stats']['api_calls'] = (int) ($job['stats']['api_calls'] ?? 0) + 1;

        $match = $fillService->resolveCoordinates($hospital, (string) ($job['provider'] ?? 'auto'));
        if ($match === null) {
            $job['stats']['skipped_no_match'] = (int) ($job['stats']['skipped_no_match'] ?? 0) + 1;

            return;
        }

        $this->recordResolvedMatch($job, $hospital, $match);

        if ($job['execute'] ?? false) {
            if ($this->hasCoordinates($hospital)) {
                $job['stats']['overwritten_existing'] = (int) ($job['stats']['overwritten_existing'] ?? 0) + 1;
            } else {
                $job['stats']['filled_new'] = (int) ($job['stats']['filled_new'] ?? 0) + 1;
            }
            $this->persistCoordinates($hospital->id, $match['lat'], $match['lng']);
            $job['stats']['updated'] = (int) ($job['stats']['updated'] ?? 0) + 1;
        }
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function applyCachedHospital(array &$job, Hospital $hospital): void
    {
        $job['stats']['processed'] = (int) ($job['stats']['processed'] ?? 0) + 1;

        $match = ($job['resolved_coords'] ?? [])[(string) $hospital->id] ?? null;
        if (! is_array($match) || empty($match['lat']) || empty($match['lng'])) {
            $job['stats']['skipped_no_match'] = (int) ($job['stats']['skipped_no_match'] ?? 0) + 1;

            return;
        }

        $job['stats']['resolved'] = (int) ($job['stats']['resolved'] ?? 0) + 1;
        if ($this->hasCoordinates($hospital)) {
            $job['stats']['overwritten_existing'] = (int) ($job['stats']['overwritten_existing'] ?? 0) + 1;
        } else {
            $job['stats']['filled_new'] = (int) ($job['stats']['filled_new'] ?? 0) + 1;
        }
        $this->persistCoordinates($hospital->id, (string) $match['lat'], (string) $match['lng']);
        $job['stats']['updated'] = (int) ($job['stats']['updated'] ?? 0) + 1;
    }

    /**
     * @param  array{lat: string, lng: string, label?: string, provider?: string}  $match
     * @param  array<string, mixed>  $job
     */
    private function recordResolvedMatch(array &$job, Hospital $hospital, array $match): void
    {
        $job['stats']['resolved'] = (int) ($job['stats']['resolved'] ?? 0) + 1;

        $job['resolved_coords'][(string) $hospital->id] = [
            'lat' => $match['lat'],
            'lng' => $match['lng'],
            'label' => $match['label'] ?? '',
            'provider' => $match['provider'] ?? '',
        ];

        $previewLimit = (int) ($job['preview_limit'] ?? 30);
        if (count($job['preview_rows'] ?? []) < $previewLimit) {
            $job['preview_rows'][] = [
                $hospital->id,
                $hospital->hospital_code ?? '—',
                mb_strimwidth($hospital->hospital_name, 0, 28, '…'),
                $match['lat'].', '.$match['lng'],
                $match['provider'],
                mb_strimwidth($match['label'], 0, 32, '…'),
            ];
        }
    }

    private function persistCoordinates(int $hospitalId, string $lat, string $lng): void
    {
        DB::table('tb_hospital')->where('id', $hospitalId)->update([
            'latitude' => $lat,
            'longitude' => $lng,
            'updated_at' => now(),
            'updated_by' => 0,
        ]);
    }

    private function hasCoordinates(Hospital $hospital): bool
    {
        $lat = trim((string) ($hospital->latitude ?? ''));
        $lng = trim((string) ($hospital->longitude ?? ''));

        return $lat !== '' && $lng !== '';
    }

    /**
     * @param  array<string, mixed>  $job
     * @return array<string, mixed>
     */
    private function finishJob(string $jobId, array $job, bool $success, ?string $extraMessage = null): array
    {
        $job['status'] = 'done';
        $executed = (bool) ($job['execute'] ?? false);
        $usingCache = ($job['mode'] ?? 'fetch') === 'apply_preview';

        if (! $executed && ($job['stats']['resolved'] ?? 0) > 0) {
            $this->savePreviewCache((int) ($job['user_id'] ?? 0), $job);
        }

        if ($executed && $success && $usingCache) {
            $this->clearPreviewCache((int) ($job['user_id'] ?? 0));
        }

        $output = $this->formatJobOutput($job, $extraMessage, $usingCache);
        $this->putJob($jobId, $job);

        if ($executed && $success) {
            AuditLog::createLog('script_run', null, null, [
                'script' => 'fill-hospital-coordinates',
                'command' => 'hospitals:fill-coordinates',
                'options' => [
                    'web_job' => true,
                    'from_dry_run_cache' => $usingCache,
                    'stats' => $job['stats'] ?? [],
                ],
                'user_id' => $job['user_id'] ?? null,
            ]);
        }

        Cache::forget(self::CACHE_PREFIX.$jobId);

        $message = $extraMessage
            ?? ($executed
                ? ($usingCache
                    ? 'บันทึกพิกัดจากผล Dry run เรียบร้อย'
                    : 'บันทึกพิกัดเรียบร้อย')
                : 'Dry run เสร็จสิ้น — กด «บันทึกพิกัด» เพื่อใช้ผลนี้โดยไม่เรียก API ซ้ำ');

        return [
            'success' => $success,
            'message' => $message,
            'progress' => 100,
            'done' => true,
            'executed' => $executed,
            'using_dry_run_cache' => $usingCache,
            'preview_available' => ! $executed && ($job['stats']['resolved'] ?? 0) > 0,
            'preview_resolved' => (int) ($job['stats']['resolved'] ?? 0),
            'output' => $output,
            'stats' => $job['stats'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function formatJobOutput(array $job, ?string $extraMessage = null, bool $usingCache = false): string
    {
        $lines = [];
        $executed = (bool) ($job['execute'] ?? false);

        if ($executed && $usingCache) {
            $lines[] = 'โหมดบันทึกจริง — ใช้ผลจาก Dry run (ไม่เรียก API ซ้ำ)';
        } elseif ($executed) {
            $lines[] = 'โหมดบันทึกจริง — ค้นหาใหม่จาก API';
        } else {
            $lines[] = 'โหมด DRY RUN — ไม่บันทึกข้อมูล';
        }

        $lines[] = 'ผู้ให้บริการ: '.($job['provider'] ?? 'auto');
        $lines[] = 'ประมวลผล: '.($job['index'] ?? 0).'/'.($job['total'] ?? 0).' รายการ';
        if ($extraMessage) {
            $lines[] = $extraMessage;
        }
        $lines[] = '';

        $preview = $job['preview_rows'] ?? [];
        if ($preview !== []) {
            $lines[] = str_pad('ID', 6)
                .str_pad('รหัส', 10)
                .str_pad('ชื่อ', 30)
                .str_pad('พิกัด', 26)
                .str_pad('แหล่ง', 8)
                .'ผลลัพธ์';
            foreach ($preview as $row) {
                $lines[] = str_pad((string) ($row[0] ?? ''), 6)
                    .str_pad((string) ($row[1] ?? ''), 10)
                    .str_pad((string) ($row[2] ?? ''), 30)
                    .str_pad((string) ($row[3] ?? ''), 26)
                    .str_pad((string) ($row[4] ?? ''), 8)
                    .($row[5] ?? '');
            }
            $lines[] = '';
        }

        foreach ($job['stats'] ?? [] as $key => $value) {
            $lines[] = $key.': '.$value;
        }

        if (! $executed && ($job['stats']['resolved'] ?? 0) > 0) {
            $lines[] = '';
            $lines[] = 'พร้อมบันทึก '.($job['stats']['resolved'] ?? 0).' รายการ — กด «บันทึกพิกัด» (ใช้ผลนี้ ไม่เรียก API ซ้ำ)';
        } elseif ($executed && ($job['stats']['updated'] ?? 0) > 0) {
            $lines[] = '';
            $lines[] = 'บันทึกพิกัดแล้ว '.($job['stats']['updated'] ?? 0).' รายการ';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function savePreviewCache(int $userId, array $job): void
    {
        if ($userId <= 0 || ($job['resolved_coords'] ?? []) === []) {
            return;
        }

        Cache::put(self::PREVIEW_CACHE_PREFIX.$userId, [
            'options_fingerprint' => $this->optionsFingerprint([
                'provider' => $job['provider'] ?? 'auto',
                'limit' => $job['limit'] ?? null,
                'overwrite' => $job['overwrite'] ?? false,
                'include_inactive' => $job['include_inactive'] ?? false,
            ]),
            'provider' => $job['provider'] ?? 'auto',
            'overwrite' => (bool) ($job['overwrite'] ?? false),
            'include_inactive' => (bool) ($job['include_inactive'] ?? false),
            'limit' => $job['limit'] ?? null,
            'hospital_ids' => array_values($job['hospital_ids'] ?? []),
            'resolved_coords' => $job['resolved_coords'] ?? [],
            'preview_rows' => $job['preview_rows'] ?? [],
            'stats' => $job['stats'] ?? [],
            'created_at' => now()->toIso8601String(),
        ], self::PREVIEW_CACHE_TTL_SECONDS);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getPreviewCache(int $userId): ?array
    {
        $preview = Cache::get(self::PREVIEW_CACHE_PREFIX.$userId);

        return is_array($preview) ? $preview : null;
    }

    private function clearPreviewCache(int $userId): void
    {
        Cache::forget(self::PREVIEW_CACHE_PREFIX.$userId);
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
