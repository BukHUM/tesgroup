<?php

namespace App\Services;

use App\Services\HospitalCoordinateFillJobService;
use App\Support\HospitalCollectionSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class HospitalCoordinateScheduleService
{
    public const SETTING_KEY = 'hospital_coord_fill_schedule';

    private const LAST_RUN_CACHE_PREFIX = 'hospital_coord_schedule_ran:';

    public function __construct(
        private readonly AppSettingService $appSettings,
    ) {}

    /**
     * @return array{
     *     enabled: bool,
     *     times: list<string>,
     *     provider: string,
     *     limit_per_run: int,
     *     max_calls: int,
     *     sleep_ms: int,
     *     target: string,
     *     include_inactive: bool,
     *     last_run_at: ?string,
     *     last_run_message: ?string,
     * }
     */
    public function get(): array
    {
        $defaults = config('hospital_coordinates.schedule', []);
        $raw = $this->appSettings->get(self::SETTING_KEY);

        $stored = [];
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $stored = $decoded;
            }
        }

        $merged = array_merge($defaults, $stored);
        $times = $this->normalizeTimes($merged['times'] ?? []);

        return [
            'enabled' => (bool) ($merged['enabled'] ?? false),
            'times' => $times,
            'provider' => $this->normalizeProvider((string) ($merged['provider'] ?? 'auto')),
            'limit_per_run' => max(1, min(500, (int) ($merged['limit_per_run'] ?? 30))),
            'max_calls' => max(1, min(500, (int) ($merged['max_calls'] ?? 30))),
            'sleep_ms' => max(0, min(10000, (int) ($merged['sleep_ms'] ?? 500))),
            'target' => $this->normalizeTarget($merged),
            'include_inactive' => (bool) ($merged['include_inactive'] ?? false),
            'last_run_at' => isset($merged['last_run_at']) && is_string($merged['last_run_at'])
                ? $merged['last_run_at']
                : null,
            'last_run_message' => isset($merged['last_run_message']) && is_string($merged['last_run_message'])
                ? $merged['last_run_message']
                : null,
        ];
    }

    /**
     * @param  array{
     *     enabled?: bool,
     *     times?: list<string>,
     *     provider?: string,
     *     limit_per_run?: int,
     *     max_calls?: int,
     *     sleep_ms?: int,
     *     target?: string,
     *     overwrite?: bool,
     *     include_inactive?: bool,
     * }  $input
     * @return array<string, mixed>
     */
    public function save(array $input): array
    {
        $current = $this->get();

        $payload = [
            'enabled' => (bool) ($input['enabled'] ?? false),
            'times' => $this->normalizeTimes($input['times'] ?? []),
            'provider' => $this->normalizeProvider((string) ($input['provider'] ?? 'auto')),
            'limit_per_run' => max(1, min(500, (int) ($input['limit_per_run'] ?? 30))),
            'max_calls' => max(1, min(500, (int) ($input['max_calls'] ?? 30))),
            'sleep_ms' => max(0, min(10000, (int) ($input['sleep_ms'] ?? 500))),
            'target' => $this->normalizeTarget($input),
            'include_inactive' => (bool) ($input['include_inactive'] ?? false),
            'last_run_at' => $current['last_run_at'],
            'last_run_message' => $current['last_run_message'],
        ];

        $this->appSettings->set(self::SETTING_KEY, json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $this->get();
    }

    public function shouldRunNow(?Carbon $at = null): bool
    {
        $settings = $this->get();
        if (! $settings['enabled'] || $settings['times'] === []) {
            return false;
        }

        $at = ($at ?? now())->timezone(config('app.timezone'));
        $slot = $at->format('H:i');

        if (! in_array($slot, $settings['times'], true)) {
            return false;
        }

        $cacheKey = self::LAST_RUN_CACHE_PREFIX.$at->format('Y-m-d-H:i');
        if (Cache::has($cacheKey)) {
            return false;
        }

        Cache::put($cacheKey, true, now()->addMinutes(2));

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function artisanOptions(): array
    {
        $settings = $this->get();

        $options = [
            '--execute' => true,
            '--provider' => $settings['provider'],
            '--target' => $settings['target'],
            '--limit' => $settings['limit_per_run'],
            '--max-calls' => $settings['max_calls'],
            '--sleep' => $settings['sleep_ms'],
        ];

        if ($settings['include_inactive']) {
            $options['--include-inactive'] = true;
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function normalizeTarget(array $payload): string
    {
        $target = $payload['target'] ?? null;
        if (is_string($target) && in_array($target, [
            HospitalCoordinateFillJobService::TARGET_MISSING_COORDS,
            HospitalCoordinateFillJobService::TARGET_MISSING_ADDRESS,
            HospitalCoordinateFillJobService::TARGET_OVERWRITE_ALL,
        ], true)) {
            return $target;
        }

        if (! empty($payload['overwrite'])) {
            return HospitalCoordinateFillJobService::TARGET_OVERWRITE_ALL;
        }

        return HospitalCoordinateFillJobService::TARGET_MISSING_COORDS;
    }

    public function recordLastRun(string $message): void
    {
        $payload = $this->get();
        $payload['last_run_at'] = now()->toIso8601String();
        $payload['last_run_message'] = mb_strimwidth($message, 0, 500, '…');

        $this->appSettings->set(self::SETTING_KEY, json_encode([
            'enabled' => $payload['enabled'],
            'times' => $payload['times'],
            'provider' => $payload['provider'],
            'limit_per_run' => $payload['limit_per_run'],
            'max_calls' => $payload['max_calls'],
            'sleep_ms' => $payload['sleep_ms'],
            'target' => $payload['target'],
            'include_inactive' => $payload['include_inactive'],
            'last_run_at' => $payload['last_run_at'],
            'last_run_message' => $payload['last_run_message'],
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  list<mixed>  $times
     * @return list<string>
     */
    public function normalizeTimes(array $times): array
    {
        $normalized = [];
        foreach ($times as $time) {
            if (! is_string($time) && ! is_numeric($time)) {
                continue;
            }
            $formatted = HospitalCollectionSchedule::normalizeTime(trim((string) $time));
            if ($formatted === '' || preg_match('/^(\d{1,2}):(\d{2})$/', $formatted, $m) !== 1) {
                continue;
            }
            $hour = (int) $m[1];
            $minute = (int) $m[2];
            if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
                continue;
            }
            $normalized[] = sprintf('%02d:%02d', $hour, $minute);
        }

        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return array_slice($normalized, 0, 24);
    }

    private function normalizeProvider(string $provider): string
    {
        $provider = strtolower(trim($provider));

        return in_array($provider, ['auto', 'google', 'osm'], true) ? $provider : 'auto';
    }
}
