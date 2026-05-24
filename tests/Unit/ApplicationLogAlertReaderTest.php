<?php

namespace Tests\Unit;

use App\Services\ApplicationLogAlertReader;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApplicationLogAlertReaderTest extends TestCase
{
    #[Test]
    public function it_parses_warning_and_error_lines_from_log_content(): void
    {
        $reader = new class extends ApplicationLogAlertReader
        {
            public function parseForTest(string $content, string $file = 'laravel.log'): array
            {
                $method = new \ReflectionMethod(ApplicationLogAlertReader::class, 'parseAlertsFromContent');
                $method->setAccessible(true);

                return $method->invoke($this, $content, $file);
            }
        };

        $content = <<<'LOG'
[2026-05-24 10:00:00] local.INFO: ignored
[2026-05-24 10:01:00] local.WARNING: Duplicate queries detected {"request_url":"http://example.test"}
[2026-05-24 10:02:00] local.ERROR: SQLSTATE[42S22]: Column not found {"userId":1}
LOG;

        $entries = $reader->parseForTest($content);

        $this->assertCount(2, $entries);
        $this->assertSame('warning', $entries[0]['level']);
        $this->assertStringContainsString('Duplicate queries', $entries[0]['summary']);
        $this->assertSame('error', $entries[1]['level']);
        $this->assertStringContainsString('Column not found', $entries[1]['summary']);
    }

    #[Test]
    public function it_finds_entry_by_timestamp_level_and_summary(): void
    {
        $dir = storage_path('logs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir.'/test-alerts-'.uniqid().'.log';
        file_put_contents($path, <<<'LOG'
[2026-05-24 12:00:00] local.WARNING: Alpha problem {"id":1}
[2026-05-24 12:01:00] local.ERROR: Beta failure
LOG);

        try {
            $reader = new ApplicationLogAlertReader;
            $found = $reader->findEntry(basename($path), '2026-05-24 12:01:00', 'error', 'Beta failure');

            $this->assertNotNull($found);
            $this->assertStringContainsString('Beta failure', $found['content']);
            $this->assertSame('error', $found['level']);
        } finally {
            @unlink($path);
        }
    }
}
