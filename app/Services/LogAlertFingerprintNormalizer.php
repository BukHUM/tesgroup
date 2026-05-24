<?php

namespace App\Services;

use Illuminate\Support\Str;

class LogAlertFingerprintNormalizer
{
    /**
     * @param  array{level?: string, file?: string, summary?: string, content?: string|null}  $alert
     */
    public function fingerprint(array $alert): string
    {
        return hash('sha256', $this->signature($alert));
    }

    /**
     * @param  array{level?: string, file?: string, summary?: string, content?: string|null}  $alert
     */
    public function signature(array $alert): string
    {
        $level = strtolower((string) ($alert['level'] ?? 'error'));
        $file = $this->normalizeLogFile((string) ($alert['file'] ?? 'laravel.log'));
        $summary = $this->normalizeSummary((string) ($alert['summary'] ?? ''));
        $exception = $this->extractExceptionClass((string) ($alert['content'] ?? ''));

        $parts = array_filter([$level, $file, $exception, $summary], fn (string $part): bool => $part !== '');

        return strtolower(implode('|', $parts));
    }

    public function normalizeLogFile(string $fileName): string
    {
        $fileName = basename(trim($fileName));
        if ($fileName === '') {
            return 'laravel.log';
        }

        if (preg_match('/^(laravel)(?:-\d{4}-\d{2}-\d{2})?\.log$/i', $fileName, $matches) === 1) {
            return strtolower($matches[1]).'.log';
        }

        return strtolower($fileName);
    }

    public function normalizeSummary(string $summary): string
    {
        $text = trim($summary);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/file_put_contents\s*\([^)]+\)/i', 'file_put_contents(<PATH>)', $text) ?? $text;
        $text = preg_replace('/fopen\s*\([^)]+\)/i', 'fopen(<PATH>)', $text) ?? $text;
        $text = preg_replace('/(?:[A-Za-z]:\\\\|\/)[\w.\-\/\\\\]+(?:storage)[\w.\-\/\\\\]*/i', '<STORAGE>', $text) ?? $text;
        $text = preg_replace('/\b[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b/i', '<UUID>', $text) ?? $text;
        $text = preg_replace('/\b[0-9a-f]{16,}\b/i', '<HASH>', $text) ?? $text;
        $text = preg_replace('/\b\d{10,}\b/', '<TS>', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return Str::limit(trim($text), 200, '');
    }

    public function extractExceptionClass(string $content): string
    {
        if ($content === '') {
            return '';
        }

        if (preg_match('/(?:^|\n)([A-Za-z0-9_\\\\]+(?:Exception|Error))(?:[:\s]|$)/m', $content, $matches) === 1) {
            $class = class_basename(str_replace('\\\\', '\\', $matches[1]));

            return $class !== '' ? $class : '';
        }

        return '';
    }
}
