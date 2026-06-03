<?php

namespace Tests\Unit;

use App\Services\RegionAssignJobService;
use Tests\TestCase;

class RegionAssignJobServiceTest extends TestCase
{
    public function test_build_candidate_query_includes_assigned_when_update_changed_regions(): void
    {
        $service = app(RegionAssignJobService::class);

        $missingQuery = $service->buildCandidateQuery('hospital', $service->defaultFastOptions());
        $this->assertStringContainsString('parent_zone_id', $missingQuery->toSql());
        $this->assertStringContainsString('is null', strtolower($missingQuery->toSql()));

        $updateQuery = $service->buildCandidateQuery('hospital', array_merge(
            $service->defaultFastOptions(),
            ['update_changed_regions' => true],
        ));
        $this->assertStringNotContainsString('is null', strtolower($updateQuery->toSql()));
    }

    public function test_default_options_disable_update_changed_regions(): void
    {
        $service = app(RegionAssignJobService::class);
        $options = $service->defaultFastOptions();

        $this->assertFalse($options['update_changed_regions']);
        $this->assertFalse($options['overwrite_region']);
    }

    public function test_dry_run_cache_matches_save_when_update_changed_regions_enabled(): void
    {
        $service = app(RegionAssignJobService::class);

        $previewOptions = [
            'no_only_missing' => true,
            'overwrite_region' => false,
            'update_changed_regions' => true,
            'include_inactive' => false,
            'limit' => null,
        ];

        $saveOptions = $service->mergeFastOptions([
            'update_changed_regions' => true,
        ]);

        $method = new \ReflectionMethod(RegionAssignJobService::class, 'optionsMatchPreview');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($service, $saveOptions, ['options' => $previewOptions]));
    }

    public function test_dry_run_cache_rejects_when_update_changed_regions_toggled(): void
    {
        $service = app(RegionAssignJobService::class);

        $previewOptions = [
            'update_changed_regions' => false,
            'overwrite_region' => false,
            'include_inactive' => false,
            'limit' => null,
        ];

        $saveOptions = $service->mergeFastOptions([
            'update_changed_regions' => true,
        ]);

        $method = new \ReflectionMethod(RegionAssignJobService::class, 'optionsMatchPreview');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke($service, $saveOptions, ['options' => $previewOptions]));
    }
}
