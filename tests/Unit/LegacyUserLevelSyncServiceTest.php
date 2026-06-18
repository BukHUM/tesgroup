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

    public function test_read_rows_from_csv_maps_user_level(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'tb_user_');
        file_put_contents($csv, implode("\n", [
            '"id","inactive","uname","full_name","user_level"',
            '1,0,eqm01,Test User,"201"',
            '2,1,driver01,Driver,"501"',
            '3,0,nolevel,No Dept,""',
        ]));

        $rows = $this->service->readRowsFromCsv($csv);
        unlink($csv);

        $this->assertSame('201', $rows[1]['dep_id']);
        $this->assertSame('501', $rows[2]['dep_id']);
        $this->assertNull($rows[3]['dep_id']);
        $this->assertSame('eqm01', $rows[1]['uname']);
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
