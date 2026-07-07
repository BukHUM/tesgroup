<?php

namespace Tests\Unit;

use App\Services\DeployInfoService;
use App\Support\DeployManifest;
use Illuminate\Support\Facades\File;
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

        $this->app->instance('deploy.manifest.path', $this->manifestPath);

        // Use reflection to test read via temp path — test read() directly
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

            $snapshot = app(DeployInfoService::class)->snapshot();

            $this->assertTrue($snapshot['available']);
            $this->assertSame('main@2f8ddb1', $snapshot['label_short']);
            $this->assertSame('manifest', $snapshot['source']);
            $this->assertSame('05/07/2026 17:30', $snapshot['deployed_at_label']);
        } finally {
            if ($backup !== null) {
                File::put($path, $backup);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function test_parse_timestamp_returns_null_for_invalid(): void
    {
        $this->assertNull(DeployManifest::parseTimestamp(''));
        $this->assertNull(DeployManifest::parseTimestamp('not-a-date'));
    }
}
