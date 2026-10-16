<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ReportPdfFont;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReportPdfFontTest extends TestCase
{
    #[Test]
    public function it_resolves_th_sarabun_new_paths(): void
    {
        $data = ReportPdfFont::viewData();

        $this->assertSame('thsarabun', $data['fontFamily']);
        $this->assertFileExists($data['fontRegular']);
        $this->assertFileExists($data['fontBold']);
        $this->assertStringEndsWith('THSarabunNew.ttf', $data['fontRegular']);
        $this->assertSame($data['fontRegular'], $data['fontBold'], 'Bold must be the same TH Sarabun New file');
    }
}
