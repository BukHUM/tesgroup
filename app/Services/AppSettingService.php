<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AppSettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember($this->cacheKey($key), 3600, function () use ($key, $default) {
            $row = DB::table('tb_app_settings')->where('key', $key)->first();

            if ($row === null || $row->value === null) {
                return $default;
            }

            return $row->value;
        });
    }

    public function getInt(string $key, int $default): int
    {
        $value = $this->get($key, (string) $default);

        return (int) $value;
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

        Cache::forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return 'app_setting:'.$key;
    }
}
