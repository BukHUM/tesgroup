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

    #[Test]
    public function it_separates_web_and_mobile_log_sources(): void
    {
        $dir = storage_path('logs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $suffix = uniqid('src', true);
        $webPath = $dir.'/laravel-test-'.$suffix.'.log';
        $mobilePath = $dir.'/mobile-app-test-'.$suffix.'.log';
        $stamp = now()->addMinute()->format('Y-m-d H:i:s');
        $stampMobile = now()->addMinutes(2)->format('Y-m-d H:i:s');

        file_put_contents($webPath, "[{$stamp}] local.ERROR: Web only failure\n");
        file_put_contents($mobilePath, "[{$stampMobile}] local.ERROR: Mobile only failure\n");

        try {
            $reader = new ApplicationLogAlertReader;

            $web = $reader->recentAlerts(10, ApplicationLogAlertReader::SOURCE_WEB);
            $mobile = $reader->recentAlerts(10, ApplicationLogAlertReader::SOURCE_MOBILE);

            $this->assertTrue(collect($web)->contains(fn (array $row): bool => str_contains($row['summary'], 'Web only failure')));
            $this->assertFalse(collect($web)->contains(fn (array $row): bool => str_contains($row['summary'], 'Mobile only failure')));

            $this->assertTrue(collect($mobile)->contains(fn (array $row): bool => str_contains($row['summary'], 'Mobile only failure')));
            $this->assertFalse(collect($mobile)->contains(fn (array $row): bool => str_contains($row['summary'], 'Web only failure')));
        } finally {
            @unlink($webPath);
            @unlink($mobilePath);
        }
    }

    #[Test]
    public function it_paginates_recent_alerts(): void
    {
        $dir = storage_path('logs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir.'/laravel-paginate-'.uniqid().'.log';
        $lines = [];
        $base = now()->addHour();
        for ($i = 1; $i <= 15; $i++) {
            $at = $base->copy()->addSeconds($i)->format('Y-m-d H:i:s');
            $lines[] = "[{$at}] local.WARNING: Paginate alert {$i}";
        }
        file_put_contents($path, implode("\n", $lines)."\n");

        try {
            $reader = new ApplicationLogAlertReader;
            $page1 = $reader->paginateRecentAlerts(ApplicationLogAlertReader::SOURCE_WEB, 10, 1, 50);
            $page2 = $reader->paginateRecentAlerts(ApplicationLogAlertReader::SOURCE_WEB, 10, 2, 50);

            $this->assertSame(10, $page1->perPage());
            $this->assertGreaterThanOrEqual(15, $page1->total());
            $this->assertCount(10, $page1->items());
            $this->assertGreaterThanOrEqual(5, count($page2->items()));
            $this->assertNotSame(
                $page1->items()[0]['at'] ?? null,
                $page2->items()[0]['at'] ?? null
            );
            $this->assertTrue(collect($page1->items())->contains(
                fn (array $row): bool => str_contains($row['summary'], 'Paginate alert')
            ));
        } finally {
            @unlink($path);
        }
    }
}
