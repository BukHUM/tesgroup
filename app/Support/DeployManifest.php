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

    /**
     * อ่าน branch/commit จากไฟล์ใน .git โดยไม่ shell `git` (ถูกกับ web request)
     *
     * @return array{branch: string, commit: string, commit_short: string, head_mtime: int|null}|null
     */
    public static function readWorkingTreeHead(?string $basePath = null): ?array
    {
        $base = $basePath ?? base_path();
        $gitPath = $base.DIRECTORY_SEPARATOR.'.git';
        $gitDir = null;

        if (is_file($gitPath)) {
            $raw = trim((string) file_get_contents($gitPath));
            if (! preg_match('/^gitdir:\s*(.+)$/i', $raw, $matches)) {
                return null;
            }
            $gitDir = trim($matches[1]);
            if (! self::isAbsolutePath($gitDir)) {
                $gitDir = $base.DIRECTORY_SEPARATOR.$gitDir;
            }
        } elseif (is_dir($gitPath)) {
            $gitDir = $gitPath;
        }

        if ($gitDir === null || ! is_dir($gitDir)) {
            return null;
        }

        $headFile = $gitDir.DIRECTORY_SEPARATOR.'HEAD';
        if (! is_file($headFile)) {
            return null;
        }

        $head = trim((string) file_get_contents($headFile));
        $mtime = @filemtime($headFile) ?: null;
        $branch = 'HEAD';
        $commit = null;

        if (str_starts_with($head, 'ref:')) {
            $ref = trim(substr($head, strlen('ref:')));
            if (str_starts_with($ref, 'refs/heads/')) {
                $branch = substr($ref, strlen('refs/heads/'));
            } else {
                $branch = $ref;
            }

            $refFile = $gitDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $ref);
            if (is_file($refFile)) {
                $commit = trim((string) file_get_contents($refFile));
                $mtime = @filemtime($refFile) ?: $mtime;
            } else {
                $commit = self::resolvePackedRef($gitDir, $ref);
            }
        } elseif (preg_match('/^[0-9a-f]{40,64}$/i', $head) === 1) {
            $commit = strtolower($head);
        }

        if ($commit === null || $commit === '' || preg_match('/^[0-9a-f]{7,64}$/i', $commit) !== 1) {
            return null;
        }

        $commit = strtolower($commit);

        return [
            'branch' => $branch !== '' ? $branch : 'unknown',
            'commit' => $commit,
            'commit_short' => substr($commit, 0, 7),
            'head_mtime' => $mtime,
        ];
    }

    private static function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        if ($path[0] === '/' || $path[0] === '\\') {
            return true;
        }

        return (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }

    private static function resolvePackedRef(string $gitDir, string $ref): ?string
    {
        $packed = $gitDir.DIRECTORY_SEPARATOR.'packed-refs';
        if (! is_file($packed)) {
            return null;
        }

        $handle = fopen($packed, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '^')) {
                    continue;
                }
                $parts = preg_split('/\s+/', $line, 2);
                if (! is_array($parts) || count($parts) !== 2) {
                    continue;
                }
                if ($parts[1] === $ref && preg_match('/^[0-9a-f]{40,64}$/i', $parts[0]) === 1) {
                    return strtolower($parts[0]);
                }
            }
        } finally {
            fclose($handle);
        }

        return null;
    }

    private static function gitLine(string $base, array $args): ?string
    {
        if (! is_dir($base.DIRECTORY_SEPARATOR.'.git') && ! is_file($base.DIRECTORY_SEPARATOR.'.git')) {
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
