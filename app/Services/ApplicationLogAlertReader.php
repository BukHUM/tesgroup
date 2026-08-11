<?php

namespace App\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class ApplicationLogAlertReader
{
    /** @var list<string> */
    private const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning'];

    private const TAIL_KB = 1024;

    private const SCAN_TAIL_KB = 2048;

    private const FIND_TAIL_KB = 4096;

    private const MAX_ENTRY_CHARS = 65536;

    public const SOURCE_WEB = 'web';

    public const SOURCE_MOBILE = 'mobile';

    /**
     * @return list<array{at: string, level: string, file: string, summary: string}>
     */
    public function recentAlerts(int $limit = 10, string $source = self::SOURCE_WEB): array
    {
        $limit = max(1, min(100, $limit));

        return array_values(array_slice($this->collectRecentAlerts($source, $limit), 0, $limit));
    }

    /**
     * @return LengthAwarePaginator<int, array{at: string, level: string, file: string, summary: string}>
     */
    public function paginateRecentAlerts(
        string $source = self::SOURCE_WEB,
        int $perPage = 10,
        int $page = 1,
        int $pool = 100,
    ): LengthAwarePaginator {
        $source = $this->normalizeSource($source);
        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);
        $pool = max($perPage, min(200, $pool));

        $entries = $this->collectRecentAlerts($source, $pool);
        $total = count($entries);
        $slice = array_values(array_slice($entries, ($page - 1) * $perPage, $perPage));

        return new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'alert_page',
        ]);
    }

    public function isMobileLogFile(string $fileName): bool
    {
        return str_starts_with(strtolower(basename($fileName)), 'mobile-app');
    }

    /**
     * @return list<array{at: string, level: string, file: string, summary: string}>
     */
    private function collectRecentAlerts(string $source, int $limit): array
    {
        $source = $this->normalizeSource($source);
        $fileLimit = $source === self::SOURCE_MOBILE ? 7 : 5;
        $entries = [];

        foreach (array_slice($this->logFilesOrdered($source), 0, $fileLimit) as $file) {
            $content = $this->readTail($file['path'], self::TAIL_KB);
            if ($content === null) {
                continue;
            }

            foreach ($this->parseAlertsFromContent($content, $file['name']) as $entry) {
                $entries[] = $entry;
            }
        }

        usort($entries, fn (array $a, array $b): int => strcmp($b['at'], $a['at']));

        return array_values(array_slice($entries, 0, max(1, $limit)));
    }

    private function normalizeSource(string $source): string
    {
        return $source === self::SOURCE_MOBILE ? self::SOURCE_MOBILE : self::SOURCE_WEB;
    }

    /**
     * สแกน log ท้ายไฟล์ตามระดับที่กำหนด (สำหรับ cron เปิดเคสอัตโนมัติ)
     *
     * @param  list<string>|null  $levels  null = ทุกระดับที่รองรับ
     * @return list<array{at: string, level: string, file: string, summary: string}>
     */
    public function scanAlerts(int $limit = 100, ?array $levels = null): array
    {
        $limit = max(1, min(500, $limit));
        $allowed = $levels !== null
            ? array_map('strtolower', $levels)
            : self::LEVELS;

        $entries = [];

        foreach (array_slice($this->logFilesOrdered(self::SOURCE_WEB), 0, 5) as $file) {
            $content = $this->readTail($file['path'], self::SCAN_TAIL_KB);
            if ($content === null) {
                continue;
            }

            foreach ($this->parseAlertsFromContent($content, $file['name']) as $entry) {
                if (in_array($entry['level'], $allowed, true)) {
                    $entries[] = $entry;
                }
            }
        }

        usort($entries, fn (array $a, array $b): int => strcmp($b['at'], $a['at']));

        return array_values(array_slice($entries, 0, $limit));
    }

    /**
     * @return array{at: string, level: string, file: string, summary: string, content: string}|null
     */
    public function findEntry(string $fileName, string $at, string $level, ?string $summary = null): ?array
    {
        $path = $this->resolveLogFilePath($fileName);
        if ($path === null) {
            return null;
        }

        $level = strtolower($level);
        if (! in_array($level, self::LEVELS, true)) {
            return null;
        }

        $entry = $this->findInFileContent($this->readTail($path, self::FIND_TAIL_KB), $fileName, $at, $level, $summary);
        if ($entry !== null) {
            return $entry;
        }

        $size = @filesize($path);
        if ($size !== false && $size > 0 && $size <= 20 * 1024 * 1024) {
            $full = @file_get_contents($path);

            return $this->findInFileContent($full !== false ? $full : null, $fileName, $at, $level, $summary);
        }

        return null;
    }

    public function resolveLogFilePath(string $name): ?string
    {
        $name = basename($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }
        if (! str_ends_with(strtolower($name), '.log')) {
            return null;
        }

        $baseReal = realpath(storage_path('logs'));
        if ($baseReal === false) {
            return null;
        }

        $candidate = $baseReal.DIRECTORY_SEPARATOR.$name;
        if (! is_file($candidate)) {
            return null;
        }

        $resolved = realpath($candidate);
        if ($resolved === false || ! is_file($resolved)) {
            return null;
        }

        $prefix = $baseReal.DIRECTORY_SEPARATOR;
        if (! Str::startsWith($resolved, $prefix)) {
            return null;
        }

        return $resolved;
    }

    /**
     * @return array{at: string, level: string, file: string, summary: string, content: string}|null
     */
    private function findInFileContent(
        ?string $content,
        string $fileName,
        string $at,
        string $level,
        ?string $summary,
    ): ?array {
        if ($content === null || trim($content) === '') {
            return null;
        }

        $summary = $summary !== null ? trim($summary) : null;

        foreach ($this->parseAlertsFromContent($content, $fileName, includeContent: true) as $entry) {
            if ($entry['at'] !== $at || $entry['level'] !== $level) {
                continue;
            }

            if ($summary !== null && $summary !== '' && ! $this->summaryMatches($entry['summary'], $summary)) {
                continue;
            }

            return $entry;
        }

        return null;
    }

    private function summaryMatches(string $entrySummary, string $needle): bool
    {
        if ($entrySummary === $needle) {
            return true;
        }

        $shortNeedle = Str::limit($needle, 80, '');
        $shortEntry = Str::limit($entrySummary, 80, '');

        return str_contains($entrySummary, $needle)
            || str_contains($needle, $entrySummary)
            || ($shortNeedle !== '' && str_contains($shortEntry, $shortNeedle));
    }

    /**
     * @return list<array{name: string, path: string, modified: int}>
     */
    private function logFilesOrdered(?string $source = null): array
    {
        $dir = storage_path('logs');
        if (! is_dir($dir)) {
            return [];
        }

        $source = $source !== null ? $this->normalizeSource($source) : null;
        $files = [];
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*.log') ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }

            $name = basename($path);
            $isMobile = $this->isMobileLogFile($name);
            if ($source === self::SOURCE_MOBILE && ! $isMobile) {
                continue;
            }
            if ($source === self::SOURCE_WEB && $isMobile) {
                continue;
            }

            $mtime = @filemtime($path);

            $files[] = [
                'name' => $name,
                'path' => $path,
                'modified' => $mtime !== false ? $mtime : 0,
            ];
        }

        usort($files, fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);

        return $files;
    }

    private function readTail(string $path, int $maxKb): ?string
    {
        if (! is_readable($path)) {
            return null;
        }

        $maxKb = max(64, min(2048, $maxKb));
        $maxBytes = $maxKb * 1024;
        $size = @filesize($path);

        if ($size === false || $size === 0) {
            return $size === 0 ? '' : null;
        }

        if ($size <= $maxBytes) {
            $content = @file_get_contents($path);

            return $content !== false ? $content : null;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        fseek($handle, -$maxBytes, SEEK_END);
        $chunk = fread($handle, $maxBytes);
        fclose($handle);

        if ($chunk === false || $chunk === '') {
            return null;
        }

        $firstNl = strpos($chunk, "\n");
        if ($firstNl !== false) {
            $chunk = substr($chunk, $firstNl + 1);
        }

        return $chunk;
    }

    /**
     * @return list<array{at: string, level: string, file: string, summary: string, content?: string}>
     */
    private function parseAlertsFromContent(string $content, string $fileName, bool $includeContent = false): array
    {
        $content = trim($content);
        if ($content === '') {
            return [];
        }

        $chunks = preg_split('/\r?\n(?=\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\])/', $content) ?: [];
        $entries = [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (! preg_match('/^\[([^\]]+)\] \w+\.(\w+): (.+)$/s', $chunk, $matches)) {
                continue;
            }

            $level = strtolower($matches[2]);
            if (! in_array($level, self::LEVELS, true)) {
                continue;
            }

            $body = $matches[3];
            $firstLine = trim(strtok($body, "\n") ?: $body);
            if (preg_match('/^(.+?)\s+\{/', $firstLine, $summaryMatch)) {
                $firstLine = trim($summaryMatch[1]);
            }

            $row = [
                'at' => $matches[1],
                'level' => $level,
                'file' => $fileName,
                'summary' => Str::limit($firstLine, 220),
            ];

            if ($includeContent) {
                $row['content'] = Str::limit($chunk, self::MAX_ENTRY_CHARS, "\n… (ตัดข้อความที่เหลือ)");
            }

            $entries[] = $row;
        }

        return $entries;
    }
}
