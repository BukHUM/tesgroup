<?php

namespace Tests\Unit;

use App\Services\UserQrPdfExporter;
use Tests\TestCase;

class UserQrPdfExporterTest extends TestCase
{
    public function test_department_label_all_when_empty(): void
    {
        $exporter = new UserQrPdfExporter;

        $this->assertSame('ทุกแผนก/ตำแหน่ง', $exporter->departmentLabel(null));
        $this->assertSame('ทุกแผนก/ตำแหน่ง', $exporter->departmentLabel(''));
    }
}
