<?php

namespace App\Services;

use App\Support\SchemaCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AppSettingService
{
    /** @var array<string, mixed> Resolved values for the current HTTP/console request. */
    private array $resolved = [];

    /** @var array<string, mixed> Pending writes while batching. */
    private array $batchPending = [];

    private bool $batchMode = false;

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }

        $value = Cache::remember($this->cacheKey($key), 3600, function () use ($key, $default) {
            $row = DB::table('tb_app_settings')->where('key', $key)->first();

            if ($row === null || $row->value === null) {
                return $default;
            }

            return $row->value;
        });

        $this->resolved[$key] = $value;

        return $value;
    }

    public function getInt(string $key, int $default): int
    {
        $value = $this->get($key, (string) $default);

        return (int) $value;
    }

    /**
     * โหลดหลาย key ในครั้งเดียว (หนึ่ง query) — ลดการยิงตาราง cache เมื่อใช้ CACHE_STORE=database
     *
     * @param  array<string, mixed>  $keyDefaults  key => default value
     */
    public function warmUp(array $keyDefaults): void
    {
        $missing = [];
        foreach ($keyDefaults as $key => $default) {
            if (! array_key_exists($key, $this->resolved)) {
                $missing[] = $key;
            }
        }

        if ($missing === []) {
            return;
        }

        // Prefer defaults when the settings table is not migrated yet (tests / mid-deploy).
        $rows = SchemaCache::hasTable('tb_app_settings')
            ? DB::table('tb_app_settings')->whereIn('key', $missing)->pluck('value', 'key')
            : collect();

        foreach ($keyDefaults as $key => $default) {
            if (array_key_exists($key, $this->resolved)) {
                continue;
            }

            $raw = $rows[$key] ?? null;
            $value = ($raw !== null && $raw !== '') ? $raw : $default;
            $this->resolved[$key] = $value;
            // Seed Laravel cache so later requests / other get() paths skip per-key SELECTs.
            Cache::put($this->cacheKey($key), $value, 3600);
        }
    }

    public function set(string $key, mixed $value): void
    {
        if ($this->batchMode) {
            $this->batchPending[$key] = $value;
            unset($this->resolved[$key]);

            return;
        }

        $this->setMany([$key => $value]);
    }

    /**
     * @param  array<string, mixed>  $keyValues
     */
    public function setMany(array $keyValues): void
    {
        if ($keyValues === []) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($keyValues as $key => $value) {
            $rows[] = [
                'key' => $key,
                'value' => $this->normalizeStoredValue($value),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            unset($this->resolved[$key]);
            Cache::forget($this->cacheKey($key));
        }

        DB::table('tb_app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);
    }

    public function beginBatch(): void
    {
        $this->batchMode = true;
        $this->batchPending = [];
    }

    public function commitBatch(): void
    {
        if (! $this->batchMode) {
            return;
        }

        $pending = $this->batchPending;
        $this->batchMode = false;
        $this->batchPending = [];
        $this->setMany($pending);
    }

    private function normalizeStoredValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    private function cacheKey(string $key): string
    {
        return 'app_setting:'.$key;
    }
}
