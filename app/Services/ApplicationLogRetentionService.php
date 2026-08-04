<?php

namespace App\Services;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ApplicationLogRetentionService
{
    private ?int $cachedCurrentDays = null;

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    /**
     * @return list<int>
     */
    public function allowedDays(): array
    {
        $options = config('app_log.retention_days_options', [7, 14, 30, 60, 90]);

        return array_values(array_map('intval', $options));
    }

    public function defaultDays(): int
    {
        return (int) config('app_log.retention_days_default', 30);
    }

    public function currentDays(): int
    {
        if ($this->cachedCurrentDays !== null) {
            return $this->cachedCurrentDays;
        }

        $days = $this->settings->getInt(
            (string) config('app_log.setting_key', 'app_log_retention_days'),
            $this->defaultDays()
        );

        return $this->cachedCurrentDays = in_array($days, $this->allowedDays(), true)
            ? $days
            : $this->defaultDays();
    }

    public function setDays(int $days): void
    {
        if (! in_array($days, $this->allowedDays(), true)) {
            throw new \InvalidArgumentException('Invalid app log retention days: '.$days);
        }

        $this->settings->set(
            (string) config('app_log.setting_key', 'app_log_retention_days'),
            $days
        );

        $this->cachedCurrentDays = null;
        Cache::forget('mobile_app_log_retention_days_v1');
    }

    public function cutoffDate(?int $days = null): Carbon
    {
        return Carbon::now()->subDays($days ?? $this->currentDays());
    }

    /**
     * @return array<int, array{name: string, size: int, modified: int}>
     */
    public function listLogFiles(): array
    {
        $logsDir = storage_path('logs');
        $baseReal = realpath($logsDir);
        if ($baseReal === false || ! is_dir($baseReal)) {
            return [];
        }

        $files = [];
        foreach (File::files($baseReal) as $path) {
            $path = (string) $path;
            if (! is_file($path) || ! str_ends_with(strtolower(basename($path)), '.log')) {
                continue;
            }
            $mtime = @filemtime($path);

            $files[] = [
                'name' => basename($path),
                'size' => (int) (@filesize($path) ?: 0),
                'modified' => $mtime !== false ? $mtime : 0,
            ];
        }

        usort($files, fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);

        return $files;
    }

    public function resolveLogPath(string $filename): ?string
    {
        $filename = basename($filename);
        if ($filename === '' || ! str_ends_with(strtolower($filename), '.log')) {
            return null;
        }

        if (preg_match('/[\\\\\/:\*\?"<>\|]/', $filename)) {
            return null;
        }

        $logsDir = storage_path('logs');
        $baseReal = realpath($logsDir);
        if ($baseReal === false) {
            return null;
        }

        $resolved = realpath($logsDir.DIRECTORY_SEPARATOR.$filename);
        if ($resolved === false) {
            $candidate = $logsDir.DIRECTORY_SEPARATOR.$filename;
            if (! is_file($candidate)) {
                return null;
            }
            $resolved = realpath($candidate) ?: $candidate;
        }

        $prefix = $baseReal.DIRECTORY_SEPARATOR;
        if (! Str::startsWith($resolved, $prefix)) {
            return null;
        }

        return $resolved;
    }

    /**
     * ล้างเนื้อหาไฟล์ (ไฟล์ยังอยู่)
     */
    public function clearFileContent(string $filename): void
    {
        $path = $this->resolveLogPath($filename);
        if ($path === null) {
            throw new \InvalidArgumentException('ไม่พบไฟล์หรือไม่อนุญาตให้ล้างไฟล์นี้');
        }

        File::put($path, '');
    }

    /**
     * ลบไฟล์ .log ทั้งหมดใน storage/logs
     *
     * @return list<string> ชื่อไฟล์ที่ลบ
     */
    public function deleteAllLogFiles(): array
    {
        $deleted = [];
        foreach ($this->listLogFiles() as $file) {
            $path = $this->resolveLogPath($file['name']);
            if ($path === null) {
                continue;
            }
            if (@unlink($path)) {
                $deleted[] = $file['name'];
            }
        }

        return $deleted;
    }

    /**
     * ลบไฟล์ .log ที่แก้ไขล่าสุดเก่ากว่าจำนวนวันที่กำหนด
     *
     * @return list<string> ชื่อไฟล์ที่ลบ
     */
    public function pruneExpired(?int $days = null): array
    {
        $days = $days ?? $this->currentDays();
        if ($days <= 0) {
            return [];
        }

        $cutoffTs = $this->cutoffDate($days)->getTimestamp();
        $deleted = [];

        foreach ($this->listLogFiles() as $file) {
            if (($file['modified'] ?? 0) >= $cutoffTs) {
                continue;
            }

            $path = $this->resolveLogPath($file['name']);
            if ($path === null) {
                continue;
            }

            if (@unlink($path)) {
                $deleted[] = $file['name'];
            }
        }

        return $deleted;
    }

    /**
     * ล้างไฟล์เก่าอัตโนมัติ (throttle)
     */
    public function pruneIfDue(bool $force = false): array
    {
        $hours = (int) config('app_log.auto_prune_interval_hours', 12);
        $lockKey = 'app_log_auto_prune_lock';

        if (! $force && ! Cache::add($lockKey, 1, now()->addHours(max(1, $hours)))) {
            return [];
        }

        $deleted = $this->pruneExpired();

        if ($deleted !== []) {
            AuditLog::logActivity(
                'clear_logs',
                'ลบไฟล์ log แอปเก่าอัตโนมัติ '.count($deleted).' ไฟล์ (เก็บ '.$this->currentDays().' วัน)',
                [
                    'deleted_files' => $deleted,
                    'retention_days' => $this->currentDays(),
                    'cutoff' => $this->cutoffDate()->toIso8601String(),
                ]
            );
        }

        return $deleted;
    }
}
