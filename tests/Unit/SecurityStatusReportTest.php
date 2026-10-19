<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AppSettingService;
use App\Support\SchemaCache;
use App\Support\SecurityStatusReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class SecurityStatusReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        if (! Schema::hasTable('tb_app_settings')) {
            Schema::create('tb_app_settings', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
        SchemaCache::reset();
    }

    public function test_build_has_expected_keys_and_check_shape(): void
    {
        $report = (new SecurityStatusReport(app(AppSettingService::class)))->build();

        $this->assertArrayHasKey('checks', $report);
        $this->assertArrayHasKey('kpis', $report);
        $this->assertArrayHasKey('charts', $report);
        $this->assertArrayHasKey('settings', $report);

        $this->assertNotEmpty($report['checks']);
        foreach ($report['checks'] as $check) {
            $this->assertArrayHasKey('key', $check);
            $this->assertArrayHasKey('label', $check);
            $this->assertArrayHasKey('status', $check);
            $this->assertArrayHasKey('detail', $check);
            $this->assertContains($check['status'], ['pass', 'warn', 'fail', 'info']);
        }

        $this->assertArrayHasKey('status_counts', $report['charts']);
        $this->assertArrayHasKey('login_events_14d', $report['charts']);
        $this->assertCount(14, $report['charts']['login_events_14d']);

        $this->assertArrayHasKey('max_login_attempts', $report['settings']);
        $this->assertGreaterThanOrEqual(3, $report['settings']['max_login_attempts']);
    }

    public function test_mfa_check_exists(): void
    {
        $report = (new SecurityStatusReport(app(AppSettingService::class)))->build();
        $mfa = collect($report['checks'])->firstWhere('key', 'mfa');

        $this->assertNotNull($mfa);
        $this->assertContains($mfa['status'], ['pass', 'warn', 'fail', 'info']);
        $this->assertSame('mfa', $mfa['settings_panel']);
    }
}
