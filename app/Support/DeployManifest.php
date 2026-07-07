<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * ข้อมูล source code / deploy จาก Git — อ่านจาก storage/app/deploy.json (สร้างตอน deploy)
 */
class DeployManifest
{
    public static function path(): string
    {
        return storage_path('app/deploy.json');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function read(): ?array
    {
        $path = self::path();
        if (! is_file($path)) {
            return null;
        }

        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function collectFromGit(): array
    {
        $base = base_path();
        $branch = self::gitLine($base, ['rev-parse', '--abbrev-ref', 'HEAD']) ?? 'unknown';
        $commitFull = self::gitLine($base, ['rev-parse', 'HEAD']) ?? '';
        $commitShort = self::gitLine($base, ['rev-parse', '--short=7', 'HEAD']) ?? '';
        $committedAt = self::gitLine($base, ['log', '-1', '--format=%cI']);
        $commitMessage = self::gitLine($base, ['log', '-1', '--format=%s']);

        $now = now()->toIso8601String();

        return [
            'branch' => $branch,
            'commit' => $commitFull,
            'commit_short' => $commitShort,
            'commit_message' => $commitMessage ?? '',
            'committed_at' => $committedAt,
            'deployed_at' => $now,
            'written_at' => $now,
            'hostname' => (string) (gethostname() ?: php_uname('n')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function write(array $data): void
    {
        $dir = dirname(self::path());
        if (! is_dir($dir)) {
            File::ensureDirectoryExists($dir);
        }

        $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        File::put(self::path(), $payload.PHP_EOL);
    }

    /**
     * @return array<string, mixed>
     */
    public static function writeFromGit(): array
    {
        $data = self::collectFromGit();
        self::write($data);

        return $data;
    }

    /**
     * อ่าน HEAD จาก Git โดยไม่ตั้งเวลา deploy (ใช้แสดงผลเมื่อ manifest ค้าง)
     *
     * @return array<string, mixed>
     */
    public static function readGitHead(): array
    {
        $data = self::collectFromGit();
        unset($data['deployed_at'], $data['written_at']);

        return $data;
    }

    private static function gitLine(string $base, array $args): ?string
    {
        if (! is_dir($base.DIRECTORY_SEPARATOR.'.git')) {
            return null;
        }

        try {
            $result = Process::path($base)->run(array_merge(['git'], $args));
        } catch (\Throwable) {
            return null;
        }

        if (! $result->successful()) {
            return null;
        }

        $line = trim($result->output());

        return $line !== '' ? $line : null;
    }

    public static function parseTimestamp(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
