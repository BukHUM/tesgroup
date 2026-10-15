<?php

namespace Tests\Unit;

use App\Services\DeployInfoService;
use App\Support\DeployManifest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DeployManifestTest extends TestCase
{
    private string $manifestPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manifestPath = storage_path('app/deploy-test-'.uniqid().'.json');
    }

    protected function tearDown(): void
    {
        if (is_file($this->manifestPath)) {
            @unlink($this->manifestPath);
        }
        parent::tearDown();
    }

    public function test_deploy_info_reads_manifest(): void
    {
        File::put($this->manifestPath, json_encode([
            'branch' => 'main',
            'commit' => 'abcdef1234567890',
            'commit_short' => 'abcdef1',
            'commit_message' => 'Fix deploy badge',
            'committed_at' => '2026-07-05T10:00:00+07:00',
            'deployed_at' => '2026-07-05T17:30:00+07:00',
            'hostname' => 'TESM518',
        ], JSON_THROW_ON_ERROR));

        $data = json_decode((string) file_get_contents($this->manifestPath), true);
        $this->assertSame('main', $data['branch']);
        $this->assertSame('abcdef1', $data['commit_short']);
    }

    public function test_deploy_info_service_builds_label_from_manifest(): void
    {
        $path = DeployManifest::path();
        $backup = is_file($path) ? file_get_contents($path) : null;

        try {
            DeployManifest::write([
                'branch' => 'main',
                'commit' => '2f8ddb1aaaa',
                'commit_short' => '2f8ddb1',
                'commit_message' => 'Show signatures',
                'committed_at' => '2026-07-05T17:07:00+07:00',
                'deployed_at' => '2026-07-05T17:30:00+07:00',
                'hostname' => 'TESM518',
            ]);

            Process::fake();

            $snapshot = app(DeployInfoService::class)->snapshot();

            $this->assertTrue($snapshot['available']);
            $this->assertSame('manifest', $snapshot['source']);
            $this->assertSame('main@2f8ddb1', $snapshot['label_short']);
            $this->assertSame('05/07/2026 17:30', $snapshot['deployed_at_label']);
            Process::assertNothingRan();
        } finally {
            if ($backup !== null) {
                File::put($path, $backup);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function test_deploy_info_service_uses_manifest_even_when_commit_differs_from_working_tree(): void
    {
        $path = DeployManifest::path();
        $backup = is_file($path) ? file_get_contents($path) : null;

        try {
            DeployManifest::write([
                'branch' => 'main',
                'commit' => 'deadbeef00000000000000000000000000000000',
                'commit_short' => 'deadbeef',
                'commit_message' => 'Old deploy',
                'committed_at' => '2026-07-05T10:00:00+07:00',
                'deployed_at' => '2026-07-05T13:42:00+07:00',
                'hostname' => 'TESM518',
            ]);

            Process::fake();

            $snapshot = app(DeployInfoService::class)->snapshot();

            $this->assertSame('manifest', $snapshot['source']);
            $this->assertSame('deadbeef', $snapshot['commit_short']);
            Process::assertNothingRan();
        } finally {
            if ($backup !== null) {
                File::put($path, $backup);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function test_deploy_info_service_falls_back_to_config_without_shelling_git(): void
    {
        $path = DeployManifest::path();
        $backup = is_file($path) ? file_get_contents($path) : null;

        try {
            if (is_file($path)) {
                @unlink($path);
            }

            config([
                'deploy.git.branch' => 'staging',
                'deploy.git.commit' => 'feedface11111111111111111111111111111111',
                'deploy.git.commit_short' => 'feedfac',
                'deploy.git.commit_message' => 'Config fallback',
                'deploy.git.committed_at' => '2026-07-06T09:00:00+07:00',
            ]);

            Process::fake();

            $snapshot = app(DeployInfoService::class)->snapshot();

            $this->assertTrue($snapshot['available']);
            $this->assertSame('config', $snapshot['source']);
            $this->assertSame('staging@feedfac', $snapshot['label_short']);
            Process::assertNothingRan();
        } finally {
            if ($backup !== null) {
                File::put($path, $backup);
            }
        }
    }

    public function test_parse_timestamp_returns_null_for_invalid(): void
    {
        $this->assertNull(DeployManifest::parseTimestamp(''));
        $this->assertNull(DeployManifest::parseTimestamp('not-a-date'));
    }
}
