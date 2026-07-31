<?php

namespace App\Services;

use App\Support\SchemaCache;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseCacheRetentionService
{
    private bool $settingsWarmed = false;

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    public function isDatabaseDriver(): bool
    {
        return config('cache.default') === 'database';
    }

    /**
     * Load both prune settings in one query (avoids duplicate tb_app_settings lookups).
     */
    private function ensureSettingsWarmed(): void
    {
        if ($this->settingsWarmed) {
            return;
        }

        $this->settings->warmUp([
            (string) config('cache_retention.setting_auto_prune_enabled') => null,
            (string) config('cache_retention.setting_auto_prune_interval_hours') => (string) (int) config(
                'cache_retention.auto_prune_interval_hours_default',
                6
            ),
        ]);
        $this->settingsWarmed = true;
    }

    public function cacheTable(): string
    {
        return (string) config('cache.stores.database.table', 'cache');
    }

    public function locksTable(): string
    {
        return (string) config('cache.stores.database.lock_table', 'cache_locks');
    }

    /**
     * @return list<int>
     */
    public function allowedIntervalHours(): array
    {
        $options = config('cache_retention.auto_prune_interval_options', [1, 3, 6, 12, 24]);

        return array_values(array_map('intval', $options));
    }

    public function autoPruneEnabled(): bool
    {
        $this->ensureSettingsWarmed();

        $default = (bool) config('cache_retention.auto_prune_enabled_default', true);
        $raw = $this->settings->get((string) config('cache_retention.setting_auto_prune_enabled'));

        if ($raw === null) {
            return $default;
        }

        return in_array((string) $raw, ['1', 'true', 'yes'], true);
    }

    public function setAutoPruneEnabled(bool $enabled): void
    {
        $this->settings->set(
            (string) config('cache_retention.setting_auto_prune_enabled'),
            $enabled ? '1' : '0'
        );
    }

    public function autoPruneIntervalHours(): int
    {
        $this->ensureSettingsWarmed();

        $default = (int) config('cache_retention.auto_prune_interval_hours_default', 6);
        $hours = $this->settings->getInt(
            (string) config('cache_retention.setting_auto_prune_interval_hours'),
            $default
        );

        return in_array($hours, $this->allowedIntervalHours(), true) ? $hours : $default;
    }

    public function setAutoPruneIntervalHours(int $hours): void
    {
        if (! in_array($hours, $this->allowedIntervalHours(), true)) {
            throw new \InvalidArgumentException('Invalid cache auto prune interval hours: '.$hours);
        }

        $this->settings->set(
            (string) config('cache_retention.setting_auto_prune_interval_hours'),
            (string) $hours
        );
    }

    /**
     * @return array{
     *     driver: string,
     *     tables_ready: bool,
     *     cache_total: int,
     *     cache_expired: int,
     *     locks_total: int,
     *     locks_expired: int
     * }
     */
    public function stats(): array
    {
        $driver = (string) config('cache.default');

        if (! $this->isDatabaseDriver() || ! $this->tablesExist()) {
            return [
                'driver' => $driver,
                'tables_ready' => false,
                'cache_total' => 0,
                'cache_expired' => 0,
                'locks_total' => 0,
                'locks_expired' => 0,
            ];
        }

        $now = now()->timestamp;
        $cacheTable = $this->cacheTable();
        $locksTable = $this->locksTable();

        return [
            'driver' => $driver,
            'tables_ready' => true,
            'cache_total' => (int) DB::table($cacheTable)->count(),
            'cache_expired' => (int) DB::table($cacheTable)->where('expiration', '<=', $now)->count(),
            'locks_total' => SchemaCache::hasTable($locksTable)
                ? (int) DB::table($locksTable)->count()
                : 0,
            'locks_expired' => SchemaCache::hasTable($locksTable)
                ? (int) DB::table($locksTable)->where('expiration', '<=', $now)->count()
                : 0,
        ];
    }

    /**
     * ลบแถวที่หมดอายุแล้ว (expiration <= now)
     *
     * @return array{cache: int, locks: int}
     */
    public function pruneExpired(): array
    {
        if (! $this->isDatabaseDriver() || ! $this->tablesExist()) {
            return ['cache' => 0, 'locks' => 0];
        }

        $now = now()->timestamp;
        $cacheDeleted = (int) DB::table($this->cacheTable())
            ->where('expiration', '<=', $now)
            ->delete();

        $locksDeleted = 0;
        $locksTable = $this->locksTable();
        if (SchemaCache::hasTable($locksTable)) {
            $locksDeleted = (int) DB::table($locksTable)
                ->where('expiration', '<=', $now)
                ->delete();
        }

        return ['cache' => $cacheDeleted, 'locks' => $locksDeleted];
    }

    /**
     * ล้างอัตโนมัติตามช่วงเวลา (throttle)
     *
     * @return array{cache: int, locks: int}
     */
    public function pruneIfDue(bool $force = false): array
    {
        if (! $this->autoPruneEnabled() || ! $this->isDatabaseDriver()) {
            return ['cache' => 0, 'locks' => 0];
        }

        $hours = max(1, $this->autoPruneIntervalHours());
        $lockKey = 'database_cache_auto_prune_lock';

        if (! $force && ! Cache::add($lockKey, 1, now()->addHours($hours))) {
            return ['cache' => 0, 'locks' => 0];
        }

        return $this->pruneExpired();
    }

    private function tablesExist(): bool
    {
        return SchemaCache::hasTable($this->cacheTable());
    }
}
