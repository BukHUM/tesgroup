<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AppSettingService
{
    /** @var array<string, mixed> Resolved values for the current HTTP/console request. */
    private array $resolved = [];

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

        $rows = DB::table('tb_app_settings')
            ->whereIn('key', $missing)
            ->pluck('value', 'key');

        foreach ($keyDefaults as $key => $default) {
            if (array_key_exists($key, $this->resolved)) {
                continue;
            }

            $raw = $rows[$key] ?? null;
            $this->resolved[$key] = ($raw !== null && $raw !== '') ? $raw : $default;
        }
    }

    public function set(string $key, mixed $value): void
    {
        $stored = is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        $now = now();

        $exists = DB::table('tb_app_settings')->where('key', $key)->exists();

        if ($exists) {
            DB::table('tb_app_settings')->where('key', $key)->update([
                'value' => $stored,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => $stored,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        unset($this->resolved[$key]);
        Cache::forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return 'app_setting:'.$key;
    }
}
