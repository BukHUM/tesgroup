<?php

namespace Tests\Unit;

use App\Services\LegacyUserLevelSyncService;
use Tests\TestCase;

class LegacyUserLevelSyncServiceTest extends TestCase
{
    private LegacyUserLevelSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LegacyUserLevelSyncService;
    }

    public function test_normalize_dep_id_trims_quotes_and_pads_numeric(): void
    {
        $this->assertSame('201', $this->service->normalizeDepId('"201"'));
        $this->assertSame('101', $this->service->normalizeDepId('101'));
        $this->assertSame('501', $this->service->normalizeDepId('501'));
        $this->assertNull($this->service->normalizeDepId(''));
        $this->assertNull($this->service->normalizeDepId(null));
    }

    public function test_read_rows_from_csv_maps_user_level_and_user_code(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'tb_user_');
        file_put_contents($csv, implode("\n", [
            '"id","inactive","uname","full_name","user_level","user_code"',
            '1,0,eqm01,Test User,"201","TESM201"',
        ]));

        $rows = $this->service->readRowsFromCsv($csv);
        unlink($csv);

        $this->assertSame('201', $rows[1]['dep_id']);
        $this->assertSame('TESM201', $rows[1]['user_code']);
    }

    public function test_known_departments_cover_csv_levels(): void
    {
        $csvLevels = ['101', '201', '301', '401', '501'];

        foreach ($csvLevels as $level) {
            $this->assertArrayHasKey(
                $level,
                LegacyUserLevelSyncService::KNOWN_DEPARTMENTS,
                "Missing department mapping for {$level}",
            );
        }
    }
}
