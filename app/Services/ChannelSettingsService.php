<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ChannelSettingsService
{
    private const NOT_SET = '__CHANNEL_NOT_SET__';

    /** @var array<string, mixed> Request-scoped raw values (avoids repeat DB hits for same key). */
    private array $rawMemo = [];

    public function get(string $channel, string $key, mixed $default = null): mixed
    {
        $meta = $this->keyMeta($channel, $key);
        if ($meta === null) {
            return $default;
        }

        $raw = $this->getRawFromDb($channel, $key);
        if ($raw !== self::NOT_SET) {
            return $this->castValue($meta['type'] ?? 'string', $raw);
        }

        return $this->resolveEnvFallback($channel, $key, $default);
    }

    public function getString(string $channel, string $key, ?string $default = null): ?string
    {
        $value = $this->get($channel, $key, $default);

        if ($value === null) {
            return null;
        }

        $string = is_scalar($value) ? (string) $value : '';

        return $string !== '' ? $string : null;
    }

    public function getBool(string $channel, string $key, bool $default = false): bool
    {
        return (bool) $this->get($channel, $key, $default);
    }

    public function getFloat(string $channel, string $key, float $default = 0.0): float
    {
        return (float) $this->get($channel, $key, $default);
    }

    public function hasDbValue(string $channel, string $key): bool
    {
        return $this->getRawFromDb($channel, $key) !== self::NOT_SET;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(string $channel, array $values, ?int $updatedBy = null): void
    {
        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }
            $meta = $this->keyMeta($channel, (string) $key);
            if ($meta === null) {
                continue;
            }
            $this->set($channel, (string) $key, $value, (bool) ($meta['secret'] ?? false), $updatedBy);
        }
    }

    public function set(
        string $channel,
        string $key,
        mixed $value,
        bool $isSecret = false,
        ?int $updatedBy = null,
    ): void {
        $meta = $this->keyMeta($channel, $key);
        if ($meta === null) {
            return;
        }

        $stored = $this->serializeForStorage($meta['type'] ?? 'string', $value);
        if ($isSecret && $stored !== null && $stored !== '') {
            $stored = Crypt::encryptString($stored);
        }

        $now = now();
        $exists = DB::table('tb_notification_channel_config')
            ->where('channel', $channel)
            ->where('config_key', $key)
            ->exists();

        $row = [
            'config_value' => $stored,
            'is_secret' => $isSecret ? 1 : 0,
            'updated_by' => $updatedBy,
            'updated_at' => $now,
        ];

        if ($exists) {
            DB::table('tb_notification_channel_config')
                ->where('channel', $channel)
                ->where('config_key', $key)
                ->update($row);
        } else {
            DB::table('tb_notification_channel_config')->insert(array_merge($row, [
                'channel' => $channel,
                'config_key' => $key,
                'created_at' => $now,
            ]));
        }

        $this->forgetCache($channel, $key);
    }

    public function isLineConfigured(): bool
    {
        $token = $this->getLineValue('channel_access_token');

        return is_string($token) && $token !== '';
    }

    public function isEmailConfigured(): bool
    {
        if (! $this->getBool('email', 'enabled', false)) {
            return false;
        }

        $host = $this->getString('email', 'host');

        return filled($host);
    }

    public function getLineValue(string $key): mixed
    {
        return $this->get('line', $key, $this->lineConfigFallback($key));
    }

    public function getPortalValue(string $key): mixed
    {
        return $this->get('portal', $key, $this->portalConfigFallback($key));
    }

    public function isPortalLineLoginConfigured(): bool
    {
        $this->preloadChannel('portal', ['login_channel_id', 'login_channel_secret', 'liff_id']);

        $id = $this->getString('portal', 'login_channel_id');
        $secret = $this->getString('portal', 'login_channel_secret');

        return filled($id) && filled($secret);
    }

    public function getPortalLiffId(): ?string
    {
        $this->preloadChannel('portal', ['login_channel_id', 'login_channel_secret', 'liff_id']);

        return $this->getString('portal', 'liff_id');
    }

    /**
     * Load channel config keys in one query and warm request + Cache memo.
     *
     * @param  list<string>|null  $keys  null = all keys defined for the channel
     */
    public function preloadChannel(string $channel, ?array $keys = null): void
    {
        $defined = array_keys(config("notification.channels.{$channel}", []));
        $keys = $keys === null ? $defined : array_values(array_intersect($defined, $keys));
        if ($keys === []) {
            return;
        }

        $missing = [];
        foreach ($keys as $key) {
            $memoKey = $this->memoKey($channel, $key);
            if (array_key_exists($memoKey, $this->rawMemo)) {
                continue;
            }
            $cacheKey = $this->cacheKey($channel, $key);
            if (Cache::has($cacheKey)) {
                $this->rawMemo[$memoKey] = Cache::get($cacheKey);

                continue;
            }
            $missing[] = $key;
        }

        if ($missing === []) {
            return;
        }

        $rows = DB::table('tb_notification_channel_config')
            ->where('channel', $channel)
            ->whereIn('config_key', $missing)
            ->get(['config_key', 'config_value', 'is_secret']);

        $byKey = [];
        foreach ($rows as $row) {
            $byKey[(string) $row->config_key] = $row;
        }

        foreach ($missing as $key) {
            $raw = self::NOT_SET;
            $row = $byKey[$key] ?? null;
            if ($row !== null) {
                $value = $row->config_value;
                if ($value !== null && $value !== '') {
                    if ((bool) $row->is_secret) {
                        try {
                            $value = Crypt::decryptString($value);
                            $raw = $value;
                        } catch (\Throwable) {
                            $raw = self::NOT_SET;
                        }
                    } else {
                        $raw = $value;
                    }
                }
            }

            $memoKey = $this->memoKey($channel, $key);
            $this->rawMemo[$memoKey] = $raw;
            Cache::put($this->cacheKey($channel, $key), $raw, (int) config('notification.cache_ttl_seconds', 300));
        }
    }

    public function getEmailValue(string $key): mixed
    {
        return $this->get('email', $key, $this->emailConfigFallback($key));
    }

    /**
     * @return array{configured: bool, enabled: bool, source: string, keys_in_db: int}
     */
    public function getChannelSummary(string $channel): array
    {
        $this->preloadChannel($channel);

        $keys = array_keys(config("notification.channels.{$channel}", []));
        $inDb = 0;
        foreach ($keys as $key) {
            if ($this->hasDbValue($channel, $key)) {
                $inDb++;
            }
        }

        $enabled = $channel === 'line'
            ? $this->getBool('line', 'enabled', true)
            : $this->getBool('email', 'enabled', false);

        $configured = $channel === 'line'
            ? $this->isLineConfigured()
            : $this->isEmailConfigured();

        return [
            'configured' => $configured,
            'enabled' => $enabled,
            'source' => $inDb > 0 ? 'database' : 'env',
            'keys_in_db' => $inDb,
        ];
    }

    /**
     * @return int จำนวนคีย์ที่นำเข้า
     */
    public function importFromEnv(string $channel, bool $overwrite = false): int
    {
        $keys = config("notification.channels.{$channel}", []);
        $imported = 0;

        foreach ($keys as $key => $meta) {
            if ($this->hasDbValue($channel, $key) && ! $overwrite) {
                continue;
            }

            $envKey = $meta['env'] ?? null;
            $value = null;
            if (is_string($envKey) && $envKey !== '') {
                $value = env($envKey);
            }
            if ($value === null || $value === '') {
                $value = $this->resolveEnvFallback($channel, (string) $key, $meta['default'] ?? null);
            }
            if ($value === null || $value === '') {
                continue;
            }

            $this->set(
                $channel,
                (string) $key,
                $value,
                (bool) ($meta['secret'] ?? false),
            );
            $imported++;
        }

        return $imported;
    }

    /**
     * @return array<string, mixed>
     */
    public function allForChannel(string $channel, bool $maskSecrets = true): array
    {
        $this->preloadChannel($channel);

        $keys = config("notification.channels.{$channel}", []);
        $out = [];
        foreach (array_keys($keys) as $key) {
            $value = $this->get($channel, $key);
            if ($maskSecrets && ($keys[$key]['secret'] ?? false) && filled($value)) {
                $out[$key] = '********';
                $out[$key.'_has_value'] = true;
            } else {
                $out[$key] = $value;
            }
            $out[$key.'_from_db'] = $this->hasDbValue($channel, $key);
        }

        if ($channel === 'email') {
            return $this->applyGmailSmtpPresetToFormSettings($out);
        }

        return $out;
    }

    /**
     * @return array{host: string, port: int, encryption: string}
     */
    public function gmailSmtpPreset(): array
    {
        $preset = config('notification.smtp_presets.gmail', []);

        return [
            'host' => (string) ($preset['host'] ?? 'smtp.gmail.com'),
            'port' => (int) ($preset['port'] ?? 587),
            'encryption' => (string) ($preset['encryption'] ?? 'tls'),
        ];
    }

    /**
     * ใช้ค่า Gmail เป็นค่าเริ่มต้นบนฟอร์มเมื่อยังไม่บันทึกใน DB และค่าจาก .env เป็นค่า dev (127.0.0.1 / mailpit)
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function applyGmailSmtpPresetToFormSettings(array $settings): array
    {
        $mailer = (string) ($settings['mailer'] ?? 'smtp');
        if ($mailer !== 'smtp') {
            return $settings;
        }

        $preset = $this->gmailSmtpPreset();

        foreach (['host', 'port', 'encryption'] as $key) {
            if (! empty($settings[$key.'_from_db'])) {
                continue;
            }
            $current = $settings[$key] ?? null;
            if ($this->shouldReplaceWithGmailPreset($key, $current)) {
                $settings[$key] = $preset[$key];
            }
        }

        if (empty($settings['from_name_from_db']) && $this->isPlaceholderFromName($settings['from_name'] ?? null)) {
            $settings['from_name'] = config('app.name');
        }

        if (empty($settings['from_address_from_db']) && $this->isPlaceholderFromAddress($settings['from_address'] ?? null)) {
            $settings['from_address'] = '';
        }

        return $settings;
    }

    private function getRawFromDb(string $channel, string $key): mixed
    {
        $memoKey = $this->memoKey($channel, $key);
        if (array_key_exists($memoKey, $this->rawMemo)) {
            return $this->rawMemo[$memoKey];
        }

        $cacheKey = $this->cacheKey($channel, $key);

        $raw = Cache::remember($cacheKey, (int) config('notification.cache_ttl_seconds', 300), function () use ($channel, $key) {
            $row = DB::table('tb_notification_channel_config')
                ->where('channel', $channel)
                ->where('config_key', $key)
                ->first();

            if ($row === null) {
                return self::NOT_SET;
            }

            $value = $row->config_value;
            if ($value === null || $value === '') {
                return self::NOT_SET;
            }

            if ((bool) $row->is_secret) {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable) {
                    return self::NOT_SET;
                }
            }

            return $value;
        });

        $this->rawMemo[$memoKey] = $raw;

        return $raw;
    }

    private function forgetCache(string $channel, string $key): void
    {
        unset($this->rawMemo[$this->memoKey($channel, $key)]);
        Cache::forget($this->cacheKey($channel, $key));
    }

    private function cacheKey(string $channel, string $key): string
    {
        return 'notification_channel:'.$channel.':'.$key;
    }

    private function memoKey(string $channel, string $key): string
    {
        return $channel."\0".$key;
    }

    /**
     * @return array{secret?: bool, env?: ?string, default?: mixed, type?: string}|null
     */
    private function keyMeta(string $channel, string $key): ?array
    {
        $meta = config("notification.channels.{$channel}.{$key}");

        return is_array($meta) ? $meta : null;
    }

    private function resolveEnvFallback(string $channel, string $key, mixed $default): mixed
    {
        if ($channel === 'line') {
            return $this->lineConfigFallback($key) ?? $default;
        }
        if ($channel === 'portal') {
            return $this->portalConfigFallback($key) ?? $default;
        }
        if ($channel === 'email') {
            return $this->emailConfigFallback($key) ?? $default;
        }

        $meta = $this->keyMeta($channel, $key);

        return $meta['default'] ?? $default;
    }

    private function lineConfigFallback(string $key): mixed
    {
        return match ($key) {
            'enabled' => filled(config('line.channel_access_token')),
            'channel_secret' => config('line.channel_secret'),
            'channel_access_token' => config('line.channel_access_token'),
            'near_distance_km' => (float) config('line.near_distance_km', 3),
            'webhook_enabled' => (bool) config('line.webhook_enabled', true),
            'webhook_skip_signature_verify' => (bool) config('line.webhook_skip_signature_verify', false),
            'web_test_driver_lat' => config('line.web_test.driver_lat'),
            'web_test_driver_lng' => config('line.web_test.driver_lng'),
            default => null,
        };
    }

    private function portalConfigFallback(string $key): mixed
    {
        return match ($key) {
            'login_channel_id' => config('portal.line_login.channel_id'),
            'login_channel_secret' => config('portal.line_login.channel_secret'),
            'liff_id' => config('portal.liff.id'),
            default => null,
        };
    }

    private function emailConfigFallback(string $key): mixed
    {
        $preset = $this->gmailSmtpPreset();

        return match ($key) {
            'enabled' => false,
            'mailer' => 'smtp',
            'host' => $this->shouldReplaceWithGmailPreset('host', config('mail.mailers.smtp.host'))
                ? $preset['host']
                : config('mail.mailers.smtp.host'),
            'port' => $this->shouldReplaceWithGmailPreset('port', (int) config('mail.mailers.smtp.port', 587))
                ? $preset['port']
                : (int) config('mail.mailers.smtp.port', 587),
            'encryption' => $this->shouldReplaceWithGmailPreset('encryption', config('mail.mailers.smtp.encryption') ?? 'tls')
                ? $preset['encryption']
                : (config('mail.mailers.smtp.encryption') ?? 'tls'),
            'username' => config('mail.mailers.smtp.username'),
            'password' => config('mail.mailers.smtp.password'),
            'from_address' => $this->isPlaceholderFromAddress(config('mail.from.address'))
                ? null
                : config('mail.from.address'),
            'from_name' => $this->isPlaceholderFromName(config('mail.from.name'))
                ? config('app.name')
                : config('mail.from.name'),
            default => null,
        };
    }

    private function shouldReplaceWithGmailPreset(string $key, mixed $value): bool
    {
        return match ($key) {
            'host' => $this->isDevMailHost($value),
            'port' => $this->isDevMailPort($value),
            'encryption' => $this->isDevMailHost(config('mail.mailers.smtp.host'))
                || $this->isDevMailPort((int) config('mail.mailers.smtp.port', 0)),
            default => false,
        };
    }

    private function isDevMailHost(mixed $host): bool
    {
        $host = strtolower(trim((string) ($host ?? '')));

        if ($host === '') {
            return true;
        }

        return in_array($host, ['127.0.0.1', 'localhost', 'mailpit', 'mailhog', '0.0.0.0'], true)
            || str_ends_with($host, '.local');
    }

    private function isDevMailPort(mixed $port): bool
    {
        return in_array((int) $port, [25, 1025, 2525], true);
    }

    private function isPlaceholderFromAddress(mixed $address): bool
    {
        if ($address === null || $address === '') {
            return true;
        }

        $address = strtolower((string) $address);

        return in_array($address, ['hello@example.com', 'example@example.com', 'null'], true)
            || str_ends_with($address, '@example.com');
    }

    private function isPlaceholderFromName(mixed $name): bool
    {
        if ($name === null || trim((string) $name) === '') {
            return true;
        }

        return in_array(strtolower(trim((string) $name)), ['example', 'laravel'], true);
    }

    private function serializeForStorage(string $type, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => $value ? '1' : '0',
            'int' => (string) (int) $value,
            'float' => (string) (float) $value,
            default => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }

    private function castValue(string $type, mixed $raw): mixed
    {
        return match ($type) {
            'bool' => in_array((string) $raw, ['1', 'true', 'yes'], true),
            'int' => (int) $raw,
            'float' => (float) $raw,
            default => $raw,
        };
    }
}
