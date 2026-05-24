<?php

namespace Tests\Unit;

use App\Services\LogAlertFingerprintNormalizer;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LogAlertFingerprintNormalizerTest extends TestCase
{
    private LogAlertFingerprintNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new LogAlertFingerprintNormalizer;
    }

    #[Test]
    public function it_normalizes_file_put_contents_paths_to_same_fingerprint(): void
    {
        $alertA = [
            'level' => 'error',
            'file' => 'laravel-2026-05-24.log',
            'summary' => 'file_put_contents(/www/wwwroot/staging.wtms.thaien.co.th/storage/framework/cache/data/abc123): Failed to open stream: Permission denied',
        ];
        $alertB = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'file_put_contents(/www/wwwroot/staging.wtms.thaien.co.th/storage/framework/cache/data/xyz789): Failed to open stream: Permission denied',
        ];

        $this->assertSame(
            $this->normalizer->fingerprint($alertA),
            $this->normalizer->fingerprint($alertB),
        );
    }

    #[Test]
    public function it_normalizes_rotated_laravel_log_file_names(): void
    {
        $summary = 'SQLSTATE[42S22]: Column not found';

        $this->assertSame(
            $this->normalizer->normalizeLogFile('laravel-2026-05-24.log'),
            $this->normalizer->normalizeLogFile('laravel.log'),
        );

        $alertA = ['level' => 'error', 'file' => 'laravel-2026-05-24.log', 'summary' => $summary];
        $alertB = ['level' => 'error', 'file' => 'laravel.log', 'summary' => $summary];

        $this->assertSame(
            $this->normalizer->fingerprint($alertA),
            $this->normalizer->fingerprint($alertB),
        );
    }

    #[Test]
    public function it_includes_exception_class_in_signature_when_content_present(): void
    {
        $alert = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'Something failed',
            'content' => "[2026-05-24 12:00:00] local.ERROR: Something failed\nErrorException: Permission denied",
        ];

        $signature = $this->normalizer->signature($alert);

        $this->assertStringContainsString('errorexception', strtolower($signature));
    }

    #[Test]
    public function it_keeps_different_errors_as_different_fingerprints(): void
    {
        $alertA = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'SQLSTATE[42S22]: Column not found',
        ];
        $alertB = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'Allowed memory size exhausted',
        ];

        $this->assertNotSame(
            $this->normalizer->fingerprint($alertA),
            $this->normalizer->fingerprint($alertB),
        );
    }
}
