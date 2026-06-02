<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Services\GooglePlacesSearchService;
use App\Services\HospitalCoordinateFillJobService;
use App\Services\HospitalCoordinateFillService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class HospitalCoordinateFillJobServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_audit_logs');
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0);
            $table->string('hospital_name', 255);
            $table->string('hospital_code', 50)->nullable();
            $table->string('latitude', 50)->nullable();
            $table->string('longitude', 50)->nullable();
            $table->text('note')->nullable();
            $table->bigInteger('updated_by')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tb_audit_logs');
        Schema::dropIfExists('tb_hospital');
        Mockery::close();
        parent::tearDown();
    }

    public function test_execute_reuses_dry_run_preview_without_api_calls(): void
    {
        $hospital = Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ Dry run cache',
            'hospital_code' => 'TEST001',
            'inactive' => 0,
            'latitude' => null,
            'longitude' => null,
        ]);

        $fillService = Mockery::mock(HospitalCoordinateFillService::class);
        $fillService->shouldReceive('buildSearchQuery')->andReturn('รพ.ทดสอบ ประเทศไทย');
        $fillService->shouldReceive('resolveCoordinates')->once()->andReturn([
            'lat' => '13.7563',
            'lng' => '100.5018',
            'label' => 'รพ.ทดสอบ',
            'provider' => 'google',
            'query' => 'รพ.ทดสอบ ประเทศไทย',
        ]);

        $jobService = new HospitalCoordinateFillJobService;
        $placesSearch = new GooglePlacesSearchService;
        $userId = 42;

        $options = [
            'execute' => false,
            'provider' => 'osm',
            'limit' => 1,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
            'overwrite' => false,
            'include_inactive' => false,
        ];

        $init = $jobService->startJob($options, $userId, $placesSearch);
        $this->assertTrue($init['success']);
        $this->assertFalse($init['using_dry_run_cache'] ?? false);

        $dryRun = $jobService->runStep($init['job_id'], $userId, $fillService);
        $this->assertTrue($dryRun['done']);
        $this->assertTrue($dryRun['preview_available']);
        $this->assertSame(1, $dryRun['stats']['resolved'] ?? 0);
        $this->assertSame(1, $dryRun['stats']['api_calls'] ?? 0);

        $preview = $jobService->previewSummaryForUser($userId);
        $this->assertNotNull($preview);
        $this->assertTrue($preview['available']);
        $this->assertSame(1, $preview['resolved_count']);

        $executeInit = $jobService->startJob([
            ...$options,
            'execute' => true,
            'use_dry_run_cache' => true,
        ], $userId, $placesSearch);

        $this->assertTrue($executeInit['success']);
        $this->assertTrue($executeInit['using_dry_run_cache']);

        $saved = $jobService->runStep($executeInit['job_id'], $userId, $fillService);
        $this->assertTrue($saved['done']);
        $this->assertTrue($saved['using_dry_run_cache']);
        $this->assertSame(1, $saved['stats']['updated'] ?? 0);
        $this->assertSame(0, $saved['stats']['api_calls'] ?? 0);

        $hospital->refresh();
        $this->assertSame('13.7563', $hospital->latitude);
        $this->assertSame('100.5018', $hospital->longitude);
        $this->assertNull($jobService->previewSummaryForUser($userId));
    }

    public function test_execute_falls_back_to_api_when_options_change(): void
    {
        Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ option mismatch',
            'inactive' => 0,
            'latitude' => null,
            'longitude' => null,
        ]);

        $fillService = Mockery::mock(HospitalCoordinateFillService::class);
        $fillService->shouldReceive('buildSearchQuery')->andReturn('รพ.ทดสอบ ประเทศไทย');
        $fillService->shouldReceive('resolveCoordinates')->once()->andReturn([
            'lat' => '14.0000',
            'lng' => '100.0000',
            'label' => 'รพ.ทดสอบ',
            'provider' => 'osm',
            'query' => 'รพ.ทดสอบ ประเทศไทย',
        ]);

        $jobService = new HospitalCoordinateFillJobService;
        $placesSearch = new GooglePlacesSearchService;
        $userId = 99;

        $dryInit = $jobService->startJob([
            'execute' => false,
            'provider' => 'osm',
            'limit' => 1,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
        ], $userId, $placesSearch);

        $jobService->runStep($dryInit['job_id'], $userId, $fillService);

        $executeInit = $jobService->startJob([
            'execute' => true,
            'use_dry_run_cache' => true,
            'provider' => 'osm',
            'limit' => 2,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
        ], $userId, $placesSearch);

        $this->assertFalse($executeInit['success'] ?? true);
        $this->assertStringContainsString('Dry run', $executeInit['message'] ?? '');
    }

    public function test_execute_without_cache_flag_ignores_stale_preview(): void
    {
        $hospital = Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ direct save',
            'inactive' => 0,
            'latitude' => null,
            'longitude' => null,
        ]);

        $fillService = Mockery::mock(HospitalCoordinateFillService::class);
        $fillService->shouldReceive('buildSearchQuery')->andReturn('รพ.ทดสอบ ประเทศไทย');
        $fillService->shouldReceive('resolveCoordinates')->twice()->andReturn([
            'lat' => '15.0000',
            'lng' => '101.0000',
            'label' => 'รพ.ทดสอบ',
            'provider' => 'osm',
            'query' => 'รพ.ทดสอบ ประเทศไทย',
        ]);

        $jobService = new HospitalCoordinateFillJobService;
        $placesSearch = new GooglePlacesSearchService;
        $userId = 77;

        $dryInit = $jobService->startJob([
            'execute' => false,
            'provider' => 'osm',
            'limit' => 1,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
        ], $userId, $placesSearch);
        $jobService->runStep($dryInit['job_id'], $userId, $fillService);

        $executeInit = $jobService->startJob([
            'execute' => true,
            'use_dry_run_cache' => false,
            'provider' => 'osm',
            'limit' => 1,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
        ], $userId, $placesSearch);

        $this->assertTrue($executeInit['success']);
        $this->assertFalse($executeInit['using_dry_run_cache'] ?? true);

        $saved = $jobService->runStep($executeInit['job_id'], $userId, $fillService);
        $this->assertTrue($saved['done']);
        $this->assertFalse($saved['using_dry_run_cache'] ?? true);
        $this->assertSame(1, $saved['stats']['updated'] ?? 0);

        $hospital->refresh();
        $this->assertSame('15.0000', $hospital->latitude);
    }

    public function test_preview_cache_cleared_when_new_dry_run_starts(): void
    {
        Cache::put('hospital_coord_fill_preview:7', [
            'options_fingerprint' => 'old',
            'hospital_ids' => [1],
            'resolved_coords' => ['1' => ['lat' => '1', 'lng' => '2']],
        ], 3600);

        $jobService = new HospitalCoordinateFillJobService;
        $this->assertNotNull($jobService->previewSummaryForUser(7));

        Hospital::query()->create([
            'hospital_name' => 'รพ.ใหม่',
            'inactive' => 0,
        ]);

        $fillService = Mockery::mock(HospitalCoordinateFillService::class);
        $fillService->shouldReceive('buildSearchQuery')->andReturn('');
        $fillService->shouldNotReceive('resolveCoordinates');

        $init = $jobService->startJob([
            'execute' => false,
            'provider' => 'osm',
            'limit' => 1,
            'preview' => 5,
            'max_calls' => 10,
            'sleep' => 0,
        ], 7, new GooglePlacesSearchService);

        $this->assertNull($jobService->previewSummaryForUser(7));

        $jobService->runStep($init['job_id'], 7, $fillService);

        $this->assertNull($jobService->previewSummaryForUser(7));
    }
}
